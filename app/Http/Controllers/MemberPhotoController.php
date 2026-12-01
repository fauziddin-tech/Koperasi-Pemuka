<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Support\MemberCard;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MemberPhotoController extends Controller
{
    private const MAX_W = 600;

    private const MAX_H = 800;

    /** Pengurus boleh mengelola semua foto; anggota hanya fotonya sendiri. */
    private function authorizeMember(Request $request, Member $member): void
    {
        $user = $request->user();
        abort_unless($user->isPengurus() || $user->member?->id === $member->id, 403);
    }

    public function store(Request $request, Member $member)
    {
        $this->authorizeMember($request, $member);
        $request->validate(
            ['foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
            ['foto.required' => 'Pilih foto terlebih dahulu.', 'foto.mimes' => 'Foto harus JPG, PNG, atau WEBP.', 'foto.max' => 'Ukuran foto maksimal 5 MB.']
        );

        $file = $request->file('foto');
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return back()->with('error', 'File bukan gambar yang valid.');
        }
        if (\App\Support\ImageGuard::terlaluBesar($info)) {
            return back()->with('error', 'Resolusi foto terlalu besar. Perkecil foto lalu unggah ulang.');
        }

        $bytes = $this->normalize($file->getRealPath(), $info) ?? (string) file_get_contents($file->getRealPath());
        $ext = $this->normalized ? 'jpg' : image_type_to_extension($info[2], false);
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;

        $rel = 'foto/'.$member->id.'-'.Str::lower(Str::random(10)).'.'.$ext;
        $full = storage_path('app/private/'.$rel);
        @mkdir(dirname($full), 0755, true);
        file_put_contents($full, $bytes);

        $old = $member->fotoFullPath();
        $member->update(['foto_path' => $rel]);
        if ($old && is_file($old)) {
            @unlink($old);
        }
        ActivityLog::catat('anggota.foto', "Foto anggota {$member->no_anggota} diperbarui");

        return back()->with('success', 'Foto anggota disimpan.');
    }

    public function destroy(Request $request, Member $member)
    {
        $this->authorizeMember($request, $member);
        if ($old = $member->fotoFullPath()) {
            @unlink($old);
        }
        $member->update(['foto_path' => null]);
        ActivityLog::catat('anggota.foto', "Foto anggota {$member->no_anggota} dihapus");

        return back()->with('success', 'Foto anggota dihapus.');
    }

    public function show(Request $request, Member $member)
    {
        $this->authorizeMember($request, $member);

        return $this->serve($member);
    }

    /** Foto untuk halaman verifikasi QR (publik, hanya dengan kode kartu yang sah). */
    public function verify(string $kode)
    {
        $member = MemberCard::resolve($kode);
        abort_unless($member, 404);

        return $this->serve($member);
    }

    private function serve(Member $member)
    {
        abort_unless($member->hasFoto(), 404);

        return response()->file($member->fotoFullPath(), [
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private bool $normalized = false;

    /**
     * Jika ekstensi GD tersedia: potong ke 3:4 (tengah), perkecil maks. 600x800, simpan ulang sebagai JPEG.
     * Penyimpanan ulang sekaligus membuang metadata EXIF (termasuk lokasi GPS).
     * Tanpa GD: foto disimpan apa adanya (browser sudah memperkecil sebelum upload).
     */
    private function normalize(string $path, array $info): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! \App\Support\ImageGuard::bolehDiolah($info)) {
            return null;
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));
        if (! $src) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($rot) {
                $src = imagerotate($src, $rot, 0);
            }
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        // crop tengah ke rasio 3:4
        if ($w / $h > 3 / 4) {
            $cw = (int) round($h * 3 / 4);
            $ch = $h;
        } else {
            $cw = $w;
            $ch = (int) round($w * 4 / 3);
        }
        $cx = (int) (($w - $cw) / 2);
        $cy = (int) (($h - $ch) / 2);
        $tw = min(self::MAX_W, $cw);
        $th = (int) round($tw * 4 / 3);
        $dst = imagecreatetruecolor($tw, $th);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $tw, $th, $cw, $ch);
        ob_start();
        imagejpeg($dst, null, 85);
        $out = (string) ob_get_clean();
        $this->normalized = true;

        return $out;
    }
}

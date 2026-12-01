<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\WaMessage;
use App\Services\ReminderService;
use App\Services\WhatsAppGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class WhatsAppController extends Controller
{
    public function index(Request $request, ReminderService $svc)
    {
        $token = WhatsAppGateway::token();
        $status = $request->query('status');

        return view('admin.wa.index', [
            'v' => [
                'aktif' => (bool) Setting::get('wa_aktif'),
                'provider' => (string) Setting::get('wa_provider'),
                'url' => (string) Setting::get('wa_url'),
                'hari' => implode(',', array_reverse(ReminderService::hariPengingat())),
                'ulang' => (int) Setting::get('wa_ulang'),
                'template' => (string) (Setting::get('wa_template') ?: ReminderService::TEMPLATE_DEFAULT),
                'wajib_aktif' => (bool) Setting::get('wa_wajib_aktif'),
                'wajib_tanggal' => (int) Setting::get('wa_wajib_tanggal'),
                'wajib_ulang' => (int) Setting::get('wa_wajib_ulang'),
                'wajib_template' => (string) (Setting::get('wa_wajib_template') ?: ReminderService::TEMPLATE_WAJIB_DEFAULT),
            ],
            'nominalWajib' => (int) Setting::get('simpanan_wajib'),
            'tokenMask' => $token ? str_repeat('•', 8).substr($token, -4) : '',
            'messages' => WaMessage::with('member')->when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(30)->withQueryString(),
            'status' => $status,
            'preview' => $svc->jalankan(true),
            'tokenCron' => strlen((string) config('app.deploy_token')) >= 32,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'aktif' => ['nullable', 'boolean'],
            'provider' => ['required', Rule::in(array_keys(WhatsAppGateway::PROVIDERS))],
            'token' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url', 'starts_with:https://', 'max:100', function ($attr, $val, $fail) {
                // Cegah server koperasi dipakai mengakses alamat internal (SSRF)
                $host = (string) parse_url((string) $val, PHP_URL_HOST);
                $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
                foreach ($ips as $ip) {
                    if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        $fail('Alamat server WhatsApp harus alamat publik (bukan localhost / jaringan internal).');

                        return;
                    }
                }
                if ($host === '' || strcasecmp($host, 'localhost') === 0) {
                    $fail('Alamat server WhatsApp tidak valid.');
                }
            }],
            'hari' => ['required', 'string', 'max:30', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*$/'],
            'ulang' => ['required', 'integer', 'min:0', 'max:30'],
            'template' => ['required', 'string', 'max:2000'],
        ], ['hari.regex' => 'Isi hari pengingat dengan angka dipisah koma, mis. 3,0', 'url.starts_with' => 'Alamat server harus diawali https://'], [
            'hari' => 'hari pengingat', 'ulang' => 'ulang pengingat terlambat', 'url' => 'alamat server',
        ]);
        $put = [
            'wa_aktif' => $request->boolean('aktif') ? 1 : 0,
            'wa_provider' => $data['provider'],
            'wa_url' => rtrim((string) ($data['url'] ?? ''), '/'),
            'wa_hari' => preg_replace('/\s+/', '', $data['hari']),
            'wa_ulang' => $data['ulang'],
            'wa_template' => trim($data['template']) === trim(ReminderService::TEMPLATE_DEFAULT) ? '' : $data['template'],
        ];
        if (filled($data['token'] ?? null)) {
            $put['wa_token'] = Crypt::encryptString(trim($data['token']));
        } elseif ($request->boolean('hapus_token')) {
            $put['wa_token'] = '';
        }
        if ($put['wa_aktif'] && $data['provider'] !== 'uji' && ! filled($data['token'] ?? null) && ! WhatsAppGateway::token() && ! isset($put['wa_token'])) {
            return back()->withInput()->withErrors(['token' => 'Isi token gateway sebelum mengaktifkan pengingat.']);
        }
        Setting::put($put);
        ActivityLog::catat('wa.pengaturan', 'Pengaturan WhatsApp diubah');

        return back()->with('success', 'Pengaturan WhatsApp disimpan.');
    }

    public function updateWajib(Request $request)
    {
        $data = $request->validate([
            'wajib_aktif' => ['nullable', 'boolean'],
            'wajib_tanggal' => ['required', 'integer', 'min:1', 'max:28'],
            'wajib_ulang' => ['required', 'integer', 'min:0', 'max:28'],
            'wajib_template' => ['required', 'string', 'max:2000'],
        ], [], ['wajib_tanggal' => 'tanggal pengingat', 'wajib_ulang' => 'tanggal pengingat kedua', 'wajib_template' => 'isi pesan']);
        if ($data['wajib_ulang'] !== 0 && $data['wajib_ulang'] <= $data['wajib_tanggal']) {
            return back()->withInput()->withErrors(['wajib_ulang' => 'Tanggal pengingat kedua harus setelah tanggal pengingat pertama (atau 0 bila tidak perlu).']);
        }
        if ($request->boolean('wajib_aktif') && ! app(WhatsAppGateway::class)->siap()) {
            return back()->withInput()->withErrors(['wajib_aktif' => 'Isi token gateway di bagian Pengaturan terlebih dahulu.']);
        }
        Setting::put([
            'wa_wajib_aktif' => $request->boolean('wajib_aktif') ? 1 : 0,
            'wa_wajib_tanggal' => $data['wajib_tanggal'],
            'wa_wajib_ulang' => $data['wajib_ulang'],
            'wa_wajib_template' => trim($data['wajib_template']) === trim(ReminderService::TEMPLATE_WAJIB_DEFAULT) ? '' : $data['wajib_template'],
        ]);
        ActivityLog::catat('wa.pengaturan', 'Pengaturan pengingat simpanan wajib diubah');

        return back()->with('success', 'Pengaturan pengingat simpanan wajib disimpan.');
    }

    public function test(Request $request, WhatsAppGateway $gw)
    {
        $data = $request->validate(['no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/']], [], ['no_hp' => 'nomor tujuan']);
        $pesan = 'Tes pengingat otomatis dari '.Setting::get('nama_koperasi').'. Jika pesan ini diterima, pengaturan WhatsApp sudah benar.';
        $r = $gw->kirim($data['no_hp'], $pesan);
        WaMessage::create(['jenis' => 'uji', 'no_hp' => $data['no_hp'], 'pesan' => $pesan, 'provider' => $gw->provider(),
            'status' => $r['ok'] ? ($gw->provider() === 'uji' ? 'uji' : 'terkirim') : 'gagal', 'respons' => $r['respons']]);

        return back()->with($r['ok'] ? 'success' : 'error', ($r['ok'] ? 'Pesan uji berhasil diproses. ' : 'Pesan uji gagal: ').mb_substr($r['respons'], 0, 300));
    }

    public function run(ReminderService $svc)
    {
        $h = $svc->jalankan();
        if ($h['nonaktif']) {
            return back()->with('error', implode(' ', $h['detail']));
        }

        return back()->with('success', "Pengingat dijalankan: {$h['terkirim']} terkirim, {$h['gagal']} gagal, {$h['tanpa_hp']} anggota tanpa no. HP.");
    }
}

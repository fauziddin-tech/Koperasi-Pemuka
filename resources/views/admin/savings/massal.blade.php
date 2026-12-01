@extends('layouts.app')
@section('title', 'Setor Wajib Massal')
@section('content')
<div class="page-head">
    <div><h1>Setor Simpanan Wajib Massal</h1><small>Centang warga yang sudah membayar iuran wajib bulan ini, lalu simpan sekaligus.</small></div>
    <form class="filters" method="get" style="margin:0">
        <div class="field"><label>Periode</label><input type="month" name="periode" value="{{ $periode }}"></div>
        <button class="btn">Ganti</button>
    </form>
</div>
<div class="card">
    <form method="post" action="{{ route('admin.savings.massal.store') }}" class="stack">
        @csrf
        <input type="hidden" name="periode" value="{{ $periode }}">
        <div class="grid g4">
            @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Diterima di'])
            <div class="field"><label>Periode</label><input type="text" value="{{ tgl($periode.'-01', 'F Y') }}" disabled></div>
            <div class="field"><label>Tanggal bayar</label><input type="date" name="tanggal" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
            <div class="field"><label>Nominal per anggota (Rp)</label><input type="text" name="jumlah" value="{{ $wajib }}" data-rupiah inputmode="numeric" required></div>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th style="width:40px"><input type="checkbox" id="all" aria-label="Pilih semua"></th><th>Anggota</th><th>Rumah</th><th>Status {{ $periode }}</th></tr></thead>
            <tbody>
            @forelse ($members as $m)
                <tr>
                    <td>@unless (isset($sudah[$m->id]))<input type="checkbox" name="member_ids[]" value="{{ $m->id }}" class="pick">@endunless</td>
                    <td>{{ $m->nama }} <small>{{ $m->no_anggota }}</small></td>
                    <td>{{ $m->rumah() }}</td>
                    <td>{!! isset($sudah[$m->id]) ? '<span class="badge ok">Sudah bayar</span>' : '<span class="badge warn">Belum</span>' !!}
                        @if (! isset($sudah[$m->id]) && ($link = wa_link($m->no_hp, \App\Services\ReminderService::renderWajib($m, \Carbon\CarbonImmutable::parse($periode.'-01'), $wajib))))
                            <a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener" title="Kirim pengingat manual">WA</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">Belum ada anggota aktif.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p><strong>{{ count($sudah) }}</strong> dari {{ $members->count() }} anggota sudah membayar.</p>
        <div><button class="btn primary">Simpan Setoran Terpilih</button></div>
    </form>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
document.getElementById('all')?.addEventListener('change', function (e) {
    document.querySelectorAll('.pick').forEach(function (c) { c.checked = e.target.checked; });
});
</script>
@endpush
@endsection

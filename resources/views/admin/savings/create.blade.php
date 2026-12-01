@extends('layouts.app')
@section('title', $tipe === 'tarik' ? 'Penarikan Simpanan' : 'Setoran Simpanan')
@section('content')
<div class="page-head"><h1>{{ $tipe === 'tarik' ? 'Penarikan Simpanan' : 'Setoran Simpanan' }}</h1></div>
<div class="card" style="max-width:640px">
    <form method="post" action="{{ route('admin.savings.store') }}" class="stack">
        @csrf
        <input type="hidden" name="tipe" value="{{ $tipe }}">
        <div class="field"><label>Anggota</label>
            <select name="member_id" required>
                <option value="">— pilih anggota —</option>
                @foreach ($members as $m)<option value="{{ $m->id }}" @selected(old('member_id', $selected) == $m->id)>{{ $m->nama }} · {{ $m->no_anggota }} · {{ $m->rumah() }}</option>@endforeach
                @if ($tipe === 'tarik' && $semua->isNotEmpty())
                    <optgroup label="Anggota keluar">@foreach ($semua as $m)<option value="{{ $m->id }}" @selected(old('member_id', $selected) == $m->id)>{{ $m->nama }} · {{ $m->no_anggota }}</option>@endforeach</optgroup>
                @endif
            </select>
        </div>
        <div class="grid g2">
            <div class="field"><label>Jenis Simpanan</label>
                <select name="jenis" id="jenis" required>
                    @foreach (\App\Models\Saving::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis', $tipe === 'tarik' ? 'sukarela' : 'wajib') === $k)>{{ $v }}</option>@endforeach
                </select>
                @if ($tipe === 'tarik')<div class="hint">Pokok &amp; wajib hanya bisa ditarik setelah anggota keluar.</div>@endif
            </div>
            <div class="field"><label>Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        </div>
        <div class="grid g2">
            <div class="field"><label>Jumlah (Rp)</label><input type="text" name="jumlah" id="jumlah" value="{{ old('jumlah', $tipe === 'setor' ? $wajib : '') }}" data-rupiah inputmode="numeric" required></div>
            <div class="field" id="periode-wrap"><label>Periode (wajib)</label><input type="month" name="periode" value="{{ old('periode', today()->format('Y-m')) }}"><div class="hint">Bulan yang dibayar.</div></div>
        </div>
        @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => $tipe === 'tarik' ? 'Dibayar dari' : 'Diterima di'])
        <div class="field"><label>Keterangan <small>(opsional)</small></label><input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255"></div>
        <div class="actions"><button class="btn primary">Simpan</button><a class="btn" href="{{ url()->previous() }}">Batal</a></div>
    </form>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () {
    var jenis = document.getElementById('jenis'), wrap = document.getElementById('periode-wrap'), jml = document.getElementById('jumlah');
    var nominal = { pokok: {{ $pokok }}, wajib: {{ $wajib }} };
    var tipe = @json($tipe);
    function upd(first) {
        wrap.style.display = (jenis.value === 'wajib' && tipe === 'setor') ? '' : 'none';
        if (!first && tipe === 'setor' && nominal[jenis.value]) { jml.value = nominal[jenis.value].toLocaleString('id-ID'); }
    }
    jenis.addEventListener('change', function () { upd(false); }); upd(true);
})();
</script>
@endpush
@endsection

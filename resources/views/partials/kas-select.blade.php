{{-- Pilihan akun kas. Param: $name, $label, $selected (opsional), $hint (opsional), $only (opsional: 'bank') --}}
@php($akunList = \App\Models\KasAccount::pilihan()->when(($only ?? null) === 'bank', fn ($c) => $c->where('jenis', 'bank')))
@php($terpilih = old($name, $selected ?? \App\Models\KasAccount::tunaiId()))
<div class="field">
    <label>{{ $label }}</label>
    <select name="{{ $name }}">
        @foreach ($akunList->groupBy(fn ($a) => $a->isBank() ? 'Bank & e-wallet' : 'Tunai') as $grup => $list)
            <optgroup label="{{ $grup }}">@foreach ($list as $a)<option value="{{ $a->id }}" @selected((int) $terpilih === $a->id)>{{ $a->label() }}</option>@endforeach</optgroup>
        @endforeach
    </select>
    @isset($hint)<div class="hint">{{ $hint }}</div>@endisset
</div>

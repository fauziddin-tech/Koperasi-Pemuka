@extends('layouts.app')
@section('title', 'SHU Saya')
@section('content')
<div class="page-head"><h1>SHU Saya</h1></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Tahun</th><th class="num">Saldo Simpanan</th><th class="num">Bunga Dibayar</th><th class="num">Jasa Modal</th><th class="num">Jasa Usaha</th><th class="num">Total SHU</th></tr></thead>
    <tbody>@forelse ($rows as $r)
        <tr><td>{{ $r->period->tahun }}</td><td class="num">{{ rp($r->saldo_simpanan) }}</td><td class="num">{{ rp($r->bunga_dibayar) }}</td><td class="num">{{ rp($r->jasa_modal) }}</td><td class="num">{{ rp($r->jasa_usaha) }}</td><td class="num"><strong>{{ rp($r->total) }}</strong></td></tr>
    @empty<tr><td colspan="6" class="empty">Belum ada SHU yang dibagikan.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection

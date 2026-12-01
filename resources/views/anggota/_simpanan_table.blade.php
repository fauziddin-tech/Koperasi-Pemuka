<div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Tipe</th><th class="num">Jumlah</th><th>Keterangan</th></tr></thead>
    <tbody>@forelse ($savings as $s)
        <tr><td>{{ tgl($s->tanggal) }}</td><td>{{ $s->jenisLabel() }}@if ($s->periode) <small>({{ $s->periode }})</small>@endif</td>
            <td><span class="badge {{ $s->tipe }}">{{ $s->tipe === 'setor' ? 'Setor' : 'Tarik' }}</span></td>
            <td class="num">{{ $s->tipe === 'tarik' ? '-' : '' }}{{ rp($s->jumlah) }}</td><td>{{ $s->keterangan }}</td></tr>
    @empty<tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr>@endforelse</tbody>
</table></div>

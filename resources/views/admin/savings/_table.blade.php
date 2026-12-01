<div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th>@if ($showMember ?? true)<th>Anggota</th>@endif<th>Jenis</th><th>Tipe</th><th class="num">Jumlah</th><th>Keterangan</th><th>Petugas</th><th></th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
    <tbody>
    @forelse ($savings as $s)
        <tr>
            <td>{{ tgl($s->tanggal) }}</td>
            @if ($showMember ?? true)<td><a href="{{ route('admin.members.show', $s->member_id) }}">{{ $s->member->nama }}</a></td>@endif
            <td>{{ $s->jenisLabel() }}@if ($s->periode)<br><small>periode {{ $s->periode }}</small>@endif</td>
            <td><span class="badge {{ $s->tipe }}">{{ $s->tipe === 'setor' ? 'Setor' : 'Tarik' }}</span></td>
            <td class="num">{{ $s->tipe === 'tarik' ? '-' : '' }}{{ rp($s->jumlah) }}</td>
            <td>{{ $s->keterangan }}</td>
            <td><small>{{ $s->petugas?->name ?? '-' }}</small></td>
            <td><a class="btn sm" href="{{ route('slip.simpanan', $s) }}" target="_blank" rel="noopener" title="Cetak slip" aria-label="Cetak slip"><x-icon name="receipt" /></a></td>
            @if (auth()->user()->isAdmin())
                <td><form method="post" action="{{ route('admin.savings.destroy', $s) }}" data-confirm="Hapus transaksi ini? Tindakan tercatat di log.">@csrf @method('delete')<button class="btn link danger sm">Hapus</button></form></td>
            @endif
        </tr>
    @empty
        <tr><td colspan="9" class="empty">Belum ada transaksi.</td></tr>
    @endforelse
    </tbody>
</table></div>

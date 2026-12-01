<div class="table-wrap"><table>
    <thead><tr><th>Jatuh Tempo</th><th>Anggota</th><th>Ke</th><th class="num">Tagihan</th><th></th></tr></thead>
    <tbody>
    @forelse ($items as $i)
        @php($m = $i->loan->member)
        @php($pesan = "Assalamualaikum/Salam sejahtera Bapak/Ibu {$m->nama},\n\nMengingatkan angsuran ke-{$i->angsuran_ke} pinjaman {$i->loan->no_pinjaman} sebesar ".rp($i->jumlah())." ".($i->isTerlambat() ? 'telah jatuh tempo pada' : 'akan jatuh tempo pada')." ".tgl($i->jatuh_tempo, 'd F Y').".\n\nTerima kasih.\n- ".setting('nama_koperasi'))
        <tr>
            <td>{{ tgl($i->jatuh_tempo) }} @if ($i->isTerlambat())<br><span class="badge bad">{{ (int) $i->jatuh_tempo->diffInDays(today()) }} hari</span>@endif</td>
            <td><a href="{{ route('admin.loans.show', $i->loan) }}">{{ $m->nama }}</a><br><small>{{ $m->rumah() }}</small></td>
            <td>{{ $i->angsuran_ke }}/{{ $i->loan->tenor }}</td>
            <td class="num">{{ rp($i->jumlah()) }}</td>
            <td>@if ($link = wa_link($m->no_hp, $pesan))<a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">WA</a>@endif</td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">{{ $kosong ?? 'Tidak ada data.' }}</td></tr>
    @endforelse
    </tbody>
</table></div>

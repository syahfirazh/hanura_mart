<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice Stokis {{ $tx->number }}</title><link rel="icon" href="{{ asset('img/brand/favicon.png') }}">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#FFF8E8;color:#0F3D24;margin:0;padding:24px}
.sheet{max-width:820px;margin:0 auto;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 20px 50px -20px rgba(15,61,36,.35)}
.head{padding:22px 32px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;border-bottom:5px solid #F5A021;background:#fff}
.brand{display:flex;align-items:center;gap:12px}.brand img.l{height:58px}.brand b{font-size:26px;letter-spacing:-.5px;display:block;line-height:1;color:#0F3D24}
.gg{display:flex;align-items:center;gap:6px;font-size:10px;font-weight:800;letter-spacing:.18em;margin-top:6px;color:#1B6B3A}.gg img{width:16px;height:16px;border-radius:50%}.gg i{color:#F5A021;font-style:normal}
.r{text-align:right}.r h1{margin:0;font-size:24px}.num{font-weight:700;color:#6b7c75;font-size:13px}.tag{display:inline-block;background:#F5A021;color:#0F3D24;font-size:10px;font-weight:800;padding:4px 10px;border-radius:99px;letter-spacing:.1em;margin-top:6px}
.body{padding:26px 32px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:22px;font-size:13px;line-height:1.55}.grid b.h{display:block;font-size:10px;letter-spacing:.15em;color:#1B6B3A;text-transform:uppercase;margin-bottom:4px}
table{width:100%;border-collapse:collapse;margin-top:22px;font-size:13px}th{background:#0F3D24;color:#fff;text-align:left;padding:10px 12px;font-size:11px;letter-spacing:.08em}th.n,td.n{text-align:right}td{padding:10px 12px;border-bottom:1px solid #eee}
.tot{margin:16px 0 0 auto;width:300px;background:#F5A021;border-radius:12px;padding:12px 16px;font-weight:800;display:flex;justify-content:space-between}
.sign{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:46px;font-size:12px}.sign div{border-top:1px solid #999;padding-top:6px;margin-top:64px;color:#667}
.muted{color:#6b7c75;font-size:12px}.actions{max-width:820px;margin:0 auto 16px;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap}
.btn{background:#0F3D24;color:#fff;border:0;padding:11px 20px;border-radius:12px;font-weight:700;font-family:inherit;cursor:pointer;text-decoration:none;font-size:14px}.btn.g{background:#F5A021;color:#0F3D24}.btn.o{background:#fff;color:#0F3D24;border:1px solid #cbd5c0}
@media(max-width:600px){.grid,.sign{grid-template-columns:1fr}.body,.head{padding:18px}.tot{width:100%}}
@media print{body{background:#fff;padding:0}.actions{display:none}.sheet{box-shadow:none;border-radius:0}@page{margin:10mm}}
</style></head>
<body>
<div class="actions">
    <a class="btn o" href="{{ $viewer === 'admin' ? route('admin.stokis.show', $tx->warehouse->user_id) : route('stokis.gudang.history') }}">← Kembali</a>
    <button class="btn" onclick="window.print()">🖨 Cetak</button>
    <a class="btn g" href="{{ $viewer === 'admin' ? route('admin.gudang.doc.pdf', $tx) : route('stokis.gudang.doc.pdf', $tx) }}">⬇ Unduh PDF</a>
</div>
<div class="sheet">
    <div class="head">
        <div class="brand"><img class="l" src="{{ asset('img/brand/hanura.png') }}" alt="Logo Gerai Pangan Nurani"><div>
            <div class="gg"><img src="{{ asset('img/brand/gph.png') }}" alt="GPH">GPH <i>|</i> <img src="{{ asset('img/brand/gpn.png') }}" alt="GPN">GPN</div></div></div>
        <div class="r"><h1>INVOICE STOKIS</h1><div class="num">{{ $tx->number }}</div><div class="num">{{ $tx->created_at->format('d/m/Y H:i') }}</div><span class="tag">{{ $tx->type === 'in' ? 'BARANG MASUK GUDANG' : 'BARANG KELUAR GUDANG' }}</span></div>
    </div>
    <div class="body">
        @php($w = $tx->warehouse)
        <div class="grid">
            <div><b class="h">Gudang</b><strong>{{ $w->name }}</strong><br>Stokis: {{ $w->user?->name }}<br>Telp: {{ \App\Support\Fmt::localPhone($w->phone) }}<br>{{ $w->district?->name }} · {{ $w->dapil?->name }}<br><span class="muted">{{ $w->address }}</span><br><span class="muted">Dibuat oleh: {{ $tx->user?->name ?? '-' }}</span></div>
            <div><b class="h">{{ $tx->type === 'in' ? 'Asal Barang' : 'Dikirim Ke' }}</b>
                @if ($tx->type === 'in')<strong>{{ $tx->source_note ?: 'Penerimaan gudang' }}</strong>
                @elseif ($tx->destination_type === 'dpc')<strong>DPC (Toko / Sekretariat)</strong><br><span class="muted">Stok toko DPC bertambah sesuai dokumen ini.</span>
                @else @php($p = $tx->pac?->pacProfile)<strong>{{ $p?->pac_name }}</strong><br>Koordinator: {{ $p?->coordinator_name }}<br>Telp: {{ \App\Support\Fmt::localPhone($p?->phone) }}<br>Kec. {{ $p?->district?->name }} · {{ $p?->dapil?->name }}<br><span class="muted">{{ $p?->address }}</span>@endif
                @if ($tx->distribution)<br><span class="muted">Ref. pesanan borongan:</span> <strong>{{ $tx->distribution->order->invoice_no }}</strong>@endif</div>
        </div>
        <table><thead><tr><th>#</th><th>PRODUK</th><th class="n">JUMLAH</th><th>SATUAN</th></tr></thead><tbody>
            @foreach ($tx->items as $i => $it)<tr><td>{{ $i + 1 }}</td><td>{{ $it->product_name }}</td><td class="n"><b>{{ $it->qty }}</b></td><td>{{ $it->unit }}</td></tr>@endforeach</tbody></table>
        <div class="tot"><span>TOTAL BARANG</span><span>{{ $tx->total_qty }}</span></div>
        @if ($tx->note)<p class="muted" style="margin-top:16px">Catatan: {{ $tx->note }}</p>@endif
        <div class="sign"><div>Pengirim (Stokis)<br><b>{{ $tx->user?->name ?? $w->user?->name }}</b></div><div>{{ $tx->type === 'in' ? 'Penerima (Gudang)' : 'Penerima' }}<br>(nama jelas & tanda tangan)</div></div>
        <p class="muted" style="margin-top:28px;text-align:center">Invoice Stokis dibuat otomatis oleh sistem {{ config('hanura.name') }} sebagai bukti {{ $tx->type === 'in' ? 'penerimaan' : 'pengeluaran' }} barang gudang.</p>
    </div>
</div>
</body></html>
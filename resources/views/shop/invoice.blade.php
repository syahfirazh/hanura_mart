<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice {{ $order->invoice_no }}</title>
<link rel="icon" href="{{ asset('img/brand/favicon.png') }}">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#FFF8E8;color:#0F3D24;margin:0;padding:24px}
.sheet{max-width:800px;margin:0 auto;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 20px 50px -20px rgba(15,61,36,.35)}
.head{background:linear-gradient(120deg,#0F3D24,#1B6B3A);color:#fff;padding:26px 32px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;border-bottom:5px solid #F5A021}
.brand{display:flex;align-items:center;gap:12px}
.brand-logos{display:flex;align-items:center;gap:8px}
.brand-logos img{height:48px;width:48px;border-radius:50%;background:#fff;padding:2px;object-fit:cover;display:block}
.brand-lion{height:54px;width:auto;object-fit:contain;display:block}
.brand small{font-size:10px;letter-spacing:.2em;color:#FFE5A3;font-weight:800;display:block}
.head .r{text-align:right}
.head h1{margin:0;font-size:26px;line-height:1.1}
.tag{display:inline-block;background:#F5A021;color:#0F3D24;font-size:10px;font-weight:800;padding:4px 10px;border-radius:99px;letter-spacing:.1em;margin-top:6px}
.body{padding:28px 32px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;font-size:13px}
.grid b{display:block;font-size:10px;letter-spacing:.15em;color:#1B6B3A;text-transform:uppercase;margin-bottom:4px}
table{width:100%;border-collapse:collapse;margin-top:22px;font-size:13px}
th{background:#0F3D24;color:#fff;text-align:left;padding:10px 12px;font-size:11px;letter-spacing:.08em}
th:last-child,td:last-child{text-align:right}
td{padding:10px 12px;border-bottom:1px solid #eee}
.tot{margin-left:auto;width:300px;margin-top:18px;font-size:13px}
.tot div{display:flex;justify-content:space-between;padding:5px 0}
.tot .g{background:#F5A021;border-radius:12px;padding:12px 14px;font-weight:800;font-size:16px;margin-top:6px}
.muted{color:#6b7c75;font-size:12px}
.actions{max-width:800px;margin:0 auto 16px;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap}
.btn{background:#0F3D24;color:#fff;border:0;padding:11px 20px;border-radius:12px;font-weight:700;font-family:inherit;cursor:pointer;text-decoration:none;font-size:14px}
.btn.g{background:#F5A021;color:#0F3D24}
.btn.o{background:#fff;color:#0F3D24;border:1px solid #cbd5c0}
@media(max-width:600px){
  .grid{grid-template-columns:1fr}
  .body,.head{padding:20px}
  .tot{width:100%}
  .head .r{text-align:left}
}
@media print{
  body{background:#fff;padding:0}
  .actions{display:none}
  .sheet{box-shadow:none;border-radius:0}
  @page{margin:10mm}
}
</style>
</head>
<body>
<div class="actions">
    @php($back = match ($viewer) { 'admin' => route('admin.orders.show', $order), 'owner' => route('owner.transactions'), 'stokis' => url()->previous(), 'pac' => route('pac.orders'), default => route('shop.index') })
    <a class="btn o" href="{{ $back }}">← Kembali</a>
    <button class="btn" onclick="window.print()">🖨 Cetak</button>
    <a class="btn g" href="{{ $pdfUrl }}">⬇ Unduh PDF</a>
</div>
<div class="sheet">
    <div class="head">
        @php($isAdminOrOwner = in_array($viewer ?? '', ['admin', 'owner'], true))
        <div class="brand">
            @if ($isAdminOrOwner)
                <img src="{{ asset('img/brand/hanura.png') }}" alt="Logo Gerai Pangan Nurani" class="brand-lion">
                <div><small>GPH &nbsp;|&nbsp; GPN</small></div>
            @else
                <div class="brand-logos">
                    <img src="{{ asset('img/brand/gph.png') }}" alt="Gerai Pangan Hemat">
                    <img src="{{ asset('img/brand/gpn.png') }}" alt="Gerai Pangan Nurani">
                </div>
                <div><small>GPH &nbsp;|&nbsp; GPN</small></div>
            @endif
        </div>
        <div class="r">
            <h1>INVOICE</h1>
            <div style="font-weight:700;color:#FFE5A3">{{ $order->invoice_no }}</div>
            <span class="tag">{{ $order->channel === 'pac' ? 'INVOICE BORONGAN PAC' : ($order->channel === 'pos' ? 'STRUK KASIR (POS)' : ($order->channel === 'program' ? 'PENJUALAN PROGRAM' : 'PEMBELIAN ONLINE')) }}</span>
        </div>
    </div>
    <div class="body">
        <div class="grid">
            <div><b>Ditagihkan kepada</b>
                @if ($order->channel === 'pac' && $order->user?->pacProfile)
                    @php($p = $order->user->pacProfile)
                    <strong>{{ $p->pac_name }}</strong><br>Koordinator: {{ $p->coordinator_name }}<br>Telp: {{ \App\Support\Fmt::localPhone($p->phone) }}<br>Kec. {{ $p->district?->name }} · {{ $p->dapil?->name }}<br><span class="muted">{{ $p->address }}</span>
                @else
                    <strong>{{ $order->customer_name ?: ($order->customer?->name ?: 'Pelanggan (walk-in)') }}</strong>
                    @if ($order->customer)
                        @if (!empty($order->customer->nik))
                            <br>NIK: {{ $order->customer->nik }}
                        @endif
                        @php($custPhone = $order->customer->phone ?? $order->customer_phone)
                        @if (!empty($custPhone))
                            <br>Telp: {{ \App\Support\Fmt::localPhone($custPhone) }}
                        @endif
                    @elseif (!empty($order->customer_phone))
                        <br>Telp: {{ \App\Support\Fmt::localPhone($order->customer_phone) }}
                    @endif
                @endif</div>
            <div><b>Detail</b>
                Tanggal: {{ ($order->paid_at ?? $order->created_at)->format('d/m/Y H:i') }}<br>No. Pesanan: {{ $order->order_number }}<br>
                Metode: {{ strtoupper($order->paymentMethod?->code ?? '-') }}<br>Status: <strong>{{ $order->payment_label }}</strong>
                @if ($order->transaction)<br>No. Transaksi: {{ $order->transaction->transaction_number }}@endif
                @if ($order->program)<br>Program: {{ $order->program->name }}@endif
                @if (in_array($order->channel, ['pos', 'program']) && $order->cashier)<br>Kasir: {{ $order->cashier->name }}@endif
                @if ($order->wargaImport)<br>Dokumen warga: {{ $order->wargaImport->original_name }} ({{ $order->wargaImport->valid_rows }} warga)@endif</div>
        </div>
        <table><thead><tr><th>#</th><th>PRODUK</th><th>QTY</th><th>HARGA</th><th>SUBTOTAL</th></tr></thead><tbody>
            @foreach ($order->items as $i => $it)
                <tr><td>{{ $i + 1 }}</td><td>{{ $it->product_name }}</td><td>{{ $it->qty }} {{ $it->unit }}</td><td>@rp($it->unit_price)@if ($it->unit_price < $it->base_price)<br><small class="muted"><s>@rp($it->base_price)</s></small>@endif</td><td>@rp($it->subtotal)</td></tr>
            @endforeach</tbody></table>
        <div class="tot">
            <div><span>Subtotal</span><span>@rp($order->subtotal)</span></div>
            <div><span>Diskon / Promo</span><span>− @rp($order->discount_total)</span></div>
            @if ($order->extra_fee > 0)<div><span>Biaya layanan</span><span>@rp($order->extra_fee)</span></div>@endif
            <div class="g"><span>TOTAL</span><span>@rp($order->grand_total)</span></div>
            @if ($order->cash_received)<div><span>Tunai</span><span>@rp($order->cash_received)</span></div><div><span>Kembali</span><span>@rp($order->change_amount)</span></div>@endif
        </div>
        <p class="muted" style="margin-top:30px;text-align:center">Terima kasih telah berbelanja di {{ config('hanura.name') }}.<br>{{ config('hanura.address') }} · {{ config('hanura.phone') }}</p>
    </div>
</div>
</body>
</html>
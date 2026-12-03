<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $order->order_number }}</title>
    <style>
        *{box-sizing:border-box}body{font-family:'Courier New',monospace;font-size:12px;color:#000;margin:0;background:#eee;padding:16px}
        .paper{width:302px;margin:0 auto;background:#fff;padding:14px 12px}.c{text-align:center}.b{font-weight:bold}
        hr{border:0;border-top:1px dashed #000;margin:8px 0}.row{display:flex;justify-content:space-between;gap:8px}
        .item{margin-bottom:4px}.btns{text-align:center;margin-bottom:12px}button{padding:10px 18px;font-weight:bold;border-radius:8px;border:0;background:#173F35;color:#fff;cursor:pointer}
        @media print{body{background:#fff;padding:0}.paper{width:100%;padding:0}.btns{display:none}@page{margin:4mm}}
    </style>
</head>
<body>
    <div class="btns"><button onclick="window.print()">Cetak Struk</button></div>
    <div class="paper">
        <div class="c b" style="font-size:15px">{{ config('hanura.name') }}</div>
        <div class="c">{{ config('hanura.address') }}<br>{{ config('hanura.phone') }}</div>
        <hr>
        <div class="row"><span>No</span><span>{{ $order->order_number }}</span></div>
        <div class="row"><span>Tgl</span><span>{{ ($order->paid_at ?? $order->created_at)->format('d/m/Y H:i') }}</span></div>
        @if ($order->program)<div class="row"><span>Program</span><span>{{ $order->program->name }}</span></div>@endif
        <div class="row"><span>Kasir</span><span>{{ $order->cashier?->name ?? '-' }}</span></div>
        @if ($order->customer_name)<div class="row"><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div>@endif
        <hr>
        @foreach ($order->items as $it)
            <div class="item"><div>{{ $it->product_name }}</div>
                <div class="row"><span>{{ $it->qty }} x {{ number_format($it->unit_price, 0, ',', '.') }}</span><span>{{ number_format($it->subtotal, 0, ',', '.') }}</span></div></div>
        @endforeach
        <hr>
        <div class="row"><span>Subtotal</span><span>{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
        @if ($order->discount_total > 0)<div class="row"><span>Diskon</span><span>-{{ number_format($order->discount_total, 0, ',', '.') }}</span></div>@endif
        <div class="row b" style="font-size:14px"><span>TOTAL</span><span>{{ number_format($order->grand_total, 0, ',', '.') }}</span></div>
        <div class="row"><span>Bayar ({{ $order->paymentMethod?->name }})</span><span>{{ number_format($order->cash_received ?: $order->grand_total, 0, ',', '.') }}</span></div>
        @if ($order->cash_received)<div class="row"><span>Kembali</span><span>{{ number_format($order->change_amount, 0, ',', '.') }}</span></div>@endif
        <hr>
        <div class="c">Terima kasih atas kunjungan Anda!<br>Barang yang sudah dibeli tidak dapat ditukar.</div>
    </div>
    @if (request('auto'))<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>@endif
</body>
</html>

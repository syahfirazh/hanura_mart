<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Transaction;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Menghitung harga ulang di server (tidak percaya harga dari klien).
     *
     * @param array<int,int> $qtyByProduct [product_id => qty]
     * @param string $channel online | pos | pac
     */
    public function priceLines(array $qtyByProduct, int $extraFee = 0, string $channel = 'online'): array
    {
        if ($channel === 'program') {
            throw new \DomainException('Penjualan program memakai barang program (priceProgramLines).');
        }
        if (empty($qtyByProduct)) {
            throw new \DomainException('Keranjang masih kosong.');
        }

        $audience = $channel === 'pac' ? 'pac' : 'general';
        $products = Product::with('promotions')->whereIn('id', array_keys($qtyByProduct))->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;
        $discount = 0;

        foreach ($qtyByProduct as $pid => $qty) {
            $qty = (int) $qty;
            $p = $products[$pid] ?? null;

            $sellable = false;
            if ($p && $p->is_active) {
                $sellable = match ($channel) {
                    'pac'   => (bool) $p->sell_pac,
                    'pos'   => (bool) $p->sell_offline && !$p->sell_pac,
                    default => (bool) $p->sell_online && !$p->sell_pac,
                };
            }

            if (!$sellable) {
                throw new \DomainException('Ada produk yang sudah tidak tersedia untuk jalur penjualan ini. Silakan periksa kembali.');
            }
            if ($qty < 1) {
                throw new \DomainException("Jumlah untuk {$p->name} tidak valid.");
            }
            if ($qty > $p->stock) {
                throw new \DomainException("Stok {$p->name} tidak mencukupi (tersisa {$p->stock} {$p->unit}).");
            }

            $base = (int) $p->price;
            $unit = (int) $p->finalPriceFor($audience);
            $lines[] = [
                'product_id'     => $p->id,
                'product_name'   => $p->name,
                'product_sku'    => $p->sku,
                'unit'           => $p->unit,
                'base_price'     => $base,
                'unit_price'     => $unit,
                'qty'            => $qty,
                'discount_total' => ($base - $unit) * $qty,
                'subtotal'       => $unit * $qty,
            ];
            $subtotal += $base * $qty;
            $discount += ($base - $unit) * $qty;
        }

        return [
            'lines'     => $lines,
            'subtotal'  => $subtotal,
            'discount'  => $discount,
            'extra_fee' => $extraFee,
            'total'     => $subtotal - $discount + $extraFee,
        ];
    }

    /**
     * Harga ulang kasir PROGRAM di server. Hanya barang milik program ini (aktif) dengan harga barang
     * + promo program; tidak menyentuh produk toko, promo toko, atau stok toko.
     *
     * @param array<int,int> $qtyByItem [program_item_id => qty]
     */
    public function priceProgramLines(int $programId, array $qtyByItem): array
    {
        if (empty($qtyByItem)) {
            throw new \DomainException('Keranjang masih kosong.');
        }
        $items = \App\Models\ProgramItem::where('program_id', $programId)->whereIn('id', array_keys($qtyByItem))->get()->keyBy('id');
        $promos = \App\Models\ProgramPromo::where('program_id', $programId)->where('is_active', true)->get()->keyBy('program_item_id');
        $lines = [];
        $subtotal = 0;
        $discount = 0;
        foreach ($qtyByItem as $id => $qty) {
            $qty = (int) $qty;
            $it = $items->get($id);
            if (!$it || !$it->is_active) {
                throw new \DomainException('Ada barang yang tidak tersedia di program ini. Silakan periksa kembali.');
            }
            if ($qty < 1) {
                throw new \DomainException("Jumlah untuk {$it->name} tidak valid.");
            }
            if ($qty > $it->stock) {
                throw new \DomainException("Stok {$it->name} tidak mencukupi (tersisa {$it->stock} {$it->unit}).");
            }
            $base = (int) $it->price;
            $unit = (int) ($promos->get($it->id)?->applyTo($base) ?? $base);
            $lines[] = [
                'product_id' => null, 'program_item_id' => $it->id, 'product_name' => $it->name, 'product_sku' => $it->sku,
                'unit' => $it->unit, 'base_price' => $base, 'unit_price' => $unit, 'qty' => $qty,
                'discount_total' => ($base - $unit) * $qty, 'subtotal' => $unit * $qty,
            ];
            $subtotal += $base * $qty;
            $discount += ($base - $unit) * $qty;
        }
        return ['lines' => $lines, 'subtotal' => $subtotal, 'discount' => $discount, 'extra_fee' => 0, 'total' => $subtotal - $discount];
    }

    public function generateNumber(string $prefix): string
    {
        do {
            $number = $prefix . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());
        return $number;
    }

    /** Membuat pesanan (status: menunggu pembayaran) beserta snapshot item. */
    public function create(array $priced, array $attrs, string $prefix): Order
    {
        return DB::transaction(function () use ($priced, $attrs, $prefix) {
            $order = Order::create(array_merge([
                'order_number'       => $this->generateNumber($prefix),
                'access_token'       => Str::random(40),
                'subtotal'           => $priced['subtotal'],
                'discount_total'     => $priced['discount'],
                'extra_fee'          => $priced['extra_fee'],
                'grand_total'        => $priced['total'],
                'payment_status'     => 'pending',
                'fulfillment_status' => 'pending',
            ], $attrs));
            foreach ($priced['lines'] as $line) {
                $order->items()->create($line);
            }
            return $order;
        });
    }

    /**
     * Menandai pesanan LUNAS: kurangi stok utama untuk online/POS/PAC (sebagai hak milik PAC),
     * buat transaksi, simpan pembayaran, terbitkan invoice. Idempotent.
     */
    public function markPaid(Order $order, string $provider, ?string $providerRef = null, array $raw = [], array $extra = []): Order
    {
        return DB::transaction(function () use ($order, $provider, $providerRef, $raw, $extra) {
            $o = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($o->payment_status === 'paid') {
                return $o;
            }

            $notes = [];
            $now = now();
            $deductsCentral = $o->channel !== 'program';

            if ($deductsCentral && !$o->stock_deducted_at) {
                $ids = $o->items->pluck('product_id')->filter()->unique()->sort()->values()->all();
                $products = Product::withTrashed()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($o->items as $item) {
                    $p = $products[$item->product_id] ?? null;
                    if (!$p) {
                        continue;
                    }
                    $deduct = min($item->qty, $p->stock);
                    if ($deduct < $item->qty) {
                        $notes[] = "PERHATIAN: stok {$p->name} kurang " . ($item->qty - $deduct) . " {$p->unit} saat pembayaran diterima.";
                    }
                    if ($deduct > 0) {
                        StockService::move(
                            $p,
                            -$deduct,
                            match ($o->channel) {
                                'pos'     => 'sale_pos',
                                'pac'     => 'sale_pac',
                                'program' => 'sale_program',
                                default   => 'sale_online',
                            },
                            match ($o->channel) {
                                'pac'   => 'Reservasi borongan PAC ' . $o->order_number,
                                default => 'Pesanan ' . $o->order_number,
                            },
                            'order',
                            $o->id,
                            $o->cashier_id
                        );
                    }
                }
                $o->stock_deducted_at = $now;
            }

            if ($o->channel === 'program') {
                $ids = $o->items->pluck('program_item_id')->filter()->unique()->sort()->values()->all();
                $pitems = \App\Models\ProgramItem::withTrashed()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($o->items as $item) {
                    $pi = $pitems->get($item->program_item_id);
                    if (!$pi) {
                        continue;
                    }
                    $deduct = min($item->qty, $pi->stock);
                    if ($deduct < $item->qty) {
                        $notes[] = "PERHATIAN: stok {$pi->name} kurang " . ($item->qty - $deduct) . " {$pi->unit} saat pembayaran diterima.";
                    }
                    if ($deduct > 0) {
                        ProgramStockService::move($pi, -$deduct, 'sale', 'Pesanan ' . $o->order_number, $o->id, $o->cashier_id);
                    }
                }
                $o->stock_deducted_at = $now;
            }

            foreach ($o->channel === 'program' ? [] : $o->items as $item) {
                if ($item->discount_total > 0) {
                    $prod = Product::withTrashed()->with('promotions')->find($item->product_id);
                    foreach (($prod?->promotions ?? []) as $promo) {
                        if ($promo->usage_limit !== null) {
                            $promo->increment('used_count', $item->qty);
                        }
                    }
                }
            }

            $o->fill($extra);
            $o->payment_status     = 'paid';
            $o->paid_at            = $now;
            $o->fulfillment_status = in_array($o->channel, ['pos', 'program'], true) ? 'completed' : 'processing';
            if ($notes) {
                $o->notes = trim(($o->notes ? $o->notes . "\n" : '') . implode("\n", $notes));
            }
            $o->save();

            $payment = $o->payments()->latest('id')->first();
            $payload = [
                'status'       => 'paid',
                'paid_at'      => $now,
                'provider_ref' => $providerRef ?: ($payment?->provider_ref),
            ];
            if ($raw) {
                $payload['raw_response'] = $raw;
            }
            if ($payment) {
                $payment->update($payload);
            } else {
                Payment::create($payload + [
                    'order_id'          => $o->id,
                    'payment_method_id' => $o->payment_method_id,
                    'provider'          => $provider,
                    'amount'            => $o->grand_total,
                ]);
            }

            Transaction::firstOrCreate(
                ['order_id' => $o->id],
                [
                    'transaction_number' => $this->generateTransactionNumber(),
                    'channel'            => $o->channel,
                    'payment_method_id'  => $o->payment_method_id,
                    'amount'             => $o->grand_total,
                    'status'             => 'success',
                    'occurred_at'        => $now,
                ]
            );

            Invoice::firstOrCreate(
                ['order_id' => $o->id],
                ['invoice_number' => $this->generateInvoiceNumber($o->channel), 'issued_at' => $now]
            );

            Audit::record('ORDER_PAID', "Pembayaran {$o->order_number} berhasil ({$provider}).", 'order', $o->id);
            return $o;
        });
    }

    public function markFailed(Order $order, string $status = 'failed'): Order
    {
        return DB::transaction(function () use ($order, $status) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($o->payment_status !== 'pending') {
                return $o;
            }
            $o->payment_status     = $status;
            $o->fulfillment_status = 'cancelled';
            $o->save();
            $o->payments()->where('status', 'pending')->update(['status' => $status]);
            return $o;
        });
    }

    /** Hanya menghanguskan pesanan yang masih 'pending' (bukan 'waiting_approval' / 'rejected'). */
    public function expireStale(): int
    {
        $count = 0;
        Order::where('payment_status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->limit(200)
            ->get()
            ->each(function (Order $o) use (&$count) {
                $this->markFailed($o, 'expired');
                $count++;
            });
        return $count;
    }

    public function cancel(Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            $o = Order::with(['items', 'distribution'])->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($o->distribution && !in_array($o->distribution->status, ['pending_confirmation', 'cancelled'], true)) {
                throw new \DomainException('Pesanan sudah diproses stokis. Batalkan distribusinya terlebih dahulu.');
            }
            if ($o->fulfillment_status === 'cancelled' && $o->payment_status !== 'paid') {
                return $o;
            }

            if ($o->payment_status === 'paid') {
                if ($o->stock_deducted_at && $o->channel === 'program') {
                    $ids = $o->items->pluck('program_item_id')->filter()->unique()->sort()->values()->all();
                    $pitems = \App\Models\ProgramItem::withTrashed()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    foreach ($o->items as $item) {
                        if ($pi = $pitems->get($item->program_item_id)) {
                            ProgramStockService::move($pi, $item->qty, 'return', 'Pembatalan ' . $o->order_number, $o->id);
                        }
                    }
                    $o->stock_deducted_at = null;
                } elseif ($o->stock_deducted_at) {
                    $ids = $o->items->pluck('product_id')->filter()->unique()->sort()->values()->all();
                    $products = Product::withTrashed()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    foreach ($o->items as $item) {
                        if ($p = $products[$item->product_id] ?? null) {
                            StockService::move($p, $item->qty, 'return', 'Pembatalan ' . $o->order_number, 'order', $o->id);
                        }
                    }
                    $o->stock_deducted_at = null;
                }
                $o->payment_status = 'refunded';
                Transaction::where('order_id', $o->id)->update(['status' => 'refunded']);
                Payment::where('order_id', $o->id)->update(['status' => 'refunded']);
            } elseif (in_array($o->payment_status, ['pending', 'waiting_approval', 'rejected'], true)) {
                $o->payment_status = 'cancelled';
                $o->payments()->whereIn('status', ['pending', 'waiting_approval', 'rejected'])->update(['status' => 'cancelled']);
            }

            if ($o->distribution && $o->distribution->status === 'pending_confirmation') {
                app(DistributionService::class)->cancel($o->distribution, 'Pesanan dibatalkan admin.');
            }

            $o->fulfillment_status = 'cancelled';
            if ($reason) {
                $o->notes = trim(($o->notes ? $o->notes . "\n" : '') . 'Dibatalkan: ' . $reason);
            }
            $o->save();
            Audit::record('ORDER_CANCELLED', "Pesanan {$o->order_number} dibatalkan." . ($reason ? " Alasan: {$reason}" : ''), 'order', $o->id);
            return $o;
        });
    }

    protected function generateTransactionNumber(): string
    {
        do {
            $n = 'TRX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Transaction::where('transaction_number', $n)->exists());
        return $n;
    }

    protected function generateInvoiceNumber(string $channel): string
    {
        $p = match ($channel) {
            'pac'     => 'INV-PAC',
            'pos'     => 'INV-POS',
            'program' => 'INV-PRG',
            default   => 'INV',
        };
        do {
            $n = $p . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Invoice::where('invoice_number', $n)->exists());
        return $n;
    }
}
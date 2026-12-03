<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'sku', 'barcode', 'name', 'slug', 'description', 'image', 'unit',
        'price', 'discount_price', 'stock', 'min_stock',
        'is_active', 'sell_online', 'sell_offline', 'sell_pac', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price'          => 'integer',
            'discount_price' => 'integer',
            'stock'          => 'integer',
            'min_stock'      => 'integer',
            'is_active'      => 'boolean',
            'sell_online'    => 'boolean',
            'sell_offline'   => 'boolean',
            'sell_pac'       => 'boolean',
            'is_featured'    => 'boolean',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function promotions()
    {
        return $this->belongsToMany(Promotion::class, 'promotion_products');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function warehouseStocks()
    {
        return $this->hasMany(WarehouseStock::class);
    }

    // ---------- Scope ----------
    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** Produk yang tampil di website umum (bukan khusus PAC). */
    public function scopeOnline($q)
    {
        return $q->where('is_active', true)
            ->where('sell_online', true)
            ->where('sell_pac', false);
    }

    /** Produk khusus katalog PAC (borongan). */
    public function scopeForPac($q)
    {
        return $q->where('is_active', true)
            ->where('sell_pac', true);
    }

    /** Produk yang tampil di POS kasir (bukan khusus PAC). */
    public function scopeOffline($q)
    {
        return $q->where('is_active', true)
            ->where('sell_offline', true)
            ->where('sell_pac', false);
    }

    public function scopeLowStock($q)
    {
        return $q->whereColumn('stock', '<=', 'min_stock');
    }

    // ---------- Helper Audiens & Harga ----------
    public function activePromotionsFor(string $audience = 'general')
    {
        return $this->promotions->filter(
            fn ($promo) => $promo->isRunning() && $promo->appliesToAudience($audience)
        );
    }

    public function finalPriceFor(string $audience = 'general'): int
    {
        $best = (int) $this->price;
        if ($this->discount_price !== null && $this->discount_price > 0 && $this->discount_price < $best) {
            $best = (int) $this->discount_price;
        }
        foreach ($this->activePromotionsFor($audience) as $promo) {
            $candidate = $promo->applyTo((int) $this->price);
            if ($candidate < $best) {
                $best = $candidate;
            }
        }
        return max(0, $best);
    }

    public function hasDiscountFor(string $audience = 'general'): bool
    {
        return $this->finalPriceFor($audience) < (int) $this->price;
    }

    public function discountPercentFor(string $audience = 'general'): int
    {
        if ($this->price <= 0) {
            return 0;
        }
        return (int) round((($this->price - $this->finalPriceFor($audience)) / $this->price) * 100);
    }

    // ---------- Accessor ----------
    public function getImageUrlAttribute(): string
    {
        return asset($this->image ?: 'img/products/placeholder.svg');
    }

    protected function activeAudience(): string
    {
        return Fmt::bulk() ? 'pac' : 'general';
    }

    /** Harga akhir sesuai konteks user saat ini (PAC vs umum). */
    public function getFinalPriceAttribute(): int
    {
        return $this->finalPriceFor($this->activeAudience());
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->hasDiscountFor($this->activeAudience());
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->discountPercentFor($this->activeAudience());
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return $this->stock <= 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->min_stock;
    }

    public function getChannelLabelAttribute(): string
    {
        if ($this->sell_pac) {
            return 'Khusus PAC';
        }
        return match (true) {
            $this->sell_online && $this->sell_offline => 'Online & Offline',
            $this->sell_online                        => 'Online',
            $this->sell_offline                       => 'Offline (POS)',
            default                                   => 'Tidak dijual',
        };
    }
}
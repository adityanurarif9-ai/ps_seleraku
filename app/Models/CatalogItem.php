<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CatalogItem extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;

    public const CATEGORIES = [
        'Konsol' => 'Konsol',
        'Makanan' => 'Makanan',
        'Minuman' => 'Minuman',
        'Camilan' => 'Camilan',
    ];

    public const PLATFORMS = [
        'ps5' => 'PlayStation 5',
        'ps4' => 'PlayStation 4',
        'ps3' => 'PlayStation 3',
        'nintendo' => 'Nintendo Switch',
    ];

    public static function platformOptions(): array
    {
        $options = self::PLATFORMS;
        foreach (self::where('category', 'Konsol')->whereNotNull('platform')->distinct()->orderBy('platform')->pluck('platform') as $platform) {
            if ($platform !== 'other' && trim($platform) !== '') {
                $options[$platform] ??= $platform;
            }
        }

        return $options;
    }

    public static function normalizePlatform(?string $value): ?string
    {
        $value = trim($value ?? '');
        foreach (self::PLATFORMS as $key => $label) {
            if (strcasecmp($value, $key) === 0 || strcasecmp($value, $label) === 0) {
                return $key;
            }
        }

        return $value === '' ? null : $value;
    }

    protected $attributes = ['is_visible' => true];

    protected $fillable = ['name', 'category', 'price', 'stock', 'daily_price', 'platform', 'description', 'image_path', 'games', 'is_visible'];

    public function platformKey(): string
    {
        if ($this->platform) {
            return $this->platform;
        }
        $name = strtolower($this->name);

        return str_contains($name, 'nintendo') ? 'nintendo' : (str_contains($name, '5') ? 'ps5' : (str_contains($name, '4') ? 'ps4' : (str_contains($name, '3') ? 'ps3' : 'other')));
    }

    public function image(): string
    {
        if ($this->image_path) {
            return $this->image_path;
        }

        $menuPhoto = match (mb_strtolower(trim($this->name))) {
            'mie goreng', 'mi goreng' => 'images/menu-mie-goreng.jpg',
            'nasi goreng' => 'images/fnb-nasgor.jpg',
            'es teh' => 'images/menu-es-teh.jpg',
            'air mineral' => 'images/menu-air-mineral.jpg',
            'kentang goreng' => 'images/menu-kentang-goreng.jpg',
            'keripik' => 'images/menu-keripik.jpg',
            default => null,
        };
        if ($this->category !== 'Konsol' && $menuPhoto !== null) {
            return $menuPhoto;
        }

        return match ($this->platformKey()) {
            'ps5' => 'images/ps5-ultra.png','ps4' => 'images/ps4-pro.png','ps3' => 'images/ps3-unit.png','nintendo' => 'images/nintendo-unit.png',default => $this->category === 'Konsol' ? 'logo-ps-seleraku-transparent.png' : ($this->category === 'Minuman' ? 'images/fnb-esteh.jpg' : 'images/fnb-kentang.jpg')
        };
    }

    protected static function booted(): void
    {
        static::deleting(function (self $item) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($item) {
                self::whereKey($item->id)->lockForUpdate()->firstOrFail();
                if (RentalReservation::where('catalog_item_id', $item->id)->whereIn('status', ['pending','confirmed','playing'])->exists()
                    || PlaySession::where('catalog_item_id', $item->id)->where(function ($q) { $q->where('status','paused')->orWhere(fn ($q) => $q->where('status','running')->where('ends_at','>',now())); })->exists()) {
                    throw ValidationException::withMessages(['catalog'=>__('Produk masih memiliki reservasi atau sesi aktif. Selesaikan atau batalkan dahulu sebelum menghapus.')]);
                }
            });
        });

        static::updating(function (self $item) {
            if ($item->category !== 'Konsol' || ! $item->isDirty('stock') || $item->stock >= $item->getOriginal('stock')) {
                return;
            }
            $reserved = RentalReservation::where('catalog_item_id', $item->id)->where('unit_number', '>', $item->stock)->whereIn('status', ['confirmed', 'playing'])->exists();
            $playing = PlaySession::where('catalog_item_id', $item->id)->where('unit_number', '>', $item->stock)->whereIn('status', ['running', 'paused'])->exists();
            if ($reserved || $playing) {
                throw ValidationException::withMessages(['stock' => __('Unit bernomor terakhir masih memiliki reservasi atau sesi. Selesaikan dahulu sebelum mengurangi jumlah perangkat.')]);
            }
        });
    }

    protected function casts(): array
    {
        return ['price' => 'integer', 'stock' => 'integer', 'daily_price' => 'integer', 'games' => 'array', 'is_visible' => 'boolean'];
    }
}

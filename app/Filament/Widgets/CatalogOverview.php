<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CatalogItemResource;
use App\Models\CatalogItem;
use App\Models\User;
use App\Services\RentalAvailability;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->is_admin === true;
    }

    protected function getStats(): array
    {
        return [
            Stat::make(__('Unit konsol tersedia'), CatalogItem::where('category', 'Konsol')->where('is_visible', true)->get()->sum(fn ($item) => app(RentalAvailability::class)->available($item, now(), now()->addHour())))
                ->description(__('Kapasitas bebas untuk 1 jam ke depan'))->color('primary')->url(CatalogItemResource::getUrl()),
            Stat::make(__('Menu kedai'), CatalogItem::where('category', '!=', 'Konsol')->where('is_visible', true)->count())
                ->description(__('Jenis makanan, minuman, dan camilan'))->color('primary')->url(CatalogItemResource::getUrl()),
            Stat::make(__('Akun pemain'), User::where('is_admin', false)->count())
                ->description(__('Pemain yang terdaftar di website'))->color('primary'),
            Stat::make(__('Stok menipis'), CatalogItem::where('stock', '<=', 2)->count())
                ->description(__('Item dengan stok 0 sampai 2'))->color('warning'),
        ];
    }
}

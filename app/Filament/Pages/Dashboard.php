<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CatalogItemResource;
use App\Filament\Resources\PlaySessionResource;
use App\Filament\Resources\RentalReservationResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-home';

    protected static ?string $title = 'Ringkasan';

    public function getTitle(): string
    {
        return __('Ringkasan');
    }

    public static function getNavigationLabel(): string
    {
        return __('Ringkasan');
    }

    public function getHeading(): string
    {
        return __('Dashboard PS Seleraku');
    }

    public function getSubheading(): ?string
    {
        return __('Kelola katalog yang tampil di website, pantau reservasi, dan atur waktu main.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reservations')->label(__('Reservasi pengguna'))->url(RentalReservationResource::getUrl()),
            Action::make('sessions')->label(__('Atur waktu main'))->url(PlaySessionResource::getUrl()),
            Action::make('catalog')->label(__('Kelola katalog'))->url(CatalogItemResource::getUrl()),
            Action::make('content')->label(__('Isi website'))->url(WebsiteSettings::getUrl()),
            Action::make('website')->label(__('Lihat website'))->color('gray')->url(route('home-page')),
        ];
    }
}

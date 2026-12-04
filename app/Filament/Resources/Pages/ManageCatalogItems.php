<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\CatalogItemResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCatalogItems extends ManageRecords
{
    public function getSubheading(): ?string
    {
        return __('Tambah, edit, atau hapus produk. Perubahan langsung tampil di website. Hapus menyimpan riwayat dan bisa dipulihkan lewat filter Produk terhapus. Selesaikan reservasi atau sesi aktif sebelum menghapus konsol.');
    }

    protected static string $resource = CatalogItemResource::class;
}

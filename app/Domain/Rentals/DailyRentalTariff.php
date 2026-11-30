<?php

namespace App\Domain\Rentals;

use App\Models\CatalogItem;
use Illuminate\Validation\ValidationException;

final class DailyRentalTariff extends RentalTariff
{
    public function durationMinutes(int $duration): int
    {
        if ($duration < 1 || $duration > 7) {
            $this->invalidDuration();
        }

        return $duration * 1440;
    }

    public function unitRate(CatalogItem $item): int
    {
        if ($item->daily_price === null) {
            throw ValidationException::withMessages(['catalog_item_id' => __('Konsol atau tarif untuk mode sewa ini belum tersedia.')]);
        }

        return $item->daily_price;
    }

    protected function billingMinutes(): int
    {
        return 1440;
    }
}

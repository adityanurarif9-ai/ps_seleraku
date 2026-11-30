<?php

namespace App\Domain\Rentals;

use App\Models\CatalogItem;

final class HourlyRentalTariff extends RentalTariff
{
    public function durationMinutes(int $duration): int
    {
        if (! in_array($duration, [30, 60, 90, 120, 180, 240, 360, 480], true)) {
            $this->invalidDuration();
        }

        return $duration;
    }

    public function unitRate(CatalogItem $item): int
    {
        return $item->price;
    }

    protected function billingMinutes(): int
    {
        return 60;
    }
}

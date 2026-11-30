<?php

namespace App\Services;

use App\Domain\Rentals\DailyRentalTariff;
use App\Domain\Rentals\HourlyRentalTariff;
use App\Domain\Rentals\RentalTariff;
use Illuminate\Validation\ValidationException;

final class RentalPricing
{
    public function __construct(
        private readonly HourlyRentalTariff $hourly,
        private readonly DailyRentalTariff $daily,
    ) {}

    public function forMode(string $mode): RentalTariff
    {
        return match ($mode) {
            'lounge' => $this->hourly,
            'daily' => $this->daily,
            default => throw ValidationException::withMessages(['mode' => __('Pilih mode sewa yang tersedia.')]),
        };
    }
}

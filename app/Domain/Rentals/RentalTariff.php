<?php

namespace App\Domain\Rentals;

use App\Models\CatalogItem;
use Illuminate\Validation\ValidationException;

abstract class RentalTariff
{
    abstract public function durationMinutes(int $duration): int;

    abstract public function unitRate(CatalogItem $item): int;

    abstract protected function billingMinutes(): int;

    final public function totalPrice(int $unitRate, int $minutes): int
    {
        return (int) round($unitRate * $minutes / $this->billingMinutes());
    }

    protected function invalidDuration(): never
    {
        throw ValidationException::withMessages(['duration' => __('Pilih durasi yang tersedia. Harian maksimal 7 hari.')]);
    }
}

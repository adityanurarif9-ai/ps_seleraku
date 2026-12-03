<?php

namespace App\Services;

use App\Models\FoodOrder;
use App\Models\RentalReservation;
use App\Models\TestPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RentalFoodCheckout
{
    public function attach(RentalReservation $reservation, array $data): FoodOrder
    {
        abort_unless(config('payments.demo_enabled') && $reservation->user_id === auth()->id(), 403);
        $data = validator($data, ['request_key'=>'required|uuid'])->validate();

        return DB::transaction(function () use ($reservation, $data) {
            $r = RentalReservation::lockForUpdate()->findOrFail($reservation->id);
            $existing = TestPayment::where('rental_reservation_id', $r->id)->first();
            if ($existing) {
                if ($existing->foodOrder) {
                    return $existing->foodOrder;
                }
                throw ValidationException::withMessages(['include_cart_food'=>__('Reservasi ini sudah memiliki pembayaran. Buat reservasi baru untuk checkout gabungan.')]);
            }
            $order = app(FoodOrderManager::class)->create($data);
            if ($order->testPayment()->exists() || $order->status !== 'pending') {
                throw ValidationException::withMessages(['include_cart_food'=>__('Pesanan menu ini sudah diproses. Muat ulang formulir untuk pesanan baru.')]);
            }
            TestPayment::create(['rental_reservation_id'=>$r->id, 'food_order_id'=>$order->id, 'user_id'=>$r->user_id, 'amount'=>$r->total_price+$order->total_price, 'status'=>'pending']);

            return $order;
        }, 3);
    }
}

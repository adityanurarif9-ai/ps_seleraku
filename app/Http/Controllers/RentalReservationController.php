<?php

namespace App\Http\Controllers;

use App\Models\CatalogItem;
use App\Models\RentalReservation;
use App\Services\RentalAvailability;
use App\Services\RentalIdentityUpload;
use App\Services\RentalReservationManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RentalReservationController extends Controller
{
    public function index(Request $request)
    {
        $history = $request->query('tab') === 'history';
        $q = RentalReservation::where('user_id', $request->user()->id)->with(['catalogItem', 'playSession', 'testPayment.foodOrder']);
        if ($history) {
            $q->whereIn('status', ['completed', 'cancelled', 'rejected']);
        } else {
            $q->whereIn('status', ['pending', 'confirmed', 'playing']);
        }

        return view('rentals.index', ['rentals' => $q->latest()->paginate(12)->withQueryString(), 'history' => $history]);
    }

    public function create(Request $request)
    {
        $items = CatalogItem::where('category', 'Konsol')->where('is_visible', true)->orderBy('name')->get();
        $platform = $request->query('platform', '');
        $selected = $items->firstWhere('id', (int) $request->query('catalog_item_id')) ?? $items->first(fn ($i) => match ($platform) {
            'ps5' => str_contains($i->name, '5'),'ps4' => str_contains($i->name, '4'),'ps3' => str_contains($i->name, '3'),'nintendo' => str_contains(strtolower($i->name), 'nintendo'),default => false
        });

        $foodLines = app(\App\Services\ShoppingCart::class)->lines()->filter(fn ($line) => $line['item']->category !== 'Konsol');
        $foodTotal = $foodLines->sum(fn ($line) => $line['price'] * $line['quantity']);

        return view('rentals.create', compact('items', 'selected', 'foodLines', 'foodTotal'));
    }

    public function availability(Request $request, RentalReservationManager $manager, RentalAvailability $availability)
    {
        $q = $manager->quote($request->only(['catalog_item_id', 'mode', 'duration', 'starts_at', 'notes', 'contact_name', 'contact_phone', 'unit_number']));

        $foodTotal = $request->boolean('include_cart_food') && config('payments.demo_enabled')
            ? app(\App\Services\ShoppingCart::class)->lines()->filter(fn ($line) => $line['item']->category !== 'Konsol')->sum(fn ($line) => $line['price'] * $line['quantity']) : 0;

        return response()->json(['food_total'=>$foodTotal, 'checkout_total'=>$q['total_price']+$foodTotal, 'available' => $availability->available($q['item'], $q['starts_at'], $q['ends_at'], null, null, $q['unit_number']), 'total_price' => $q['total_price'], 'ends_at' => $q['ends_at']->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB', 'duration_minutes' => $q['duration_minutes']])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, RentalReservationManager $manager)
    {
        $manager->quote($request->only(['catalog_item_id', 'mode', 'duration', 'starts_at', 'notes', 'contact_name', 'contact_phone', 'unit_number']));
        $request->validate(['include_cart_food'=>'nullable|boolean', 'food_request_key'=>'required_if:include_cart_food,1|nullable|uuid']);
        $upload = app(RentalIdentityUpload::class);
        $identity = $upload->prepare($request);
        $r = DB::transaction(function () use ($request, $manager, $upload, $identity) {
            $reservation = $manager->create($request->only(['catalog_item_id', 'mode', 'duration', 'starts_at', 'notes', 'contact_name', 'contact_phone', 'unit_number']));
            $upload->attach($reservation, $identity);
            if ($request->boolean('include_cart_food')) {
                app(\App\Services\RentalFoodCheckout::class)->attach($reservation, ['request_key'=>$request->input('food_request_key')]);
            }

            return $reservation;
        });

        $cart = session('shopping_cart', []);
        if ($r->testPayment?->foodOrder) {
            foreach ($r->testPayment->foodOrder->items as $line) {
                unset($cart[$line->catalog_item_id]);
            }
        }
        unset($cart[$r->catalog_item_id.($r->unit_number ? ':'.$r->unit_number : '')]);
        session()->put('shopping_cart', $cart);
        if (config('payments.demo_enabled')) {
            return app(TestPaymentController::class)->reservation($r);
        }

        return redirect()->route('reservations.show', $r)->with('success', __('Reservasi tersimpan. Tunggu konfirmasi admin sebelum datang.'));
    }

    public function show(RentalReservation $reservation)
    {
        Gate::authorize('view', $reservation);
        $reservation->load(['catalogItem', 'playSession', 'extensions', 'testPayment.foodOrder.items']);

        return view('rentals.show', compact('reservation'));
    }

    public function status(RentalReservation $reservation)
    {
        Gate::authorize('view', $reservation);
        $reservation->load(['playSession', 'extensions']);

        return response()->json(['journey' => $reservation->journey(), 'starts_at' => $reservation->starts_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB', 'payment_ready' => $reservation->paymentReady(), 'timer_title' => in_array($reservation->status, ['pending', 'confirmed']) ? __('Durasi yang kamu pesan') : __('Sisa waktu sewa'), 'status' => $reservation->status, 'label' => $reservation->statusLabel(), 'remaining' => $reservation->timerSeconds(), 'running' => $reservation->timerRunning(), 'hint' => $reservation->timerHint(), 'timer_ends_at' => $reservation->playSession?->ends_at?->toIso8601String(), 'price' => $reservation->priceLabel(), 'duration_minutes' => $reservation->duration_minutes, 'ends_at' => $reservation->ends_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB', 'extension_pending' => $reservation->extensions->contains('status', 'pending'), 'extensions' => $reservation->extensions->map(fn ($e) => ['id' => $e->id, 'minutes' => $e->minutes, 'status' => $e->status])->values()])->header('Cache-Control', 'no-store, private');
    }

    public function cancel(RentalReservation $reservation, RentalReservationManager $manager)
    {
        $manager->cancel($reservation);

        return back()->with('success', __('Reservasi dibatalkan.'));
    }

    public function extend(Request $request, RentalReservation $reservation, RentalReservationManager $manager)
    {
        $data = $request->validate(['minutes' => 'required|integer|in:15,30,60,120']);
        $manager->requestExtension($reservation, (int) $data['minutes']);

        return back()->with('success', __('Permintaan tambahan waktu dikirim ke admin. Timer berubah setelah disetujui.'));
    }
}

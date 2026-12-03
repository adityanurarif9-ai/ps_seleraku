<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Models\FoodOrder;
use App\Models\PlaySession;
use App\Models\RentalReservation;
use App\Models\TestPayment;
use App\Models\User;
use App\Services\FoodOrderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CombinedCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(int $quantity = 2): array
    {
        config(['payments.demo_enabled'=>true]);
        $this->actingAs(User::factory()->create());
        $console=CatalogItem::create(['name'=>'PS4 bundle','category'=>'Konsol','price'=>10000,'stock'=>2]);
        $food=CatalogItem::create(['name'=>'Teh bundle','category'=>'Minuman','price'=>4000,'stock'=>10]);
        $this->withSession(['shopping_cart'=>[$console->id.':1'=>['quantity'=>1,'mode'=>'lounge','unit_number'=>1],$food->id=>['quantity'=>$quantity,'mode'=>'lounge']]]);

        return [$food, ['catalog_item_id'=>$console->id,'unit_number'=>1,'mode'=>'lounge','duration'=>90,'starts_at'=>now()->addHour()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),'include_cart_food'=>1,'food_request_key'=>(string) Str::uuid(),'amount'=>1]];
    }

    public function test_bundle_is_one_server_priced_payment_and_both_orders_become_ready(): void
    {
        [$food,$data]=$this->fixture();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors()->assertStatus(303);
        $this->assertDatabaseCount('test_payments',1);
        $p=TestPayment::firstOrFail();
        $this->assertSame(23000,$p->amount);
        $this->assertSame(15000,$p->rentalReservation->total_price);
        $this->assertSame(8000,$p->foodOrder->total_price);
        $this->assertSame(8,$food->fresh()->stock);
        $this->assertSame([],session('shopping_cart'));
        $this->get(route('payments.show',$p))->assertOk()->assertSee('Teh bundle')->assertSee('23.000');
        $this->post(route('payments.simulate',$p),['method'=>'dana','result'=>'success','amount'=>1])->assertRedirect(route('reservations.show',$p->rental_reservation_id));
        $this->assertTrue($p->rentalReservation->fresh()->paymentReady());
        $this->assertTrue($p->foodOrder->fresh()->paymentReady());
        $this->get(route('receipts.rental',$p->rental_reservation_id))->assertOk()->assertHeader('content-type','application/pdf');
        $this->get(route('receipts.food',$p->food_order_id))->assertOk()->assertHeader('content-type','application/pdf');
    }

    public function test_repeat_submission_does_not_duplicate_food_stock_or_payment(): void
    {
        [$food,$data]=$this->fixture();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors();
        $this->assertSame(8,$food->fresh()->stock);
        $this->assertDatabaseCount('food_orders',1);
        $this->assertDatabaseCount('rental_reservations',1);
        $this->assertDatabaseCount('test_payments',1);
    }

    public function test_insufficient_food_stock_rolls_back_the_entire_booking(): void
    {
        [$food,$data]=$this->fixture(11);
        $this->post('/reservasi',$data)->assertSessionHasErrors('order');
        $this->assertDatabaseCount('rental_reservations',0);
        $this->assertDatabaseCount('food_orders',0);
        $this->assertDatabaseCount('test_payments',0);
        $this->assertSame(10,$food->fresh()->stock);
    }

    public function test_cancelling_unpaid_bundle_restores_food_stock_and_blocks_payment(): void
    {
        [$food,$data]=$this->fixture();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors();
        $p=TestPayment::firstOrFail();
        $this->post(route('reservations.cancel',$p->rental_reservation_id))->assertSessionHasNoErrors();
        $this->assertSame('cancelled',$p->foodOrder->fresh()->status);
        $this->assertSame(10,$food->fresh()->stock);
        $this->post(route('payments.simulate',$p),['method'=>'qris','result'=>'success'])->assertStatus(422);
        $this->assertSame('pending',$p->fresh()->status);
    }

    public function test_rejected_food_cannot_be_paid_as_part_of_a_bundle(): void
    {
        [$food,$data]=$this->fixture();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors();
        $p=TestPayment::firstOrFail();
        $owner=auth()->user();
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        app(FoodOrderManager::class)->change($p->foodOrder,'rejected');
        $this->actingAs($owner);
        $this->post(route('payments.simulate',$p),['method'=>'dana','result'=>'success'])->assertStatus(422);
        $this->assertSame('pending',$p->fresh()->status);
    }

    public function test_another_customer_cannot_open_or_pay_bundle(): void
    {
        [$food,$data]=$this->fixture();
        $this->post('/reservasi',$data)->assertSessionHasNoErrors();
        $p=TestPayment::firstOrFail();
        $this->actingAs(User::factory()->create());
        $this->get(route('payments.show',$p))->assertForbidden();
        $this->post(route('payments.simulate',$p),['method'=>'dana','result'=>'success'])->assertForbidden();
    }

    public function test_demo_timer_is_authenticated_read_only_and_has_real_alarm_controls(): void
    {
        $this->get('/demo-timer')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get('/demo-timer')->assertOk()->assertSee('00:00:10')->assertSee('data-alarm-enable',false)->assertSee('data-demo-start',false)->assertHeader('Cache-Control','no-store, private');
        $this->assertDatabaseCount('rental_reservations',0);
        $this->assertDatabaseCount('play_sessions',0);
    }
}

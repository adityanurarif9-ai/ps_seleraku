<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\ManageCatalogItems;
use App\Models\CatalogItem;
use App\Models\PlaySession;
use App\Models\RentalReservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogRemovalAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $admin=User::factory()->create(['is_admin'=>true]);$this->actingAs($admin);
        $item=CatalogItem::create(['name'=>'PS archive','category'=>'Konsol','platform'=>'ps4','price'=>10000,'stock'=>2]);
        return [$admin,$item];
    }

    private function playFixture(User $admin,CatalogItem $item,string $status='finished'): PlaySession
    {
        return PlaySession::create(['catalog_item_id'=>$item->id,'created_by'=>$admin->id,'customer_name'=>'Pemain uji','unit_number'=>1,'status'=>$status,'total_seconds'=>60,'remaining_seconds'=>60,'hourly_rate'=>10000,'ends_at'=>now()->addMinute()]);
    }

    public function test_admin_can_remove_console_with_history_and_restore_it(): void
    {
        [$admin,$item]=$this->fixture();$session=$this->playFixture($admin,$item);
        $this->assertTrue(Gate::allows('delete',$item));
        Livewire::test(ManageCatalogItems::class)->callTableAction('delete',$item)->assertHasNoTableActionErrors();
        $this->assertSoftDeleted($item);
        $this->assertSame('PS archive',$session->fresh()->catalogItem->name);
        $this->get('/page-ke2')->assertDontSee('PS archive');
        Livewire::test(ManageCatalogItems::class)->filterTable('trashed','only')->callTableAction('restore',$item)->assertHasNoTableActionErrors();
        $this->assertFalse($item->fresh()->trashed());
        $this->get('/page-ke2')->assertSee('PS archive');
    }

    public function test_active_session_prevents_removal_and_preserves_all_data(): void
    {
        [$admin,$item]=$this->fixture();$this->playFixture($admin,$item,'running');
        Livewire::test(ManageCatalogItems::class)->callTableAction('delete',$item)->assertNotified('Produk belum dapat dihapus');
        $this->assertNull($item->fresh()->deleted_at);
    }

    public function test_pending_booking_prevents_removal(): void
    {
        [$admin,$item]=$this->fixture();
        RentalReservation::create(['user_id'=>$admin->id,'catalog_item_id'=>$item->id,'mode'=>'lounge','status'=>'pending','starts_at'=>now()->addHour(),'ends_at'=>now()->addHours(2),'duration_minutes'=>60,'unit_rate'=>10000,'total_price'=>10000]);
        Livewire::test(ManageCatalogItems::class)->callTableAction('delete',$item)->assertNotified('Produk belum dapat dihapus');
        $this->assertNull($item->fresh()->deleted_at);
    }

    public function test_customer_cannot_remove_or_restore_catalog(): void
    {
        [$admin,$item]=$this->fixture();$item->delete();$this->actingAs(User::factory()->create());
        $this->assertFalse(Gate::allows('delete',$item));$this->assertFalse(Gate::allows('restore',$item));$this->assertFalse(Gate::allows('forceDelete',$item));
    }

    public function test_admin_alerts_use_server_expiry_and_ignore_paused_or_finished_sessions(): void
    {
        [$admin,$item]=$this->fixture();$expired=$this->playFixture($admin,$item,'running');$expired->update(['ends_at'=>now()->subSecond()]);
        $this->playFixture($admin,$item,'paused');$this->playFixture($admin,$item,'finished');$this->playFixture($admin,$item,'running');
        $this->getJson('/admin/session-alerts')->assertOk()->assertJsonCount(1,'sessions')->assertJsonPath('sessions.0.console','PS archive')->assertHeader('Cache-Control','no-store, private');
        $this->actingAs(User::factory()->create())->getJson('/admin/session-alerts')->assertForbidden();
        auth()->logout();$this->getJson('/admin/session-alerts')->assertUnauthorized();
    }

    public function test_timer_pages_have_auto_alarm_without_enable_or_mute_controls(): void
    {
        $this->fixture();
        $this->get('/demo-timer')->assertOk()->assertDontSee('data-alarm-enable',false)->assertDontSee('data-alarm-volume',false)->assertSee('data-alarm-test',false);
        $this->get('/admin/play-sessions')->assertOk()->assertSee('data-admin-session-watch',false)->assertSee('Peringatan waktu bermain');
    }
}


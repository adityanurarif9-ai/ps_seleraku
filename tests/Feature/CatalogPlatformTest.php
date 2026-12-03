<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\ManageCatalogItems;
use App\Models\CatalogItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogPlatformTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $overrides = []): array
    {
        return array_replace(['name'=>'Xbox Demo','category'=>'Konsol','platform'=>'Xbox Series X','price'=>12000,'stock'=>2,'is_visible'=>true], $overrides);
    }

    public function test_custom_platform_is_persisted_reusable_and_public_crud_stays_in_sync(): void
    {
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        Livewire::test(ManageCatalogItems::class)->callTableAction('addConsole', data:$this->product())->assertHasNoTableActionErrors();
        $item=CatalogItem::where('name','Xbox Demo')->firstOrFail();
        $this->assertSame('Xbox Series X',$item->platform);
        $this->assertSame('Xbox Series X',CatalogItem::platformOptions()['Xbox Series X']);
        $this->assertStringNotContainsString('fnb-',$item->image());
        $this->get('/page-ke2')->assertOk()->assertSee('Xbox Demo · 01')->assertSee('Xbox Demo · 02');
        Livewire::test(ManageCatalogItems::class)->callTableAction('edit',$item,data:$this->product(['name'=>'Xbox Edit','platform'=>'Xbox Series S','price'=>14000]))->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('catalog_items',['id'=>$item->id,'platform'=>'Xbox Series S','price'=>14000]);
        $this->get('/page-ke2')->assertSee('Xbox Edit')->assertSee('Rp 14.000')->assertDontSee('Xbox Demo');
        Livewire::test(ManageCatalogItems::class)->callTableAction('delete',$item)->assertHasNoTableActionErrors();
        $this->assertDatabaseMissing('catalog_items',['id'=>$item->id]);
        $this->get('/page-ke2')->assertDontSee('Xbox Edit');
    }

    public function test_platform_placeholder_empty_and_oversized_names_cannot_be_saved(): void
    {
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        foreach (['other','',str_repeat('a',21)] as $platform) {
            Livewire::test(ManageCatalogItems::class)->callTableAction('addConsole',data:$this->product(['platform'=>$platform]))->assertHasTableActionErrors(['platform']);
        }
        $this->assertDatabaseMissing('catalog_items',['name'=>'Xbox Demo']);
    }

    public function test_named_platforms_keep_existing_keys_and_legacy_labels(): void
    {
        $this->assertSame('ps5',CatalogItem::normalizePlatform('PlayStation 5'));
        $this->assertSame('Xbox Series X',CatalogItem::normalizePlatform(' Xbox Series X '));
        $item=CatalogItem::create($this->product(['platform'=>'ps3']));
        $this->assertSame('ps3',$item->platformKey());
        $this->assertSame('PlayStation 3',CatalogItem::platformOptions()['ps3']);
        $this->assertArrayNotHasKey('other',CatalogItem::platformOptions());
    }
}

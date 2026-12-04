<?php

namespace App\Filament\Resources;

use App\Models\FoodOrder;
use App\Services\FoodOrderManager;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class FoodOrderResource extends Resource
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $model = FoodOrder::class;

    protected static ?string $pluralModelLabel = 'Pesanan kedai';

    public static function getPluralModelLabel(): string
    {
        return __('Pesanan kedai');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = FoodOrder::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $t): Table
    {
        $actions = [Action::make('receipt')->label(__('Struk PDF'))->url(fn (FoodOrder $record) => route('receipts.food', $record))->extraAttributes(['download' => ''])];
        foreach (['preparing' => ['Siapkan', ['pending']], 'ready' => ['Siap diambil', ['preparing']], 'completed' => ['Selesai', ['ready']], 'rejected' => ['Tolak', ['pending', 'preparing']]] as $status => [$label,$from]) {
            $actions[] = Action::make($status)->label(__($label))->color($status === 'rejected' ? 'danger' : 'primary')->requiresConfirmation()
                ->disabled(fn (FoodOrder $record) => $status !== 'rejected' && ! $record->paymentReady())->tooltip($status === 'rejected' ? null : __('Pembayaran demo harus selesai dahulu'))
                ->visible(fn (FoodOrder $record) => in_array($record->status, $from))->action(function (FoodOrder $record) use ($status) {
                    try {
                        app(FoodOrderManager::class)->change($record, $status);
                        Notification::make()->title(__('Status pesanan diperbarui'))->success()->send();
                    } catch (ValidationException $e) {
                        Notification::make()->title(__('Pesanan belum dapat diproses'))->body(collect($e->errors())->flatten()->first())->danger()->persistent()->send();
                    }
                });
        }

        return $t->query(FoodOrder::query()->with(['user', 'items']))->poll('10s')->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->label(__('Kode'))->formatStateUsing(fn (FoodOrder $record) => $record->reference()),
            TextColumn::make('user.name')->label(__('Pelanggan'))->searchable(),
            TextColumn::make('items.name')->label(__('Menu'))->state(fn (FoodOrder $record) => $record->items->map(fn ($i) => $i->quantity.' × '.$i->name)->all())->listWithLineBreaks()->wrap(),
            TextColumn::make('notes')->label(__('Catatan'))->wrap(),
            TextColumn::make('testPayment.status')->label(__('Pembayaran uji'))->formatStateUsing(fn ($state) => match ($state) {
                'simulated_paid' => __('Simulasi berhasil (bukan lunas)'),'failed' => __('Simulasi gagal'),default => __('Belum dibayar (uji)')
            })->placeholder(__('Belum dibayar (uji)'))->toggleable(),
            TextColumn::make('total_price')->label(__('Total'))->formatStateUsing(fn ($state) => 'Rp'.number_format($state, 0, ',', '.')),
            TextColumn::make('status')->label(__('Status'))->formatStateUsing(fn (FoodOrder $record) => $record->statusLabel())->badge(),
            TextColumn::make('created_at')->label(__('Waktu WIB'))->dateTime('d M H:i')->timezone('Asia/Jakarta'),
        ])->filters([SelectFilter::make('status')->options(fn () => array_map(fn ($label) => __($label), FoodOrder::LABELS))])->recordActions($actions)->emptyStateHeading(__('Belum ada pesanan kedai'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFoodOrders::route('/')];
    }
}

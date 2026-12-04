<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ManagePlaySessions;
use App\Models\CatalogItem;
use App\Models\PlaySession;
use App\Services\PlaySessionManager;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PlaySessionResource extends Resource
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $model = PlaySession::class;

    protected static ?string $pluralModelLabel = 'Sesi main';

    public static function getPluralModelLabel(): string
    {
        return __('Sesi main');
    }

    protected static ?string $modelLabel = 'sesi main';

    public static function getModelLabel(): string { return __('sesi main'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('customer_name')->label(__('Nama pemain / kelompok'))->required()->maxLength(100),
            Select::make('catalog_item_id')->label(__('Konsol'))->options(fn () => CatalogItem::where('category', 'Konsol')->where('stock', '>', 0)->pluck('name', 'id'))->required()->searchable()->live(),
            Select::make('unit_number')->label(__('Nomor unit'))->options(function (Get $get) {
                $stock = CatalogItem::find($get('catalog_item_id'))?->stock ?? 0;
                $options = [];
                for ($n = 1; $n <= $stock; $n++) {
                    $options[$n] = 'Unit '.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
                }

                return $options;
            })->placeholder(__('Pilih otomatis unit yang bebas')),
            TextInput::make('minutes')->label(__('Durasi (menit)'))->numeric()->integer()->minValue(1)->maxValue(1440)->default(60)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->poll('5s')->defaultSort('id', 'desc')->columns([
            TextColumn::make('customer_name')->label(__('Pemain'))->searchable(),
            TextColumn::make('catalogItem.name')->label(__('Konsol')),
            TextColumn::make('unit_number')->label(__('Unit'))->formatStateUsing(fn ($state) => str_pad((string) $state, 2, '0', STR_PAD_LEFT))->placeholder(__('Belum ditentukan')),
            TextColumn::make('status')->label(__('Status'))->formatStateUsing(fn (PlaySession $record) => match ($record->displayStatus()) {
                'running' => 'Berjalan','paused' => 'Dijeda','expired' => __('Waktu habis'),default => __('Selesai')
            })->badge()->color(fn (PlaySession $record) => match ($record->displayStatus()) {
                'running' => 'success','paused' => 'warning','expired' => 'danger',default => 'gray'
            }),
            TextColumn::make('remaining_seconds')->label(__('Sisa waktu'))->state(fn (PlaySession $record) => $record->countdown())->view('filament.tables.session-countdown'),
            TextColumn::make('total_seconds')->label(__('Durasi total'))->formatStateUsing(fn ($state) => __(':count menit', ['count' => $state / 60])),
            TextColumn::make('hourly_rate')->label(__('Estimasi biaya durasi'))->state(fn (PlaySession $record) => 'Rp'.number_format($record->estimatedPrice(), 0, ',', '.'))->tooltip(__('Berdasarkan durasi yang dipesan dan tarif saat sesi dimulai; bukan status pembayaran.')),
            TextColumn::make('created_at')->label(__('Mulai'))->dateTime('d M, H:i')->sortable(),
        ])->filters([SelectFilter::make('status')->label(__('Status tersimpan'))->options(['running' => __('Berjalan / waktu habis'), 'paused' => 'Dijeda', 'finished' => __('Selesai')])])
            ->headerActions([Action::make('timer_demo')->label(__('Uji timer 10 detik'))->url(fn () => route('timer.demo'))->color('gray'), CreateAction::make()->label(__('Mulai sesi'))->using(fn (array $data) => app(PlaySessionManager::class)->start($data))])
            ->recordActions([
                Action::make('pause')->label(__('Jeda'))->color('warning')->visible(fn (PlaySession $record) => $record->displayStatus() === 'running')->action(fn (PlaySession $record) => app(PlaySessionManager::class)->change($record, 'pause')),
                Action::make('resume')->label(__('Lanjutkan'))->color('success')->visible(fn (PlaySession $record) => $record->status === 'paused')->action(fn (PlaySession $record) => app(PlaySessionManager::class)->change($record, 'resume')),
                Action::make('extend')->label(__('Tambah waktu'))->visible(fn (PlaySession $record) => in_array($record->displayStatus(), ['running', 'paused']))->schema([TextInput::make('minutes')->label(__('Tambahan menit'))->integer()->required()->minValue(1)->maxValue(1440)->default(30)])->action(fn (PlaySession $record, array $data) => app(PlaySessionManager::class)->change($record, 'extend', (int) $data['minutes'])),
                Action::make('finish')->label(__('Akhiri'))->color('danger')->requiresConfirmation()->modalHeading(__('Akhiri sesi main?'))->modalDescription(__('Timer berhenti dan unit dapat digunakan untuk sesi lain. Riwayat tetap tersimpan.'))->visible(fn (PlaySession $record) => $record->status !== 'finished')->action(fn (PlaySession $record) => app(PlaySessionManager::class)->change($record, 'finish')),
            ])->emptyStateHeading(__('Belum ada sesi main'))->emptyStateDescription(__('Mulai sesi untuk mengatur waktu main konsol. Jeda dan lanjutkan tanpa kehilangan sisa waktu.'));
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlaySessions::route('/')];
    }
}

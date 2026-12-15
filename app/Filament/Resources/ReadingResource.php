<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReadingResource\Pages\ListReadings;
use App\Filament\Resources\ReadingResource\Pages\ViewReading;
use App\Models\Reading;
use App\Services\ReadingService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ReadingResource extends Resource
{
    protected static ?string $model = Reading::class;

    protected static ?string $modelLabel = 'Laporan meter';

    protected static ?string $pluralModelLabel = 'Laporan meter';

    public static function table(Table $table): Table
    {
        return $table
            ->description('Data demo. Pembacaan disetujui bukan penerbitan tagihan resmi.')
            ->columns([
                TextColumn::make('id')->label('Laporan')->prefix('#')->sortable(),
                TextColumn::make('connection.customer_number')->label('No. pelanggan')->searchable(),
                TextColumn::make('connection.user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('period.month')->label('Periode')->sortable(),
                TextColumn::make('customer_stand')->label('Angka pelanggan')->numeric(),
                TextColumn::make('consumption')->label('Pemakaian')->suffix(' m³')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => self::statusLabel($state))
                    ->color(fn ($state) => match ($state) {
                        'approved' => 'success', 'rejected' => 'danger', default => 'warning'
                    }),
                TextColumn::make('flags.analysis')->label('Analisis')->formatStateUsing(fn ($state) => match ($state) {
                    'high' => 'Periksa pemakaian', 'normal' => 'Dalam ambang demo', default => 'Histori belum cukup'
                }),
                TextColumn::make('source')->label('Sumber')->formatStateUsing(fn ($state) => match ($state) {
                    'manual' => 'Input manual', 'corrected' => 'Koreksi pelanggan', 'seed' => 'Histori demo', default => 'Usulan AI'
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options(['submitted' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']),
                SelectFilter::make('period')->relationship('period', 'month')->label('Periode'),
                Filter::make('high')->label('Pemakaian tinggi')->query(fn (Builder $query) => $query->where('flags->analysis', 'high')),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()->label('Tinjau'), ...self::decisionActions()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Bukti dan pembacaan')->schema([
                ImageEntry::make('photo.id')->label('Foto meter privat')->state(fn (Reading $record) => $record->meter_photo_id ? route('photos.show', $record->meter_photo_id) : null)->imageHeight(300)->placeholder('Histori seed demo — tidak ada foto'),
                TextEntry::make('photo.simulated')->label('Mode ekstraksi')->formatStateUsing(fn ($state) => $state ? 'SIMULASI AI — bukan hasil pembacaan foto' : 'Live/manual atau histori demo'),
                TextEntry::make('connection.customer_number')->label('Nomor pelanggan'),
                TextEntry::make('connection.user.name')->label('Pelanggan'),
                TextEntry::make('period.month')->label('Periode'),
                TextEntry::make('previous_stand')->label('Angka sebelumnya'),
                TextEntry::make('photo.ai_stand')->label('Usulan AI awal')->placeholder('Tidak terbaca / tidak tersedia'),
                TextEntry::make('customer_stand')->label('Dikonfirmasi pelanggan'),
                TextEntry::make('approved_stand')->label('Angka disetujui')->placeholder('Belum disetujui'),
                TextEntry::make('consumption')->label('Pemakaian')->suffix(' m³'),
                TextEntry::make('estimate')->label('Estimasi simulasi, bukan tagihan resmi')->money('IDR')->placeholder('Tarif tidak tersedia'),
                TextEntry::make('flags.reasons')->label('Alasan pemeriksaan')->listWithLineBreaks()->placeholder('Tidak ada penanda konsumsi tinggi; bukan jaminan kondisi meter normal'),
                TextEntry::make('source')->label('Sumber angka'),
                TextEntry::make('status')->formatStateUsing(fn ($state) => self::statusLabel($state)),
                TextEntry::make('reason')->label('Alasan keputusan')->placeholder('Belum ada'),
                TextEntry::make('original_estimate')->label('Estimasi awal pelanggan')->money('IDR'),
                TextEntry::make('connection.id')->label('Histori pemakaian terverifikasi (m³)')->state(fn (Reading $record) => $record->connection->readings()->where('status', 'approved')->where('id', '!=', $record->id)->with('period')->latest('id')->limit(6)->get()->map(fn ($r) => $r->period->month.': '.$r->consumption.' m³')->join(' · ')),
            ])->columns(2),
        ]);
    }

    public static function decisionActions(): array
    {
        return collect(['approved' => 'Setujui / koreksi', 'rejected' => 'Tolak laporan'])->map(function ($label, $status) {
            return Action::make($status)->label($label)->color($status === 'approved' ? 'success' : 'danger')
                ->visible(fn (Reading $record) => $record->status === 'submitted')
                ->schema([
                    Hidden::make('version')->required(),
                    TextInput::make('stand')->label('Angka meter yang disetujui')->integer()->minValue(0)->maxValue(999999999)->required()->visible($status === 'approved'),
                    Textarea::make('reason')->label('Alasan (wajib untuk koreksi/penolakan)')->maxLength(2000)->required($status === 'rejected'),
                ])
                ->fillForm(fn (Reading $record) => ['version' => $record->version, 'stand' => $record->customer_stand])
                ->action(function (Reading $record, array $data) use ($status) {
                    try {
                        app(ReadingService::class)->decide(auth()->user(), $record, [
                            'status' => $status, 'version' => (int) $data['version'],
                            'stand' => isset($data['stand']) ? (int) $data['stand'] : null, 'reason' => $data['reason'] ?? null,
                        ]);
                        $record->refresh();
                        Notification::make()->title('Keputusan tersimpan')->success()->send();
                    } catch (HttpException $e) {
                        if ($e->getStatusCode() !== 409) {
                            throw $e;
                        }
                        Notification::make()->title('Laporan berubah')->body($e->getMessage())->danger()->send();
                    }
                });
        })->values()->all();
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui', 'rejected' => 'Ditolak', default => 'Menunggu verifikasi'
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListReadings::route('/'), 'view' => ViewReading::route('/{record}')];
    }
}

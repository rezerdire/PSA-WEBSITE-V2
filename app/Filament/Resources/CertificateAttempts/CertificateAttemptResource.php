<?php

namespace App\Filament\Resources\CertificateAttempts;

use App\Filament\Resources\CertificateAttempts\Pages\ListCertificateAttempts;
use App\Models\CertificateAttempt;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CertificateAttemptResource extends Resource
{
    protected static ?string $model = CertificateAttempt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Certificate Download History';

    protected static ?string $pluralModelLabel = 'Certificate Download History';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select('certificate_attempts.*')->selectSub(
            CertificateAttempt::query()->from('certificate_attempts as totals')
                ->selectRaw('count(*)')
                ->whereColumn('totals.psa_id_normalized', 'certificate_attempts.psa_id_normalized')
                ->where('totals.action', 'download')->where('totals.status', 'prepared'),
            'prepared_downloads_count',
        );
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('created_at')->label('Requested at')->dateTime()->sortable(),
            TextColumn::make('psa_id')->label('PSA ID')->searchable()->sortable(),
            TextColumn::make('attendee_name')->label('Attendee')->searchable()->wrap(),
            TextColumn::make('action')->label('Action')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            TextColumn::make('status')->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'requested' => 'Requested', 'prepared' => 'PDF prepared', 'denied' => 'Not eligible', 'error' => 'Error',
                })
                ->color(fn (string $state): string => match ($state) {
                    'prepared' => 'success', 'denied' => 'warning', 'error' => 'danger', default => 'gray',
                }),
            TextColumn::make('failure_stage')->label('Error stage')->placeholder('—'),
            TextColumn::make('prepared_downloads_count')->label('PDFs prepared')->numeric(),
        ])->filters([
            SelectFilter::make('action')->options(['download' => 'Download', 'preview' => 'Preview']),
            SelectFilter::make('status')->options(['requested' => 'Requested', 'prepared' => 'PDF prepared', 'denied' => 'Not eligible', 'error' => 'Error']),
            Filter::make('date')->schema([
                DatePicker::make('from')->label('From'),
                DatePicker::make('until')->label('Until'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
        ])->recordActions([])->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCertificateAttempts::route('/')];
    }
}

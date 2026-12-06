<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AdmissionInquiries\AdmissionInquiryResource;
use App\Models\AdmissionInquiry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * The newest admission inquiries, right on the dashboard.
 *
 * The counters above tell staff how many are waiting; this shows who they are
 * so the first click after signing in can be the useful one.
 */
class LatestInquiries extends TableWidget
{
    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AdmissionInquiry::query()
                    ->where('status', 'new')
                    ->latest('created_at')
                    ->limit(5)
            )
            ->heading('Admission inquiries to review')
            ->description('The newest inquiries still marked as new.')
            ->emptyStateHeading('Nothing waiting')
            ->emptyStateDescription('New admission inquiries will appear here.')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->weight('bold'),
                TextColumn::make('program_label')
                    ->label('Programme')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (AdmissionInquiry $record) => AdmissionInquiryResource::getUrl('edit', ['record' => $record])),
            ]);
    }

    public static function canView(): bool
    {
        return AdmissionInquiryResource::canViewAny();
    }

    protected function getTableQuery(): ?Builder
    {
        return null;
    }
}

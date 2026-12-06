<?php

namespace App\Filament\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Between these two dates", defined once.
 *
 * Every dated list needs it and none of them had it: finding last April's
 * notices meant paging through the whole archive. Either end can be left
 * blank, so it also answers "anything since March" and "anything before 2024".
 */
class DateRangeFilter
{
    public static function make(string $column, string $label): Filter
    {
        return Filter::make($column.'_range')
            ->schema([
                DatePicker::make('from')->label($label.' from')->native(false),
                DatePicker::make('until')->label($label.' until')->native(false),
            ])
            ->columns(2)
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '<=', $date)))
            // Without this the filter shows as a bare name once set, giving no
            // hint of which dates are actually being applied.
            ->indicateUsing(function (array $data) use ($label): ?string {
                $from = $data['from'] ?? null;
                $until = $data['until'] ?? null;

                return match (true) {
                    $from && $until => $label.': '.$from.' to '.$until,
                    (bool) $from => $label.' from '.$from,
                    (bool) $until => $label.' until '.$until,
                    default => null,
                };
            });
    }
}

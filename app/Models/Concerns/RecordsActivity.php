<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Records who changed this record, when, and which fields moved.
 *
 * Applying it is one line per model — the fields to watch are worked out from
 * the table rather than listed by hand, so a column added later is covered
 * without anybody remembering to come back here.
 *
 * Two things are deliberately kept out. Long body text (the notice wording, a
 * page's content, a biography) is excluded: storing an old and a new copy of
 * every rich-text edit would grow this table faster than the site itself, and
 * "who edited this notice, and when" is the question people actually ask.
 * Passwords and tokens are excluded because they should not exist in a second
 * place. Whatever does get stored is truncated, so one careless paste into an
 * unusual column cannot bloat the log either.
 */
trait RecordsActivity
{
    use LogsActivity;

    /** Longest value kept for a single field, old or new. */
    protected const ACTIVITY_VALUE_LIMIT = 250;

    /** Never logged, whatever the model. */
    protected const ACTIVITY_NEVER_LOG = [
        'id', 'created_at', 'updated_at', 'deleted_at', 'legacy_id',
        'views', 'sort_order', 'remember_token', 'password',
    ];

    /**
     * Columns whose name suggests a long body of text or a secret. Matching on
     * the name is a blunt instrument, but it fails safe: the worst case is that
     * a field is left out of the log, never that a secret is written into it.
     */
    protected const ACTIVITY_NEVER_LOG_CONTAINING = [
        'password', 'token', 'secret',
        'description', 'body', 'content', 'overview', 'message',
        'html', 'excerpt', 'biography', 'bio', 'notes',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->loggableAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @return array<int, string> */
    protected function loggableAttributes(): array
    {
        return collect(Schema::getColumnListing($this->getTable()))
            ->reject(fn (string $column) => in_array($column, self::ACTIVITY_NEVER_LOG, true))
            ->reject(fn (string $column) => Str::contains($column, self::ACTIVITY_NEVER_LOG_CONTAINING))
            ->values()
            ->all();
    }

    /**
     * Tidy the entry before it is stored: drop fields that did not really
     * change, and keep what is left short.
     *
     * The first part matters more than it sounds. A nullable boolean column
     * with no default reads back as null and casts to false, so Eloquent counts
     * it as dirty on every save — which would list "Is important" as a change
     * on notices nobody touched. A log full of things that did not happen is
     * one nobody trusts.
     */
    public function tapActivity(Activity $activity, string $eventName): void
    {
        $properties = $activity->properties->toArray();

        if ($eventName === 'updated' && isset($properties['attributes'], $properties['old'])) {
            foreach (array_keys($properties['attributes']) as $field) {
                $old = $properties['old'][$field] ?? null;
                $new = $properties['attributes'][$field] ?? null;

                if (self::isSameValue($old, $new)) {
                    unset($properties['attributes'][$field], $properties['old'][$field]);
                }
            }
        }

        foreach ($properties as $side => $values) {
            if (! is_array($values)) {
                continue;
            }

            $properties[$side] = array_map(
                fn ($value) => is_string($value) ? Str::limit($value, self::ACTIVITY_VALUE_LIMIT) : $value,
                $values,
            );
        }

        $activity->properties = collect($properties);
    }

    /** "Was null, is now false" is not a change anybody made. */
    protected static function isSameValue(mixed $old, mixed $new): bool
    {
        $isEmpty = fn (mixed $value) => $value === null || $value === '' || $value === false;

        if ($isEmpty($old) && $isEmpty($new)) {
            return true;
        }

        if (is_scalar($old) && is_scalar($new)) {
            return (string) $old === (string) $new;
        }

        return $old === $new;
    }
}

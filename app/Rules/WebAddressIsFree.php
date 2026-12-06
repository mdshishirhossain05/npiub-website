<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * A web address has to be free of every other record's — including the ones
 * in the bin.
 *
 * The people form used to check live rows alone, on the reasoning that a
 * deletion should hand the address back. The reasoning was fine; the database
 * did not agree. people.slug carries a plain unique index, which counts
 * soft-deleted rows, so the form approved an address the insert then refused —
 * and a refused insert is a 500, not a message. Three editors hit it on three
 * different people, on three different days, before anybody connected the
 * error to a deletion.
 *
 * Freeing the address on delete instead would only move the crash: let
 * somebody else take it, then restore the original record, and the same
 * constraint breaks with even less on screen to explain it.
 *
 * So the index is the rule, and this states it in words an editor can act on.
 * What was wrong before was never the strictness — it was "The slug has
 * already been taken", said about something nowhere in the list, with nothing
 * offered to do about it.
 */
class WebAddressIsFree implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     * @param  string|Closure  $list  Where an editor will find the record that is in the way. Given the clashing record, returns the name of its list.
     */
    public function __construct(
        private readonly string $model,
        private readonly string|Closure $list,
        private readonly ?Model $ignoring = null,
        private readonly string $column = 'slug',
    ) {}

    /**
     * Ready to hand to a Filament field: the record being edited is only known
     * when the form is built, so the rule is built then too.
     *
     * @param  class-string<Model>  $model
     * @param  string|Closure  $list  The list name, or a closure given the clashing record.
     * @return array<int, Closure>
     */
    public static function rulesFor(string $model, string|Closure $list, string $column = 'slug'): array
    {
        return [
            fn (?Model $record): self => new self($model, $list, $record, $column),
        ];
    }

    /**
     * The same answer, under the box, while they are still typing.
     *
     * Validation only speaks when Create is pressed, which on a person is
     * after eleven sections of work — so the first thing an editor learns
     * about a clash is that ten minutes of typing will not save. The address
     * is filled in from the name, and the name is the first thing anybody
     * types, so this is knowable immediately and says so immediately.
     *
     * @param  class-string<Model>  $model
     * @param  string|Closure  $list  The list name, or a closure given the clashing record.
     * @param  ?string  $otherwise  What the box says when the address is free.
     * @return Closure(mixed, ?Model): ?string
     */
    public static function noticeFor(string $model, string|Closure $list, ?string $otherwise = null, string $column = 'slug'): Closure
    {
        return function (mixed $state, ?Model $record) use ($model, $list, $otherwise, $column): ?string {
            if (blank($state)) {
                return $otherwise;
            }

            $rule = new self($model, $list, $record, $column);
            $clash = $rule->clashFor($state);

            return $clash ? $rule->explain($clash, (string) $state) : $otherwise;
        };
    }

    /**
     * The word beside the label, in red, for somebody who reads labels rather
     * than the grey line underneath them.
     *
     * @param  class-string<Model>  $model
     * @return Closure(mixed, ?Model): ?string
     */
    public static function hintFor(string $model, string $column = 'slug'): Closure
    {
        return function (mixed $state, ?Model $record) use ($model, $column): ?string {
            if (blank($state)) {
                return null;
            }

            return (new self($model, '', $record, $column))->clashFor($state)
                ? 'Already in use'
                : null;
        };
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $clash = $this->clashFor($value);

        if (! $clash) {
            return;
        }

        $fail($this->explain($clash, (string) $value));
    }

    /** Whatever already holds this address, deleted or not. */
    public function clashFor(mixed $value): ?Model
    {
        $query = $this->model::query()->where($this->column, $value);

        // Only ask for the deleted ones where there are any to ask for.
        //
        // withoutGlobalScope() rather than withTrashed(): they run the same
        // query, but withTrashed() is declared on the SoftDeletes trait, so a
        // builder typed only as Builder<Model> does not have it and static
        // analysis says so. This is on the builder itself.
        if (in_array(SoftDeletes::class, class_uses_recursive($this->model), true)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        if ($this->ignoring?->exists) {
            $query->whereKeyNot($this->ignoring->getKey());
        }

        return $query->first();
    }

    /**
     * Name it, say where it is, and say what to do. The deleted case is the
     * one worth spelling out, because an editor reading the message cannot see
     * the thing standing in their way.
     */
    public function explain(Model $clash, string $value): string
    {
        $name = $clash->getAttribute('title') ?: ($clash->getAttribute('name') ?: $value);
        $list = $this->list instanceof Closure ? (string) ($this->list)($clash) : $this->list;

        if (method_exists($clash, 'trashed') && $clash->trashed()) {
            // No pronoun for the thing in the way. The same sentence has to
            // serve a person and a page, and "bring it back" about a lecturer
            // reads as though the university had misplaced a filing cabinet.
            return "“{$name}” still holds this web address, even though that record was deleted. "
                ."To bring the record back, open {$list}, set the filter to “Deleted”, and press Restore on that row. "
                ."Otherwise, use a different address here, such as “{$value}-2”.";
        }

        return "“{$name}” already uses this web address, in {$list}. "
            ."Use a different one here, such as “{$value}-2”.";
    }
}

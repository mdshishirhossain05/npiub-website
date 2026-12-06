<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicTerm extends Model
{
    use HasFactory;
    use RecordsActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_current' => 'boolean',
        'sort' => 'integer',
        'events' => 'array',
    ];

    /** Terms in display order: current first, then by sort, then newest. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_current')->orderBy('sort')->orderByDesc('id');
    }
}

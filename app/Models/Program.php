<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory;
    use HasSeo;
    use RecordsActivity;
    use SoftDeletes;

    public const LEVEL_UNDERGRADUATE = 'undergraduate';

    public const LEVEL_GRADUATE = 'graduate';

    public const LEVEL_DIPLOMA = 'diploma';

    protected $guarded = ['id'];

    protected $casts = [
        'entry_routes' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'priority' => 'integer',
        'credit_hours' => 'integer',
        'duration_years' => 'decimal:1',
        'seats' => 'integer',
        'application_deadline' => 'date',
        'is_admission_open' => 'boolean',
    ];

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The level as a reader sees it.
     *
     * ucfirst() of the column was written out in four templates. The column
     * also holds 'postgraduate' on some rows, which is why this is the
     * column capitalised rather than a map off the three constants.
     */
    public function levelLabel(): string
    {
        return ucfirst((string) $this->level);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gives each department its own visual identity (accent colour, tagline, icon,
 * facilities and custom stats) for a richer, themed department page, and lets
 * notices and research be tagged to a department. All additive and nullable —
 * existing rows are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (! Schema::hasColumn('departments', 'accent_color')) {
                $table->string('accent_color', 9)->nullable()->after('overview')
                    ->comment('Hex accent colour that themes this department page, e.g. #3730a3.');
            }
            if (! Schema::hasColumn('departments', 'tagline')) {
                $table->string('tagline')->nullable()->after('accent_color')
                    ->comment('Short line shown under the department name in the hero.');
            }
            if (! Schema::hasColumn('departments', 'icon')) {
                $table->string('icon')->nullable()->after('tagline')
                    ->comment('Heroicon name representing the department, e.g. OutlinedCpuChip.');
            }
            if (! Schema::hasColumn('departments', 'facilities')) {
                $table->json('facilities')->nullable()->after('scholarship_info')
                    ->comment('Labs & facilities: array of {title, description}.');
            }
            if (! Schema::hasColumn('departments', 'extra_stats')) {
                $table->json('extra_stats')->nullable()->after('facilities')
                    ->comment('Custom counters: array of {value, label}.');
            }
        });

        foreach (['notices', 'research'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (! Schema::hasColumn($t, 'department_id')) {
                    $table->foreignId('department_id')->nullable()->after('id')
                        ->comment('Optional department this item belongs to.')
                        ->constrained('departments')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            foreach (['accent_color', 'tagline', 'icon', 'facilities', 'extra_stats'] as $c) {
                if (Schema::hasColumn('departments', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
        foreach (['notices', 'research'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (Schema::hasColumn($t, 'department_id')) {
                    $table->dropConstrainedForeignId('department_id');
                }
            });
        }
    }
};

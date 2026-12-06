<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where to crop a full-bleed photograph.
 *
 * A picture that runs edge to edge is cropped to fit at every window width, and
 * the part it drops is decided by one line of CSS. Left to itself it keeps the
 * middle — which cuts the sky off a building and the feet off a group. Whoever
 * uploaded the photograph knows which end of it matters, so this asks them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sliders', function (Blueprint $table) {
            $table->string('focal', 10)->default('center')->after('cta_url');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->string('hero_focal', 10)->default('center')->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('sliders', fn (Blueprint $table) => $table->dropColumn('focal'));
        Schema::table('departments', fn (Blueprint $table) => $table->dropColumn('hero_focal'));
    }
};

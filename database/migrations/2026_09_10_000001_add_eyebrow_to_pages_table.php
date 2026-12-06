<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The small line above a page's title — "Our Graduates" over "Alumni".
     *
     * It was written into each template, so it appeared on the site with no
     * field behind it anywhere in the admin panel. The title and the intro
     * already had columns here; this was the one piece with nowhere to live.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('eyebrow')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('eyebrow');
        });
    }
};

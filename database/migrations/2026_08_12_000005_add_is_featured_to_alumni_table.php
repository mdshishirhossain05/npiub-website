<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an editor feature selected alumni in the "Notable Alumni" section on
 * the home page. Purely additive — existing rows default to not featured.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('current_position')
                ->comment('Show in the Notable Alumni section on the home page.');
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['is_featured']);
            $table->dropColumn('is_featured');
        });
    }
};

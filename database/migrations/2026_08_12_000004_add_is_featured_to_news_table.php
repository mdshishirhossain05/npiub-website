<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an editor pin one news article as "featured" so it fills the large
 * tile in the homepage News section. Purely additive — existing rows default
 * to not featured, and the homepage falls back to the newest article.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('category')
                ->comment('Pin as the large featured article on the home page.');
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['is_featured']);
            $table->dropColumn('is_featured');
        });
    }
};

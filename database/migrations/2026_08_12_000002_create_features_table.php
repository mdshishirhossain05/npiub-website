<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Homepage "pillars" / highlights — the three (or more) feature cards shown in
 * the Welcome section. Each row is fully managed from the admin panel: an icon,
 * a short title and a one-line description.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('Short heading, e.g. Rigorous Academics.');
            $table->string('description')->comment('One-line supporting sentence.');
            $table->string('icon')->nullable()->comment('Optional heroicon name, e.g. academic-cap.');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};

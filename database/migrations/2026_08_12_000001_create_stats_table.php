<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Homepage statistics — the figures shown in the stats bar. Each row is fully
 * managed from the admin panel: a manual value, or a live count pulled from a
 * data source (departments, faculty, programmes, alumni).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stats', function (Blueprint $table) {
            $table->id();
            $table->string('label')->comment('Caption under the number, e.g. Students.');
            $table->string('value')->nullable()->comment('Manual value; ignored when a live source is set.');
            $table->string('suffix')->nullable()->comment('Appended after the number, e.g. +.');
            $table->string('icon')->nullable()->comment('Optional heroicon name, e.g. academic-cap.');
            $table->string('source')->nullable()->comment('Live count: departments, faculty, programmes, alumni. Null = manual.');
            $table->boolean('animate')->default(true)->comment('Count-up animation when scrolled into view.');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stats');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dividers (and some dynamic placeholders) carry no label.
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('label')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('label')->nullable(false)->change();
        });
    }
};

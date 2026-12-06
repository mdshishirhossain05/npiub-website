<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', fn (Blueprint $table) => $table->json('entry_routes')->nullable());
        Schema::table('departments', fn (Blueprint $table) => $table->string('fee_intake', 100)->nullable());
        Schema::table('notices', fn (Blueprint $table) => $table->date('pin_until')->nullable());
    }

    public function down(): void
    {
        Schema::table('notices', fn (Blueprint $table) => $table->dropColumn('pin_until'));
        Schema::table('departments', fn (Blueprint $table) => $table->dropColumn('fee_intake'));
        Schema::table('programs', fn (Blueprint $table) => $table->dropColumn('entry_routes'));
    }
};

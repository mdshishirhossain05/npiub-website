<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an internal staff notes field to contact messages and admission
 * inquiries, so follow-up can be tracked. Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['contact_messages', 'admission_inquiries'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->text('notes')->nullable()->after('status')
                    ->comment('Internal staff notes — never shown to the visitor.');
            });
        }
    }

    public function down(): void
    {
        foreach (['contact_messages', 'admission_inquiries'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('notes');
            });
        }
    }
};

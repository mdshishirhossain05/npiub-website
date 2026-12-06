<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            if (! Schema::hasColumn('people', 'responsibilities')) {
                $table->text('responsibilities')->nullable()->after('biography')
                    ->comment('Officer/staff role & responsibilities (shown above the personal biography).');
            }
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            if (Schema::hasColumn('people', 'responsibilities')) {
                $table->dropColumn('responsibilities');
            }
        });
    }
};

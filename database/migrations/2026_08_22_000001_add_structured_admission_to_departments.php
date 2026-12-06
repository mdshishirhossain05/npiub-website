<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (! Schema::hasColumn('departments', 'fee_items')) {
                $table->json('fee_items')->nullable()->after('fee_structure')
                    ->comment('Admission cost rows [{description, amount}] — renders the fee table.');
            }
            if (! Schema::hasColumn('departments', 'scholarship_groups')) {
                $table->json('scholarship_groups')->nullable()->after('scholarship_info')
                    ->comment('Scholarship tables [{title, rows:[{label, value}]}].');
            }
            if (! Schema::hasColumn('departments', 'admission_contacts')) {
                $table->json('admission_contacts')->nullable()->after('scholarship_groups')
                    ->comment('Admission enquiry contacts [{name, role, phone}].');
            }
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            foreach (['fee_items', 'scholarship_groups', 'admission_contacts'] as $col) {
                if (Schema::hasColumn('departments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

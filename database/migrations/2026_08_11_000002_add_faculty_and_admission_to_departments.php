<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('faculty_id')->nullable()->after('id')->constrained('faculties')->nullOnDelete();
            $table->foreignId('head_person_id')->nullable()->after('faculty_id')->constrained('people')->nullOnDelete();
            $table->longText('head_message')->nullable()->after('overview');
            $table->longText('admission_info')->nullable()->after('head_message');
            $table->longText('eligibility')->nullable()->after('admission_info');
            $table->longText('fee_structure')->nullable()->after('eligibility');
            $table->longText('scholarship_info')->nullable()->after('fee_structure');
            $table->string('contact_phone')->nullable()->after('scholarship_info');
            $table->string('contact_email')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('faculty_id');
            $table->dropConstrainedForeignId('head_person_id');
            $table->dropColumn(['head_message', 'admission_info', 'eligibility', 'fee_structure', 'scholarship_info', 'contact_phone', 'contact_email']);
        });
    }
};

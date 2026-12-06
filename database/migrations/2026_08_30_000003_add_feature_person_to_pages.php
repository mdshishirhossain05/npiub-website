<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            // A person to feature on the page — e.g. the portrait beside a
            // Vice-Chancellor's or Chairman's message. Nullable; only used by
            // the "leadership-message" layout.
            if (! Schema::hasColumn('pages', 'feature_person_id')) {
                $table->foreignId('feature_person_id')->nullable()->after('head_person_id')
                    ->constrained('people')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('feature_person_id');
        });
    }
};

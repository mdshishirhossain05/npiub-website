<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets two records say they are the same person.
 *
 * A record carries one type, and the type decides which list somebody appears
 * in. So a lecturer who also directs the IQAC needs two records or he vanishes
 * from one of the two lists — which is right, and which is also why the same
 * man had two profile pages with different things on them. Opened from Faculty
 * Members he had his degrees and his publications; opened from the IQAC he had
 * an office and little else. Same person, two accounts of him, and no way for
 * a visitor to know which was the real one.
 *
 * The records stay. This is the thread between them: the second points at the
 * first, every profile link resolves to the first, and the first lists every
 * post the person holds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->foreignId('same_person_id')
                ->nullable()
                ->after('type')
                ->constrained('people')
                // Losing the record somebody points at must not take the
                // pointer's row with it — they are a person in their own
                // right, in a list of their own.
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('same_person_id');
        });
    }
};

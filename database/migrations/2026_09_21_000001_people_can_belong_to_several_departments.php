<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A person can be listed under more than one department.
 *
 * Until now they could hold exactly one, so a professor teaching in three was
 * entered three times — and the directory duly showed the same man three times
 * over, one card per record. The duplicate records were not a mistake by
 * whoever made them; they were the only way to say a true thing in a model
 * that could not hold it.
 *
 * `people.department_id` stays, and stays meaningful: it is the department
 * shown on their card and under their name. The pivot is every department they
 * are listed in, which includes that one.
 *
 * Nothing is deleted here. The duplicates are somebody's records with somebody's
 * photographs attached, and merging them is the university's decision, not a
 * migration's. `php artisan npiub:audit` now lists them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'person_id']);
        });

        // Everybody keeps exactly what they have today.
        $rows = DB::table('people')
            ->whereNotNull('department_id')
            ->get(['id', 'department_id']);

        foreach ($rows->chunk(200) as $chunk) {
            DB::table('department_person')->insertOrIgnore(
                $chunk->map(fn ($p) => [
                    'department_id' => $p->department_id,
                    'person_id' => $p->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('department_person');
    }
};

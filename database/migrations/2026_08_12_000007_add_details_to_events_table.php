<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the practical details an event listing needs: organiser, registration
 * link, online/offline flag and capacity. All additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('organizer')->nullable()->after('venue')
                ->comment('Department or office hosting the event.');
            $table->boolean('is_online')->default(false)->after('organizer')
                ->comment('Whether the event is held online.');
            $table->string('registration_url')->nullable()->after('is_online')
                ->comment('Optional link to register / join.');
            $table->unsignedInteger('capacity')->nullable()->after('registration_url')
                ->comment('Optional seat / attendee limit.');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['organizer', 'is_online', 'registration_url', 'capacity']);
        });
    }
};

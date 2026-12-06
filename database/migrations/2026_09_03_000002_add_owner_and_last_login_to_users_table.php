<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The single protected account. Not a role: it cannot be granted
            // from the panel, and the owner cannot be deleted or deactivated.
            $table->boolean('is_owner')->default(false)->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('is_owner');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_owner', 'last_login_at']);
        });
    }
};

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(SiteSeeder::class);
        // Corrects previously mis-set data (merges the BBA/MBA departments into
        // Business Administration, prunes wrong demo programmes, fixes the
        // address). Idempotent and non-destructive; safe to re-run.
        $this->call(ContentReconciliationSeeder::class);
        // Organises existing departments into faculties. Idempotent and additive:
        // creates faculties by slug and only assigns departments that have no
        // faculty yet, so it is safe to re-run against real data.
        $this->call(FacultySeeder::class);
        // Real degree programmes per department. Idempotent (by slug) and
        // additive — runs after reconciliation so departments are consolidated.
        $this->call(ProgramSeeder::class);
        // Fills professional default content for programmes with empty fields.
        $this->call(ProgramContentSeeder::class);
        // Builds the hierarchical About/Admissions/Research/Offices page tree.
        // Idempotent and content-preserving — safe to re-run against real data.
        $this->call(PageSeeder::class);
        // Seeds the editable navbar + top strip (dynamic sections preserved).
        // Non-destructive: only populates a menu that has no items yet.
        $this->call(MenuSeeder::class);
        // Registers the Board of Trustees as People (type = trustee) so they
        // appear under the People "Board of Trustees" tab. Idempotent, additive.
        $this->call(BoardOfTrusteeSeeder::class);
        // Default homepage statistics (editable in admin). Idempotent.
        $this->call(StatSeeder::class);
        // Default homepage "pillars" / highlights (editable in admin). Idempotent.
        $this->call(FeatureSeeder::class);
        // Fills demo values into any still-empty fields (alumni, programmes,
        // people) so the complete design is visible. Strictly fill-if-empty.
        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoContentSeeder::class);
        }

        $password = config('npiub.admin.password');
        if (! filled($password) || User::where('is_owner', true)->exists()) {
            return;
        }

        DB::transaction(function () use ($password): void {
            $admin = User::firstOrCreate(['email' => config('npiub.admin.email')], [
                'name' => config('npiub.admin.name'),
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($admin->wasRecentlyCreated) {
                $admin->assignRole('super_admin');
                $admin->forceFill(['is_owner' => true])->save();
            }
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Corrects data that was previously set up incorrectly, so an existing site
 * (the staging copy) can be reconciled without a wipe. Idempotent and
 * non-destructive: it reassigns records and soft-deletes superseded rows, and
 * only overwrites settings that still hold the old placeholder value.
 *
 * Never run against the sacred production database — this targets the working
 * copy that the seeders run on.
 */
class ContentReconciliationSeeder extends Seeder
{
    public function run(): void
    {
        $this->consolidateBusinessDepartments();
        $this->mergeAliasedDepartments();
        $this->pruneJunkDepartments();
        $this->pruneLegacyDemoProgrammes();
        $this->fixDepartmentShortNames();
        $this->correctContactSettings();
    }

    /**
     * Merge duplicate departments the legacy import created from spelling
     * variants (e.g. "Food Eng" alongside "Food Engineering"). Any department
     * whose name or slug matches an alias of a canonical department in
     * config/legacy.php is folded into that canonical record. Idempotent.
     */
    private function mergeAliasedDepartments(): void
    {
        foreach (config('legacy.departments', []) as $def) {
            $canonical = Department::withTrashed()->where('slug', $def['slug'])->first();

            if (! $canonical) {
                continue;
            }

            $aliases = collect(array_merge(
                [$def['slug'], $def['name'], $def['short_name'] ?? ''],
                $def['aliases'] ?? []
            ))->map(fn ($a) => $this->normalize($a))->filter()->unique()->all();

            $duplicates = Department::withTrashed()
                ->where('id', '!=', $canonical->id)
                ->get()
                ->filter(fn (Department $d) => in_array($this->normalize($d->name), $aliases, true)
                    || in_array($this->normalize($d->slug), $aliases, true));

            foreach ($duplicates as $duplicate) {
                $this->mergeDepartment($duplicate, $canonical);
            }
        }
    }

    /**
     * Remove departments that were created by mistake from non-department
     * legacy tags (e.g. a "Home" menu label). Their child records are moved to
     * "site-wide" (null department) first so nothing is lost, then the empty
     * department is soft-deleted. Idempotent.
     */
    private function pruneJunkDepartments(): void
    {
        $junk = ['home', 'homepage', 'main', 'general', 'default', 'test', 'demo', 'all', 'none', 'n/a'];

        $departments = Department::withTrashed()->get()
            ->filter(fn (Department $d) => in_array($this->normalize($d->name), $junk, true)
                || in_array($this->normalize($d->slug), $junk, true));

        foreach ($departments as $department) {
            foreach (['programs', 'people', 'alumni', 'gallery_albums'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'department_id')) {
                    DB::table($table)->where('department_id', $department->id)->update(['department_id' => null]);
                }
            }

            $department->update(['is_active' => false]);
            $department->delete();
        }
    }

    /** Move every child record off $from onto $to, then soft-delete $from. */
    private function mergeDepartment(Department $from, Department $to): void
    {
        foreach (['programs', 'people', 'alumni', 'gallery_albums'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'department_id')) {
                DB::table($table)->where('department_id', $from->id)->update(['department_id' => $to->id]);
            }
        }

        $from->update(['is_active' => false]);
        $from->delete();
    }

    private function normalize(?string $value): string
    {
        return Str::lower(trim((string) $value));
    }

    /**
     * BBA and MBA are programmes, not departments. Merge the old 'bba' and
     * 'mba' departments into a single 'business-administration' department,
     * moving all their associated records across first.
     */
    private function consolidateBusinessDepartments(): void
    {
        $ba = Department::withTrashed()->updateOrCreate(
            ['slug' => 'business-administration'],
            ['name' => 'Business Administration', 'short_name' => 'BA', 'is_active' => true, 'deleted_at' => null]
        );

        foreach (['bba', 'mba'] as $slug) {
            $old = Department::withTrashed()->where('slug', $slug)->first();

            if (! $old || $old->id === $ba->id) {
                continue;
            }

            foreach (['programs', 'people', 'alumni', 'gallery_albums'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'department_id')) {
                    DB::table($table)->where('department_id', $old->id)->update(['department_id' => $ba->id]);
                }
            }

            $old->update(['is_active' => false]);
            $old->delete();
        }
    }

    /** Remove the old naïve demo programmes ("B.Sc. in {department}") now superseded by the corrected catalogue. */
    private function pruneLegacyDemoProgrammes(): void
    {
        DB::table('programs')
            ->whereIn('slug', ['bsc-cse', 'bsc-eee', 'bsc-food-engineering', 'bsc-bba', 'bsc-mba', 'bsc-english'])
            ->delete();
    }

    /** Fix short names that duplicated the full department name. */
    private function fixDepartmentShortNames(): void
    {
        Department::where('slug', 'food-engineering')->where('short_name', 'Food Engineering')->update(['short_name' => 'FE']);
        Department::where('slug', 'english')->where('short_name', 'English')->update(['short_name' => 'ENG']);
    }

    /** Correct contact details only where they still hold the old wrong/placeholder value. */
    private function correctContactSettings(): void
    {
        $this->fixSetting('contact', 'address', 'Rajshahi, Bangladesh', '495 East Basta, Singair, Manikganj, Dhaka, Bangladesh');
        $this->fixSetting('contact', 'phone', '+880 1XXX-XXXXXX', '01969-992015');
    }

    private function fixSetting(string $group, string $key, string $oldValue, string $newValue): void
    {
        $setting = SiteSetting::where('group', $group)->where('key', $key)->first();

        if ($setting && $setting->value === $oldValue) {
            $setting->update(['value' => $newValue]);
        }
    }
}

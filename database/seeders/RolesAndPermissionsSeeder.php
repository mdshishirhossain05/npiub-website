<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Permission set used across the admin panel. Content management is a
     * single coarse permission for now; sensitive areas are separated so
     * non-super-admins cannot reach them.
     */
    public const PERMISSIONS = [
        'manage_content',   // departments, people, notices, news, events, gallery, etc.
        'manage_users',     // staff accounts
        'manage_settings',  // site settings, menus, sliders
        'view_submissions', // contact messages, admission inquiries
        'view_activity',    // the record of who changed what
    ];

    /**
     * Permissions that were once defined but never guarded anything. Left in
     * place they show up as real access on a role and mislead whoever reads it.
     *
     * @var array<int, string>
     */
    public const RETIRED_PERMISSIONS = [
        // Roles are defined in code (App\Support\RoleHierarchy), not edited in
        // the panel, so there was never a screen behind this.
        'manage_roles',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Permission::whereIn('name', self::RETIRED_PERMISSIONS)->delete();

        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $editor = Role::findOrCreate('editor', 'web');
        $departmentAdmin = Role::findOrCreate('department_admin', 'web');

        // super_admin is granted everything via Gate::before, but we still
        // attach the permissions for clarity in the UI.
        $superAdmin->syncPermissions(self::PERMISSIONS);

        // Administrators run the site day to day: all content, the site
        // settings, and staff accounts — but only accounts below their own rank
        // (App\Support\RoleHierarchy), so they can staff their own team without
        // ever reaching the top of the ladder. The activity record stays one
        // tier up, since it is what a super administrator audits them with.
        $admin->syncPermissions(['manage_content', 'manage_settings', 'view_submissions', 'manage_users']);

        // Editors write content and read what visitors send in. Site-wide
        // settings — the navbar, sliders, homepage — sit one tier up, so a
        // change to the whole site is never an editor's accident.
        $editor->syncPermissions(['manage_content', 'view_submissions']);

        $departmentAdmin->syncPermissions(['manage_content', 'view_submissions']);
    }
}

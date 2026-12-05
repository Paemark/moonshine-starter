<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define granular permissions for the content management application
        $permissions = [
            // User & System Management
            'manage_users',
            'manage_roles',
            'manage_settings',
            
            // Content Management (Proverbs & Categories)
            'manage_proverbs',
            'manage_categories',
            
            // Workflow & Publishing
            'publish_content',
            'review_content',
            
            // Localization & Media
            'manage_translations',
            'manage_media',
            
            // Auditing
            'view_audit_logs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Admin: Full system access
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        // Content Editor: Can edit proverbs, categories, and translations
        $editor = Role::firstOrCreate(['name' => 'content_editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'manage_proverbs',
            'manage_categories',
            'manage_translations',
        ]);

        // Reviewer: Checks content and approves releases
        $reviewer = Role::firstOrCreate(['name' => 'reviewer', 'guard_name' => 'web']);
        $reviewer->syncPermissions([
            'review_content',
            'publish_content',
        ]);

        // Translator: Edits assigned locales and translation records
        $translator = Role::firstOrCreate(['name' => 'translator', 'guard_name' => 'web']);
        $translator->syncPermissions([
            'manage_translations',
        ]);

        // Auditor: Can inspect published and historical data without editing
        $auditor = Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web']);
        $auditor->syncPermissions([
            'view_audit_logs',
        ]);
    }
}

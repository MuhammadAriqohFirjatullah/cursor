<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // User management
            'manage-users',
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            
            // Document management
            'manage-documents',
            'view-documents',
            'create-documents',
            'edit-documents',
            'delete-documents',
            'download-documents',
            'share-documents',
            
            // Audit logs
            'view-audit-logs',
            'export-audit-logs',
            
            // System administration
            'manage-system',
            'view-system-logs',
            'manage-backups',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $researcherRole = Role::firstOrCreate(['name' => 'Researcher']);
        $auditorRole = Role::firstOrCreate(['name' => 'Auditor']);

        // Assign permissions to Admin role
        $adminRole->givePermissionTo([
            'manage-users',
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            'manage-documents',
            'view-documents',
            'create-documents',
            'edit-documents',
            'delete-documents',
            'download-documents',
            'share-documents',
            'view-audit-logs',
            'export-audit-logs',
            'manage-system',
            'view-system-logs',
            'manage-backups',
        ]);

        // Assign permissions to Researcher role
        $researcherRole->givePermissionTo([
            'view-documents',
            'create-documents',
            'edit-documents',
            'delete-documents',
            'download-documents',
            'share-documents',
        ]);

        // Assign permissions to Auditor role
        $auditorRole->givePermissionTo([
            'view-audit-logs',
            'export-audit-logs',
        ]);

        $this->command->info('Roles and permissions created successfully!');
    }
}

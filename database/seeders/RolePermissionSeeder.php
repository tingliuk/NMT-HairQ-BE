<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // Dashboard
            'view_dashboard',
            
            // User Management
            'manage_admins',
            'manage_barbers',
            'manage_customers',
            'view_users',
            
            // Scheduling
            'view_my_schedule',
            'view_staff_schedules',
            'manage_schedules',
            
            // Services & Categories
            'manage_services',
            'manage_categories',
            'view_services',
            'view_categories',
            
            // Reports
            'view_reports',
            'generate_reports',
            
            // Notifications
            'manage_notifications',
            'view_notifications',
            
            // Reviews
            'manage_feedback',
            'view_feedback',
            
            // Locations
            'manage_locations',
            'view_locations',
            
            // Queues
            'manage_queues',
            'view_queues',
            
            // Role & Permissions
            'manage_roles_permissions',
            
            // Profile
            'edit_profile',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $superAdmin = Role::firstOrCreate(['name' => 'super admin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $barber = Role::firstOrCreate(['name' => 'barber']);
        $customer = Role::firstOrCreate(['name' => 'customer']);

        // Super Admin permissions (everything except my schedule)
        $superAdminPermissions = [
            'view_dashboard',
            'manage_admins',
            'manage_barbers',
            'manage_customers',
            'view_users',
            'view_staff_schedules',
            'manage_schedules',
            'manage_services',
            'manage_categories',
            'view_services',
            'view_categories',
            'view_reports',
            'generate_reports',
            'manage_notifications',
            'view_notifications',
            'manage_feedback',
            'view_feedback',
            'manage_locations',
            'view_locations',
            'manage_queues',
            'view_queues',
            'manage_roles_permissions',
            'edit_profile',
        ];
        $superAdmin->givePermissionTo($superAdminPermissions);

        // Admin permissions (everything except my schedule, admins, and role & permission)
        $adminPermissions = [
            'view_dashboard',
            'manage_barbers',
            'manage_customers',
            'view_users',
            'view_staff_schedules',
            'manage_schedules',
            'manage_services',
            'manage_categories',
            'view_services',
            'view_categories',
            'view_reports',
            'generate_reports',
            'manage_notifications',
            'view_notifications',
            'manage_feedback',
            'view_feedback',
            'manage_locations',
            'view_locations',
            'manage_queues',
            'view_queues',
        ];
        $admin->givePermissionTo($adminPermissions);

        // Barber permissions
        $barberPermissions = [
            'view_my_schedule',
            'view_queues',
            'view_notifications',
            'view_feedback',
        ];
        $barber->givePermissionTo($barberPermissions);

        // Customer permissions
        $customerPermissions = [
            'edit_profile',
            'view_queues',
        ];
        $customer->givePermissionTo($customerPermissions);
    }
}

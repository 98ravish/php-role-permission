<?php
// tools/seed.php (run once from browser or CLI)
require_once('config/functions.php');

// 1) create category
internal_create_permission_category('User Management');

// fetch category uuid
$cats = internal_list_permission_categories();
$cat_uuid = $cats['data'][0]['permission_cat_uuid'] ?? null;

// 2) create permissions
if ($cat_uuid) {
    internal_create_permission($cat_uuid, 'view_user', 'View users list');
    internal_create_permission($cat_uuid, 'add_user', 'Add user');
    internal_create_permission($cat_uuid, 'edit_user', 'Edit user');
    internal_create_permission($cat_uuid, 'delete_user', 'Delete user');
    internal_create_permission($cat_uuid, 'manage_role', 'Create/Edit Roles');
}

// 3) create role with all permissions
$perms = internal_list_permissions()['data'];
$perm_names = array_column($perms, 'permission_name');
$role_json = json_encode($perm_names);
$roleResp = internal_create_role('Admin', $role_json);

// 4) create admin user
$roles = internal_list_roles()['data'];
$admin_role_uuid = $roles[0]['role_uuid'] ?? null;
if ($admin_role_uuid) {
    // password = 'Admin@123' (will be hashed)
    internal_create_user('Super Admin', 'admin@example.com', 'Admin@123', $admin_role_uuid);
}

echo "Seed complete. Created admin@example.com / Admin@123 (change password after first login)";

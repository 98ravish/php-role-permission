<?php
require_once('config/db.php');

//User login check
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

/**
 * Check if logged-in user has a permission
 */
function has_permission($perm_name) {
    if (!isset($_SESSION['user']['role']['role_permission'])) {
        return false;
    }

    // User ke role ke permissions (UUID list)
    $rolePerms = $_SESSION['user']['role']['role_permission'];

    // Permission UUID nikalo permission_name se
    $stmt = $GLOBALS['db_conn']->prepare("SELECT permission_uuid FROM permission WHERE permission_name = :name");
    $stmt->execute([':name' => $perm_name]);
    $perm = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$perm) return false;

    return in_array($perm['permission_uuid'], $rolePerms);
}

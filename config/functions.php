<?php
require_once('db.php');
require_once('variable.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

//  Log Function             
function add_log($requested_type, $requested_body, $requested_from = null, $requested_by = null)
{
    global $db_conn;

    try {
        $log_uuid = guidv4();
        $created_at = time();

        $query = $db_conn->prepare("
            INSERT INTO logs (log_uuid, created_at, requested_type, requested_body, requested_from, requested_by) 
            VALUES (:log_uuid, :created_at, :requested_type, :requested_body, :requested_from, :requested_by)
        ");
        $query->bindParam(":log_uuid", $log_uuid);
        $query->bindParam(":created_at", $created_at, PDO::PARAM_INT);
        $query->bindParam(":requested_type", $requested_type);
        $query->bindParam(":requested_body", $requested_body);
        $query->bindParam(":requested_from", $requested_from);
        $query->bindParam(":requested_by", $requested_by);
        $query->execute();
    } catch (PDOException $e) {
        error_log("Log insert error: " . $e->getMessage());
    }
}

//token generate
function token_generate()
{
    // Generate a random string of 32 bytes
    $randomBytes = random_bytes(32);

    // Convert the binary string to a hexadecimal representation
    $token = bin2hex($randomBytes);
    return $token;
}

//generate guuid v4
function guidv4()
{
    if (function_exists('com_create_guid') === true)
        return trim(com_create_guid(), '{}');
    $data = openssl_random_pseudo_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

//generate random password
function getrandom_password()
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';

    for ($i = 0; $i < 10; $i++) {
        $index = rand(0, strlen($characters) - 1);
        $randomString .= $characters[$index];
    }
    return $randomString;
}

//convert password to hash password
function hash_password($password)
{
    $options = array("cost" => 6);
    $hashPassword = password_hash($password, PASSWORD_BCRYPT, $options);
    return $hashPassword;
}
// login password n hash passowrd compare
function login_verify($password, $passhash)
{
    if (password_verify($password, $passhash)) {
        $msg = array('status' => 200, 'msg' => "Login Successfull");
    } else {
        $msg = array('status' => 300, 'msg' => "Incorrect Password");
    }
    return $msg;
}

//verify permission based on user_uuid token permission_uuid
function verify_permission($login_user_uuid, $permission_uuid, $token)
{

    $user_response = refresh_session($login_user_uuid, $token);
    if ($user_response['status'] == 200) {
        $user_data = $user_response['data'];
        $user_permission = json_decode($user_data['role_permission'] ?? '[]', true);
        return has_permission($permission_uuid, $user_permission);
    }
}

//check if array contain this permission uuid 
function has_permission($permission_uuid, $permission_array)
{
    return in_array($permission_uuid, $permission_array);
}

//show alert 
function alert($response)
{
    if (!$response) {
        return;
    } elseif ($response['status'] == 200) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo '    <span class="alert-icon"><i class="ni ni-like-2"></i></span>';
        echo '    <span class="alert-text"><strong>Success!</strong> ' . $response['msg'] . '</span>';
        echo '    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo '    <span class="alert-icon"><i class="ni ni-like-2"></i></span>';
        echo '    <span class="alert-text"><strong>Error!</strong> ' . $response['msg'] . '</span>';
        echo '    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

//---------------------------------------------------
//Internal Login Logout Refresh session
//---------------------------------------------------

//login internal user
function internal_login_user($email, $password)
{
    if (trim($email) == '' || trim($password) == '') {
        return array('status' => 300, 'msg' => 'Email and password required');
    }

    $stmt = $GLOBALS['db_conn']->prepare("SELECT u.*, r.role_name FROM users u LEFT JOIN role r ON u.role_uuid = r.role_uuid WHERE u.email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user['status'] == 1) {
        if ($user && password_verify($password, $user['password'])) {
            $token = token_generate();
            $query = $GLOBALS['db_conn']->prepare("UPDATE `users` SET `token`=:token WHERE `user_uuid`=:user_uuid");
            $query->bindParam(":user_uuid", $user['user_uuid'], PDO::PARAM_STR);
            $query->bindParam(":token", $token, PDO::PARAM_STR);
            $query->execute();
            // Log success
            add_log(
                "login_success",
                json_encode(['email' => $email, 'user' => $user['user'], 'token' => $token]),
                $_SERVER['REMOTE_ADDR'] ?? null,
                $user['user_uuid']
            );

            return ['status' => 200, 'msg' => 'Login Successfull', 'user_uuid' => $user['user_uuid'], 'token' => $token];
        } else {

            // Log failure
            add_log(
                "login_failed",
                json_encode(['email' => $email]),
                $_SERVER['REMOTE_ADDR'] ?? null,
                null
            );

            return ['status' => 401, 'msg' => 'Invalid credentials'];
        }
    } else {
        return ['status' => 401, 'msg' => 'User Is Disabled'];
    }
}

//logout 
function logout()
{
    session_unset();
    session_destroy();
    session_write_close();
    setcookie(session_name(), '', 0, '/');
    session_regenerate_id(true);

    //call script to redirect to login
?>
    <script type="text/javascript">
        window.location = "login.php";
    </script>
<?php
}

//refresh session based on user_uuid token
function refresh_session($user_uuid, $token)
{
    $query = $GLOBALS['db_conn']->prepare("
        SELECT u.*, r.role_name, r.role_permission 
        FROM users u
        LEFT JOIN role r ON u.role_uuid = r.role_uuid
        WHERE u.user_uuid = :user_uuid AND u.token=:token
    ");
    $query->bindParam(":user_uuid", $user_uuid, PDO::PARAM_STR);
    $query->bindParam(":token", $token, PDO::PARAM_STR);
    $query->execute();
    $user = $query->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ($user['status'] != 1) {
            //logout();
            $msg = array('status' => 300, 'msg' => "User is inactive");
        } else {

            $msg = array('status' => 200, 'msg' => "User Found", 'data' => $user);
        }
    } else {
        //logout();
        $msg = array('status' => 300, 'msg' => "Token Expired");
    }
    return $msg;
}

//----------------------------------------------------
//user section internal
//----------------------------------------------------
//create internal user
function internal_create_user($login_user_uuid, $token, $name, $email, $password, $role_uuid)
{
    if (trim($name) == "" || trim($email) == "" || trim($password) == "" || trim($login_user_uuid) == "" || trim($token) == "" || trim($role_uuid) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_add_user'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    // Check if email already exists
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `users` WHERE `email`=:email");
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->execute();
    if ($query->rowCount() > 0) {
        return array('status' => 300, 'msg' => 'Email already exists');
    }

    $user_uuid = guidv4();
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $created_at = time();
    $status = 1;
    $query = $GLOBALS['db_conn']->prepare("
        INSERT INTO `users`(`user_uuid`, `name`, `email`, `password`, `role_uuid`, `status`, `created_at`) 
        VALUES (:user_uuid, :name, :email, :password, :role_uuid, :status, :created_at)
    ");
    $query->bindParam(":user_uuid", $user_uuid, PDO::PARAM_STR);
    $query->bindParam(":name", $name, PDO::PARAM_STR);
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->bindParam(":password", $hashed_password, PDO::PARAM_STR);
    $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
    $query->bindParam(":status", $status, PDO::PARAM_INT);
    $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
    $query->execute();
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `users` WHERE `email`=:email");
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);
    if ($data) {
        //  Add log
        add_log(
            "add_user",
            json_encode(['log_uuid' => $user_uuid, 'name' => $name, 'email' => $email, 'role' => $role_uuid, 'status' => $status]),
            $_SERVER['REMOTE_ADDR'] ?? null,
            $user_uuid,
        );

        return array('status' => 200, 'msg' => 'User created successfully', 'uuid' => $user_uuid);
    } else {
        return array('status' => 300, 'msg' => 'Something went wrong please try again later.');
    }
}

//view user by its user_uuid
function internal_view_user($user_uuid)
{
    if (trim($user_uuid) == "") {
        return array('status' => 300, 'msg' => 'User UUID is required');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT `user_uuid`, `name`, `email`, `status`, `created_at` FROM `users` WHERE `user_uuid`=:user_uuid");
    $query->bindParam(":user_uuid", $user_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);
    if ($data) {
        return array('status' => 200, 'msg' => 'User found', 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => 'User not found');
    }
}

function internal_update_user($login_user_uuid, $token, $user_uuid, $name, $email, $status, $role_uuid)
{
    if (trim($login_user_uuid) == "" || trim($token) == "" || trim($role_uuid) == "" || trim($user_uuid) == "" || trim($name) == "" || trim($email) == "" || trim($status) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_edit_user'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    $query = $GLOBALS['db_conn']->prepare("
        UPDATE `users` 
        SET `name` = :name, 
            `email` = :email, 
            `status` = :status, 
            `role_uuid` = :role_uuid
        WHERE `user_uuid` = :user_uuid
    ");
    $query->bindParam(":name", $name, PDO::PARAM_STR);
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->bindParam(":status", $status, PDO::PARAM_INT);
    $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
    $query->bindParam(":user_uuid", $user_uuid, PDO::PARAM_STR);
    $query->execute();

    if ($query->rowCount() > 0) {
        return array('status' => 200, 'msg' => 'User updated successfully');
    } else {
        return array('status' => 300, 'msg' => 'No changes made');
    }
}

//get all user data
function internal_get_users()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `users` ORDER BY name ASC");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($data) {
        return array('status' => 200, 'msg' => 'Users found', 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => 'No users available');
    }
}

//----------------------------------------------------
//Permission Category
//----------------------------------------------------

//create new permission category
function internal_create_permission_category($login_user_uuid, $token, $permission_cat_name)
{
    if (trim($permission_cat_name,) == "" || $login_user_uuid == '' || $token == '') {
        return array('status' => 300, 'msg' => 'all field are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_add_permission_category'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_name` = :permission_cat_name");
    $query->bindParam(":permission_cat_name", $permission_cat_name, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($data) {
        $msg = array('status' => 300, 'msg' => "Permission Category already exists.");
    } else {
        $permission_cat_uuid = guidv4();
        $created_at = time();
        $query = $GLOBALS['db_conn']->prepare("INSERT INTO `permission_category`(`permission_cat_uuid`, `permission_cat_name`, `created_at`) VALUES (:permission_cat_uuid, :permission_cat_name, :created_at)");
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->bindParam(":permission_cat_name", $permission_cat_name, PDO::PARAM_STR);
        $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_name` = :permission_cat_name");
        $query->bindParam(":permission_cat_name", $permission_cat_name, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
        if ($data) {
            $msg = array('status' => 200, 'msg' => "Permission Category created successfully.", "uuid" => $permission_cat_uuid);
        } else {
            $msg = array('status' => 300, 'msg' => "Something went wrong. Please try again later.");
        }
    }
    return $msg;
}

//get permission category by its uuid
function internal_view_permission_category($login_user_uuid, $token, $permission_cat_uuid)
{
    if (trim($permission_cat_uuid) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'all field are required');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_uuid`=:permission_cat_uuid");
    $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($data) {
        return array('status' => 200, 'msg' => "Permission Category data found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "Permission Category not found.");
    }
}

//update permission category
function internal_update_permission_category($login_user_uuid, $token, $permission_cat_uuid, $permission_cat_name)
{
    if (trim($permission_cat_uuid) == "" || trim($permission_cat_name) == "" | trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_edit_permission_category'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_uuid`=:permission_cat_uuid");
    $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($data) {
        $query = $GLOBALS['db_conn']->prepare("UPDATE `permission_category` SET `permission_cat_name`=:permission_cat_name WHERE `permission_cat_uuid`=:permission_cat_uuid");
        $query->bindParam(":permission_cat_name", $permission_cat_name, PDO::PARAM_STR);
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_uuid`=:permission_cat_uuid");
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
        if ($data) {
            return array('status' => 200, 'msg' => "Permission Category updated successfully.");
        } else {
            return array('status' => 300, 'msg' => "No changes made.");
        }
    } else {
        return array('status' => 300, 'msg' => "Permission Category not found.");
    }
}

//get all permssion category
// function internal_list_permission_categories()
// {
//     $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` ORDER BY name ASC");
//     $query->execute();
//     $data = $query->fetchAll(PDO::FETCH_ASSOC);
//     if ($data) {
//         return array('status' => 200, 'msg' => "Permission categories found.", 'data' => $data);
//     } else {
//         return array('status' => 300, 'msg' => "No categories available.");
//     }
// }
function internal_list_permission_categories()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` ORDER BY permission_cat_name ASC");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);
    
    if ($data) {
        return array('status' => 200, 'msg' => "Permission categories found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "No categories available.");
    }
}

//----------------------------------------------------
//Permission Section
//----------------------------------------------------

//create permission
function internal_create_permission($login_user_uuid, $token, $permission_cat_uuid, $permission_name, $permission_description)
{

    if (trim($permission_cat_uuid) == "" || trim($permission_name) == "" || trim($permission_description) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_add_permission'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    // Check if category exists
    $catCheck = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission_category` WHERE `permission_cat_uuid`=:permission_cat_uuid");
    $catCheck->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
    $catCheck->execute();
    if (!$catCheck->fetch(PDO::FETCH_ASSOC)) {
        return array('status' => 300, 'msg' => 'Permission category not found');
    }

    // Check duplicate permission
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission` WHERE `permission_name`=:permission_name AND `permission_cat_uuid`=:permission_cat_uuid");
    $query->bindParam(":permission_name", $permission_name, PDO::PARAM_STR);
    $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
    $query->execute();
    if ($query->fetch(PDO::FETCH_ASSOC)) {
        return array('status' => 300, 'msg' => "Permission already exists in this category.");
    } else {

        $permission_uuid = guidv4();
        $created_at = time();

        $query = $GLOBALS['db_conn']->prepare("INSERT INTO `permission`(`permission_uuid`, `permission_cat_uuid`, `permission_name`, `permission_description`, `created_at`) 
                                           VALUES (:permission_uuid, :permission_cat_uuid, :permission_name, :permission_description, :created_at)");
        $query->bindParam(":permission_uuid", $permission_uuid, PDO::PARAM_STR);
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->bindParam(":permission_name", $permission_name, PDO::PARAM_STR);
        $query->bindParam(":permission_description", $permission_description, PDO::PARAM_STR);
        $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission` WHERE `permission_name`=:permission_name AND `permission_cat_uuid`=:permission_cat_uuid");
        $query->bindParam(":permission_name", $permission_name, PDO::PARAM_STR);
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            return array('status' => 200, 'msg' => "Permission created successfully.", "uuid" => $permission_uuid);
        } else {
            return array('status' => 300, 'msg' => "Something went wrong. Please try again later.");
        }
    }
}

//view permission by permission uuid
function internal_view_permission($login_user_uuid, $token, $permission_uuid)
{

    if (trim($permission_uuid) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'all fields required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_view_permission'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT p.permission_uuid, p.permission_name, p.permission_description, p.created_at, c.permission_cat_name FROM `permission` p LEFT JOIN `permission_category` c ON p.permission_cat_uuid = c.permission_cat_uuid WHERE p.permission_uuid = :permission_uuid");
    $query->bindParam(":permission_uuid", $permission_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);
    if ($data) {
        return array('status' => 200, 'msg' => "Permission data found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "Permission not found.");
    }
}

//update permission 
function internal_update_permission($login_user_uuid, $token, $permission_uuid, $permission_cat_uuid, $permission_name, $permission_description)
{

    if (trim($permission_uuid) == "" || trim($permission_cat_uuid) == "" || trim($permission_name) == "" || trim($permission_description) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_edit_permission'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    // Check if permission exists
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission` WHERE `permission_uuid`=:permission_uuid");
    $query->bindParam(":permission_uuid", $permission_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        $query = $GLOBALS['db_conn']->prepare("UPDATE `permission` SET `permission_cat_uuid`=:permission_cat_uuid,                                            `permission_name`=:permission_name,                                                  `permission_description`=:permission_description                                                WHERE `permission_uuid`=:permission_uuid");
        $query->bindParam(":permission_cat_uuid", $permission_cat_uuid, PDO::PARAM_STR);
        $query->bindParam(":permission_name", $permission_name, PDO::PARAM_STR);
        $query->bindParam(":permission_description", $permission_description, PDO::PARAM_STR);
        $query->bindParam(":permission_uuid", $permission_uuid, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `permission` WHERE `permission_uuid`=:permission_uuid");
        $query->bindParam(":permission_uuid", $permission_uuid, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            return array('status' => 200, 'msg' => "Permission updated successfully.");
        } else {
            return array('status' => 300, 'msg' => "Something went wrong. Please  try again later.");
        }
    } else {
        return array('status' => 300, 'msg' => "Permission not found.");
    }
}

//view all permssion
function internal_list_permissions()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT p.permission_uuid, p.permission_name, p.permission_description, p.permission_cat_uuid, c.permission_cat_name FROM `permission` p LEFT JOIN `permission_category` c ON p.permission_cat_uuid = c.permission_cat_uuid ");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);
    return array('status' => 200, 'msg' => "All permissions.", 'data' => $data);
}

//----------------------------------------------------
//Role Section
//----------------------------------------------------


//create new role and permission
function internal_create_role($login_user_uuid, $token, $role_name, $role_permission)
{

    if (trim($role_name) == "" || trim($role_permission) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'all field are required');
    }


    if (!verify_permission($login_user_uuid, $GLOBALS['permission_create_roles'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    // Duplicate role check
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` WHERE `role_name`=:role_name");
    $query->bindParam(":role_name", $role_name, PDO::PARAM_STR);
    $query->execute();

    if ($query->fetch(PDO::FETCH_ASSOC)) {
        return array('status' => 300, 'msg' => "Role already exists.");
    } else {

        $role_uuid = guidv4();
        $created_at = time();
        $status = 1;
        $query = $GLOBALS['db_conn']->prepare("INSERT INTO `role`(`role_uuid`, `role_name`, `role_permission`, `status`, `created_at`) VALUES (:role_uuid, :role_name, :role_permission, :status, :created_at)");
        $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
        $query->bindParam(":role_name", $role_name, PDO::PARAM_STR);
        $query->bindParam(":role_permission", $role_permission, PDO::PARAM_STR);
        $query->bindParam(":status", $status, PDO::PARAM_INT);
        $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` WHERE `role_name`=:role_name");
        $query->bindParam(":role_name", $role_name, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            return array('status' => 200, 'msg' => "Role created successfully.", "uuid" => $role_uuid);
        } else {
            return array('status' => 300, 'msg' => "Something went wrong. Please try again later.");
        }
    }
}

//view role by role uuid
function internal_view_role($role_uuid)
{
    if (trim($role_uuid) == "") {
        return array('status' => 300, 'msg' => 'Role UUID is required');
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` WHERE `role_uuid`=:role_uuid");
    $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        return array('status' => 200, 'msg' => "Role data found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "Role not found.");
    }
}

//update role by role uuid
function internal_update_role($login_user_uuid, $token, $role_uuid, $role_name, $role_permission, $status)
{

    if (trim($role_uuid) == "" || trim($role_name) == "" || trim($role_permission) == "" || trim($status) == "" || trim($login_user_uuid) == "" || trim($token) == "") {
        return array('status' => 300, 'msg' => 'All fields are required');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_edit_role'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }

    // Check role exists
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` WHERE `role_uuid`=:role_uuid");
    $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        $query = $GLOBALS['db_conn']->prepare("
            UPDATE `role` 
            SET `role_name`=:role_name, 
                `role_permission`=:role_permission, 
                `status`=:status 
            WHERE `role_uuid`=:role_uuid
        ");
        $query->bindParam(":role_name", $role_name, PDO::PARAM_STR);
        $query->bindParam(":role_permission", $role_permission, PDO::PARAM_STR);
        $query->bindParam(":status", $status, PDO::PARAM_INT);
        $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
        $query->execute();
        $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` WHERE `role_uuid`=:role_uuid");
        $query->bindParam(":role_uuid", $role_uuid, PDO::PARAM_STR);
        $query->execute();
        $data = $query->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            return array('status' => 200, 'msg' => "Role updated successfully.");
        } else {
            return array('status' => 300, 'msg' => "Something Went wrong.");
        }
    } else {
        return array('status' => 300, 'msg' => "Role not found.");
    }
}

//list of all roles 
function internal_list_roles()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `role` ORDER BY role_name ASC");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($data) {
        return array('status' => 200, 'msg' => "Roles found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "No roles available.");
    }
}

//----------------------------------------------------
//Server Section
//----------------------------------------------------

//list of all server listed
function internal_list_server()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `servers` ORDER BY created_at DESC");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($data) {
        return array('status' => 200, 'msg' => "Roles found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "No roles available.");
    }
}

//add new server 
function internal_create_server($login_user_uuid, $token, $server_name, $ip_address, $name_server1, $name_server2, $status, $is_primary)
{
    if (
        trim($login_user_uuid) == "" ||
        trim($token) == "" ||
        trim($server_name) == "" ||
        trim($ip_address) == "" ||
        trim($name_server1) == "" ||
        trim($name_server2) == ""
    ) {
        return array('status' => 300, 'msg' => 'All required fields must be filled');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_add_server'], $token)) {
        return array('status' => 300, 'msg' => 'you do have not permission');
    }


    // Check if the server name already exists
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `servers` WHERE `server_name` = :server_name");
    $query->bindParam(":server_name", $server_name, PDO::PARAM_STR);
    $query->execute();

    if ($query->rowCount() > 0) {
        return array('status' => 300, 'msg' => 'Server name already exists');
    }

    $server_uuid = guidv4();
    $created_at = time();

    $query = $GLOBALS['db_conn']->prepare("
        INSERT INTO `servers` 
        (`server_uuid`, `server_name`, `ip_address`, `name_server1`, `name_server2`, `status`, `is_primary`, `created_at`) 
        VALUES 
        (:server_uuid, :server_name, :ip_address, :name_server1, :name_server2, :status, :is_primary, :created_at)
    ");

    $query->bindParam(":server_uuid", $server_uuid, PDO::PARAM_STR);
    $query->bindParam(":server_name", $server_name, PDO::PARAM_STR);
    $query->bindParam(":ip_address", $ip_address, PDO::PARAM_STR);
    $query->bindParam(":name_server1", $name_server1, PDO::PARAM_STR);
    $query->bindParam(":name_server2", $name_server2, PDO::PARAM_STR);
    $query->bindParam(":status", $status, PDO::PARAM_INT);
    $query->bindParam(":is_primary", $is_primary, PDO::PARAM_INT);
    $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
    $query->execute();

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `servers` WHERE `server_name` = :server_name");
    $query->bindParam(":server_name", $server_name, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        add_log(
            "add_server",
            json_encode([
                'server_uuid' => $server_uuid,
                'server_name' => $server_name,
                'ip_address' => $ip_address,
                'name_server1' => $name_server1,
                'name_server2' => $name_server2,
                'status' => $status,
                'is_primary' => $is_primary
            ]),
            $_SERVER['REMOTE_ADDR'] ?? null,
            requested_by: $login_user_uuid,
        );
        return array('status' => 200, 'msg' => 'Server created successfully', 'uuid' => $server_uuid);
    } else {
        return array('status' => 300, 'msg' => "Something went wrong. Please try again later.");
    }
}

//----update server---------//


function internal_update_server($login_user_uuid, $token, $server_uuid, $server_name, $ip_address, $name_server1, $name_server2, $status, $is_primary)
{

    if (
        trim($login_user_uuid) == "" ||
        trim($token) == "" ||
        trim($server_name) == "" ||
        trim($ip_address) == "" ||
        trim($name_server1) == "" ||
        trim($name_server2) == ""
    ) {
        return array('status' => 300, 'msg' => 'All required fields must be filled');
    }

    if (!verify_permission($login_user_uuid, $GLOBALS['permission_update_server'], $token)) {
        return array('status' => 300, 'msg' => 'You do not have permission');
    }

    // Validate required fields

    $query = $GLOBALS['db_conn']->prepare("
        UPDATE `servers`
        SET `server_name` = :server_name,
            `ip_address` = :ip_address,
            `name_server1` = :name_server1,
            `name_server2` = :name_server2,
            `status` = :status,
            `is_primary` = :is_primary
        WHERE `server_uuid` = :server_uuid
    ");

    $query->bindParam(":server_uuid", $server_uuid, PDO::PARAM_STR);
    $query->bindParam(":server_name", $server_name, PDO::PARAM_STR);
    $query->bindParam(":ip_address", $ip_address, PDO::PARAM_STR);
    $query->bindParam(":name_server1", $name_server1, PDO::PARAM_STR);
    $query->bindParam(":name_server2", $name_server2, PDO::PARAM_STR);
    $query->bindParam(":status", $status, PDO::PARAM_INT);
    $query->bindParam(":is_primary", $is_primary, PDO::PARAM_INT);
   $query->execute();

   // check if select 

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `servers` WHERE `server_name` = :server_name");
    $query->bindParam(":server_name", $server_name, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    // Log
    if($data){

    add_log(
        "update_server",
        json_encode([
            'server_uuid' => $server_uuid,
            'server_name' => $server_name,
            'ip_address' => $ip_address,
            'name_server1' => $name_server1,
            'name_server2' => $name_server2,
            'status' => $status,
            'is_primary' => $is_primary
        ]),
        $_SERVER['REMOTE_ADDR'] ?? null,
        requested_by: $login_user_uuid,
    );

    return array('status' => 200, 'msg' => 'Server updated successfully');
} else {
        return array('status' => 300, 'msg' => "Something went wrong. Please try again later.");
    }
}


//---view all package------//

function internal_list_packages()
{
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `shared_hosting_package` ORDER BY `created_on` DESC");
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($data) {
        return array('status' => 200, 'msg' => "Packages found.", 'data' => $data);
    } else {
        return array('status' => 300, 'msg' => "No Packages available.");
    }
}


//---customers registers--------//

function internal_registers_customer($customer_name, $email, $phone, $password)
{
    if (trim($customer_name) == "" || trim($email) == "" || trim($phone) == "" || trim($password) == "") {
        return ['status' => 300, 'msg' => 'All fields are required'];
    }

    // Check if email already exists
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `customers` WHERE `email` = :email"); 
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($data) {
        return ['status' => 300, 'msg' => 'Email already exists'];
    }

    // Generate UUID and prepare data
    $customer_uuid = guidv4();
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $created_at = time();
    $status = 1;
    $created_by = 0;
    $verify_token = ''; 

    // Insert customer
    $query = $GLOBALS['db_conn']->prepare("
        INSERT INTO customers 
        (customer_uuid, customer_name, email, phone, password, status, verify_token, created_at, created_by)
        VALUES (:customer_uuid, :customer_name, :email, :phone, :password, :status, :verify_token, :created_at, :created_by)
    ");
    $query->bindParam(":customer_uuid", $customer_uuid, PDO::PARAM_STR);
    $query->bindParam(":customer_name", $customer_name, PDO::PARAM_STR);
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->bindParam(":phone", $phone, PDO::PARAM_STR);
    $query->bindParam(":password", $hashed_password, PDO::PARAM_STR);
    $query->bindParam(":status", $status, PDO::PARAM_INT);
    $query->bindParam(":verify_token", $verify_token, PDO::PARAM_STR);
    $query->bindParam(":created_at", $created_at, PDO::PARAM_STR);
    $query->bindParam(":created_by", $created_by, PDO::PARAM_INT);
    $query->execute();

    // Fetch 
    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM `customers` WHERE `email` = :email"); 
    $query->bindParam(":email", $email, PDO::PARAM_STR);
    $query->execute();
    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        // Send welcome mail after registration
        $mailer_data = [
            'request_type' => 'register',
            'customer_name' => $customer_name,
            'email' => $email,
            'phone' => $phone
           
        ];
        request_mail($mailer_data);

        return [
            'status' => 200,
            'msg' => 'Registration successful! Please check your email.',
            'data' => [
                'customer_uuid' => $customer_uuid,
                'customer_name' => $customer_name,
                'email' => $email
            ]
        ];
    } else {
        return ['status' => 500, 'msg' => 'Error while fetching customer after registration'];
    }
}


//-------customer login--------------//

function internal_customer_login($email, $password)
{
    if (trim($email) == "" || trim($password) == "") {
        return ['status' => 300, 'msg' => 'Email and password are required'];
    }

    $query = $GLOBALS['db_conn']->prepare("SELECT * FROM customers WHERE email = :email");
    $query->bindParam(":email", $email);
    $query->execute();
    $customer = $query->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        return ['status' => 300, 'msg' => 'Email not registered'];
    }

    if (!password_verify($password, $customer['password'])) {
        return ['status' => 300, 'msg' => 'Invalid password'];
    }

    // Generate new verify_token and update it in DB
    $verify_token = bin2hex(random_bytes(16));
    $update = $GLOBALS['db_conn']->prepare("
        UPDATE customers 
        SET verify_token = :verify_token 
        WHERE customer_uuid = :customer_uuid
    ");
    $update->bindParam(":verify_token", $verify_token);
    $update->bindParam(":customer_uuid", $customer['customer_uuid']);
    $update->execute();

    // Return user data and token 
    return [
        'status' => 200,
        'msg' => 'Login successful',
        'data' => [
            'customer_uuid' => $customer['customer_uuid'],
            'customer_name' => $customer['customer_name'],
            'email' => $customer['email'],
            'verify_token' => $verify_token
        ]
    ];
}


//----add to cart--------------//

function add_to_cart($product_id, $quantity = 1) {
    if (!isset($_COOKIE['cart'])) {
        $cart = [];
    } else {
        $cart = json_decode($_COOKIE['cart'], true);
    }

    $cart[$product_id] = isset($cart[$product_id]) ? $cart[$product_id] + $quantity : $quantity;
    setcookie('cart', json_encode($cart), time() + (86400 * 7), "/"); // 7 days

    return ['status' => 200, 'msg' => 'Product added to cart'];
}

function get_cart() {
    return isset($_COOKIE['cart']) ? json_decode($_COOKIE['cart'], true) : [];
}

function clear_cart() {
    setcookie('cart', '', time() - 3600, "/");
}



//----------order placed-------------//

function internal_place_order($customer_uuid, $cart_items)
{
    $order_uuid = guidv4();
    $created_at = time();
    $total_amount = 0;

    // Check if cart is empty
    if (empty($cart_items)) {
        return ['status' => 300, 'msg' => 'Cart is empty'];
    }

    // Loop through cart items to calculate totals and insert order items
    foreach ($cart_items as $pid => $qty) {
        $p = $GLOBALS['db_conn']->prepare("SELECT price FROM products WHERE product_id = :product_id");
        $p->bindParam(":product_id", $pid, PDO::PARAM_INT);
        $p->execute();
        $product = $p->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return ['status' => 404, 'msg' => "Product with ID $pid not found"];
        }

        $item_price = $product['price'];
        $total_amount += $item_price * $qty;

        // Insert into order_items
        $stmtItem = $GLOBALS['db_conn']->prepare("
            INSERT INTO order_items 
            (order_uuid, product_id, quantity, price) 
            VALUES (:order_uuid, :product_id, :quantity, :price)
        ");
        $stmtItem->bindParam(":order_uuid", $order_uuid, PDO::PARAM_STR);
        $stmtItem->bindParam(":product_id", $pid, PDO::PARAM_INT);
        $stmtItem->bindParam(":quantity", $qty, PDO::PARAM_INT);
        $stmtItem->bindParam(":price", $item_price, PDO::PARAM_STR);
        $stmtItem->execute();

        //  Check if item inserted
        if ($stmtItem->rowCount() <= 0) {
            return ['status' => 500, 'msg' => 'Failed to insert order item'];
        }
    }

    // Insert into orders
    $stmtOrder = $GLOBALS['db_conn']->prepare("
        INSERT INTO orders 
        (order_uuid, customer_uuid, total_amount, created_at) 
        VALUES (:order_uuid, :customer_uuid, :total_amount, :created_at)
    ");
    $stmtOrder->bindParam(":order_uuid", $order_uuid, PDO::PARAM_STR);
    $stmtOrder->bindParam(":customer_uuid", $customer_uuid, PDO::PARAM_STR);
    $stmtOrder->bindParam(":total_amount", $total_amount, PDO::PARAM_STR);
    $stmtOrder->bindParam(":created_at", $created_at, PDO::PARAM_STR);
    $stmtOrder->execute();

    //  Check if main order inserted
    if ($stmtOrder->rowCount() <= 0) {
        return ['status' => 500, 'msg' => 'Failed to insert order'];
    }

    // Clear cart after successful insert
    clear_cart();

    //  Fetch inserted order to confirm
    $check = $GLOBALS['db_conn']->prepare("SELECT * FROM orders WHERE order_uuid = :order_uuid");
    $check->bindParam(":order_uuid", $order_uuid, PDO::PARAM_STR);
    $check->execute();
    $order = $check->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        return ['status' => 500, 'msg' => 'Order not found after insert'];
    }

    return [
        'status' => 200,
        'msg' => 'Order placed successfully',
        'order_uuid' => $order_uuid
    ];
}

?>
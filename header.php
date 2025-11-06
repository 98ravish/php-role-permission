<?php
ob_start(); 
session_start();
require_once('config/functions.php');

// Cache prevent
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_uuid'])) {
    header("Location: login.php");
    exit;
}


//  refresh session from DB:
$user_response = refresh_session($_SESSION['user_uuid'],$_SESSION['token'] );
if($user_response['status'] == 200) {
    $user_data=$user_response['data'];
$_SESSION['name'] = $user_data['name'];
$_SESSION['email'] = $user_data['email'];
$_SESSION['status'] = $user_data['status'];
$_SESSION['role_uuid'] = $user_data['role_uuid'];
$_SESSION['role_name'] = $user_data['role_name'];
$_SESSION['role_permission'] = json_decode($user_data['role_permission'] ?? '[]', true);
}else{
 $error = $user_response['msg'];
 logout();
}

if (isset($_POST['logout'])) {
    logout();
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="apple-touch-icon" sizes="76x76" href="assets/img/apple-icon.png">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <title>
        Hosting Dashboard by Hilrs
    </title>
    <!--     Fonts and icons     -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/argon-dashboard-pro/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/argon-dashboard-pro/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="assets/css/argon-dashboard.css?v=2.1.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show   bg-gray-100">
    <div class="min-height-300 bg-dark position-absolute w-100"></div>
    <aside class="sidenav bg-white navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-4 " id="sidenav-main">
        <div class="sidenav-header">
            <i class="fas fa-times p-3 cursor-pointer text-secondary opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
            <a class="navbar-brand m-0" href=" https://hosting.aulakh.in/ " target="_blank">
                <img src="assets/img/logo-ct-dark.png" width="26px" height="26px" class="navbar-brand-img h-100" alt="main_logo">
                <span class="ms-1 font-weight-bold">Hilrs</span>
            </a>
        </div>
        <hr class="horizontal dark mt-0">
        <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-tv-2 text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Dashboard</span>
                    </a>
                </li>
                <br>

                <li class="nav-item">
                    <h6 class="ps-4 ms-2 text-uppercase text-sm font-weight-bolder text-primary">Admin Pages</h6>
                </li>

                <?php if (has_permission($GLOBALS['permission_view_user'],$_SESSION['role_permission'])): 
                ?>
                <li class="nav-item border-bottom border-top">
                    <a class="nav-link " href="users.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-single-02 text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Users</span>
                    </a>
                </li>
                <?php endif; 
                ?>

                <?php if (has_permission($GLOBALS['permission_view_role'],$_SESSION['role_permission'])):
                ?>
                <li class="nav-item border-bottom">
                    <a class="nav-link " href="role.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-credit-card text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Role</span>
                    </a>
                </li>
                <?php endif; 
                ?>


                <?php if (has_permission($GLOBALS['permission_view_permission'],$_SESSION['role_permission'])): 
                ?>
                <li class="nav-item border-bottom">
                    <a class="nav-link " href="permission.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-app text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Permission</span>
                    </a>
                </li>
                <?php endif; 
                ?>

                <?php if (has_permission($GLOBALS['permission_view_permission_category'],$_SESSION['role_permission'])): 
                ?>
                <li class="nav-item border-bottom">
                    <a class="nav-link " href="permission_category.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-world-2 text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Permission category</span>
                    </a>
                </li>
                <?php  endif; 
                ?>

                <li class="nav-item border-bottom">
                    <a class="nav-link " href="servers.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-app text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Server</span>
                    </a>
                </li>

                <li class="nav-item border-bottom">
                    <a class="nav-link " href="package.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-app text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Package</span>
                    </a>
                </li>

                <br />
                <li class="nav-item">
                    <h6 class="ps-4 ms-2 text-uppercase text-sm font-weight-bolder text-primary">Account pages</h6>
                </li>

                <li class="nav-item border-bottom border-top">
                    <a class="nav-link " href="profile.php">
                        <div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="ni ni-single-02 text-dark text-sm opacity-10"></i>
                        </div>
                        <span class="nav-link-text ms-1">Profile</span>
                    </a>
                </li>

                <li class="nav-item position-absolute bottom-0 bg-gradient-danger" style="padding: 10px 14px;">
                    <form method="post" style="display:inline;">
                        <button type="submit" name="logout" class="nav-link btn btn-link p-0" style="width:100%; text-align:left; display: unset;">
                            <div class="icon icon-shape icon-sm border-radius-md text-center pt-0">
                                <i class="ni ni-collection text-dark text-sm opacity-10 text-white"></i>
                            </div>
                            <span class="nav-link-text ms-1 text-lg text-white">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </aside>
    <main class="main-content position-relative border-radius-lg ">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl " id="navbarBlur" data-scroll="false">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">

                </nav>

            </div>
        </nav>
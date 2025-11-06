<?php
require_once('header.php');

if (!isset($_SESSION['user_uuid'])) {
    header("Location: login.php");
    exit;
}

// Session data lo
$user_data = [
    'name'  => $_SESSION['name'] ?? '',
    'email' => $_SESSION['email'] ?? '',
    'role'  => $_SESSION['role_name'] ?? ''
];
?>

<div class="container">
    <h2 class="text-white mb-4 pb-4">Welcome, <?php echo $user_data['name']; ?> </h2>

    <h4 class="text-white mb-2 font-weight-bold">User Details</h4>
    <div class="row">
        <div class="col-md-6 col-lg-3">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-md-9">
                            <ul class="p-0 m-0">
                                <li class="list-group-item text-sm font-weight-bold mb-1"><strong>Name:</strong> <?php echo $user_data['name']; ?></li>
                                <li class="list-group-item text-sm font-weight-bold mb-1"><strong>Email:</strong> <?php echo $user_data['email']; ?></li>
                                <li class="list-group-item text-sm font-weight-bold"><strong>Role:</strong> <?php echo $user_data['role']; ?></li>
                            </ul>
                        </div>
                        <div class="col-md-3 text-start text-md-end">
                            <div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle">
                                <i class="ni ni-single-02 text-white text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

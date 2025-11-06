<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
require_once('header.php');



// ================== Add User ===================
if (isset($_POST['add_user'])) {

   print_r($_POST);

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role_uuid = trim($_POST['role_uuid'] ?? '');
    $status = trim($_POST['status'] ?? 1);

    $response = internal_create_user($_SESSION['user_uuid'], $_SESSION['token'],$name, $email, $password, $status, $role_uuid); 
    alert($response);
}




// // ================== Update User ===================
// if (isset($_POST['update_user'])) {
//     $user_uuid = trim($_POST['user_uuid'] ?? '');
//     $name = trim($_POST['name'] ?? '');
//     $email = trim($_POST['email'] ?? '');
//     $role_uuid = trim($_POST['role_uuid'] ?? '');
//     $status = trim($_POST['status'] ?? 1);

//     $response = internal_update_user($_SESSION['user_uuid'], $_SESSION['token'],$name, $email, $status, $role_uuid);
//     alert($response);
// }

// ================== Update User ===================
if (isset($_POST['update_user'])) {
    $user_uuid = trim($_POST['user_uuid'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role_uuid = trim($_POST['role_uuid'] ?? '');
    $status = trim($_POST['status'] ?? 1);

    $response = internal_update_user(
        $_SESSION['user_uuid'],
        $_SESSION['token'],
        $user_uuid,
        $name,
        $email,
        $status,
        $role_uuid
    );

    alert($response);
}


// ================== Page Access Check ===================
if (!has_permission($GLOBALS['permission_view_user'],$_SESSION['role_permission'])) {
   echo "<script>alert('Your do have not permission!'); window.location.href = 'index.php';</script>";  
     exit;
}




$roles = internal_list_roles();
$users = internal_get_users(); 
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0 d-block d-sm-flex justify-content-between align-items-center">
                    <h4 class="fw-bolder text-black">Users Table</h4>
                     <?php if (has_permission($GLOBALS['permission_view_user'],$_SESSION['role_permission'])): ?>
                    <button type="button" class="btn btn-primary btn-xs m-0" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="ni ni-fat-add"></i> Add User
                    </button>
                           <?php endif; ?>
                </div>

                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-3">
                        <table class="table align-items-center mb-0" id="usersTable">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Name</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Email</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Status</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users['data'] as $user) { ?>
                                    <tr>
                                        <td><h6 class="mb-0 text-xs"><?php echo $user['name']; ?></h6></td>
                                        <td><h6 class="mb-0 text-xs"><?php echo $user['email']; ?></h6></td>
                                        <td>
                                            <span class="badge text-xs text-<?php echo $user['status'] ? 'success' : 'danger'; ?>">
                                                <?php echo $user['status'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                               <?php if (has_permission($GLOBALS['permission_edit_user'],$_SESSION['role_permission'])): ?>
                                            <button type="button" class="btn btn-sm m-0 p-0" data-bs-toggle="modal" data-bs-target="#editUserModal_<?php echo $user['user_uuid']; ?>" style="box-shadow: unset;">
                                                <i class="fa-solid fa-pen text-primary text-xs"></i>
                                            </button>
                                             <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- Edit Modal -->
                                       <?php if (has_permission($GLOBALS['permission_edit_user'],$_SESSION['role_permission'])): ?> 
                                    <div class="modal fade" id="editUserModal_<?php echo $user['user_uuid']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title text-primary fw-bolder">Edit User</h5>
                                                        <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-12 col-sm-6">
                                                                <input type="hidden" name="user_uuid" value="<?php echo $user['user_uuid']; ?>">
                                                                <div class="form-group mb-0">
                                                                    <label class="m-0">Name</label>
                                                                    <input type="text" class="form-control text-xs" name="name" value="<?php echo $user['name']; ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-12 col-sm-6">
                                                                <div class="form-group mb-1">
                                                                    <label class="m-0">Email</label>
                                                                    <input type="email" class="form-control text-xs" name="email" value="<?php echo $user['email']; ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row">
                                                            <div class="col-12 col-sm-6">
                                                                <div class="form-group mb-0">
                                                                   <label class="m-0">Role</label>
                                                                   <select class="form-control text-xs" name="role_uuid" required>
                                                                       <option value="">-- Select Role --</option>
                                                                       <?php foreach ($roles['data'] as $role) { ?>
                                                                           <option value="<?php echo $role['role_uuid']; ?>"
                                                                               <?php echo ($user['role_uuid'] == $role['role_uuid']) ? 'selected' : ''; ?>>
                                                                               <?php echo $role['role_name']; ?>
                                                                           </option>
                                                                       <?php } ?>
                                                                   </select>
                                                               </div>
                                                            </div>
                                                            <div class="col-12 col-sm-6">
                                                                <div class="form-group mb-0">
                                                                    <label class="m-0">Status</label>
                                                                    <select class="form-control text-xs" name="status" required>
                                                                        <option value="1" <?php echo ($user['status'] == 1) ? 'selected' : ''; ?>>Active</option>
                                                                        <option value="0" <?php echo ($user['status'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                        </div> 
                                                    </div>
                                                    <div class="modal-footer justify-content-start border-0 py-0">
                                                        <button type="submit" name="update_user" class="btn btn-primary btn-xs">Update</button> 
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <!-- Edit Modal -->
                                   
                                        <div class="modal fade" id="editUserModal_<?php echo $user['user_uuid']; ?>" tabindex="-1">
                                            <!-- (edit form code same as before) -->
                                        </div>
                                    <?php endif; ?>
                              
                                <?php } ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
 <?php if (has_permission($GLOBALS['permission_add_user'],$_SESSION['role_permission'])): ?>
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-primary fw-bolder">Add User</h5> 
                    <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 col-sm-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Name</label>
                                <input type="text" class="form-control text-xs" name="name" placeholder="Enter your name" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Email</label>
                                <input type="email" class="form-control text-xs" name="email" placeholder="Enter your name" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Password</label>
                                <input type="text" class="form-control text-xs" placeholder="Enter password" name="password" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="form-group mb-0">
                               <label class="m-0">Role</label>
                               <select class="form-control text-xs" name="role_uuid" required>
                                   <option value="">-- Select Role --</option>
                                   <?php foreach ($roles['data'] as $role) { ?>
                                       <option value="<?php echo $role['role_uuid']; ?>">
                                           <?php echo $role['role_name']; ?>
                                       </option>
                                   <?php } ?>
                               </select>
                           </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Status</label>
                                <select class="form-control text-xs" name="status" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                     
                     
                </div>
                <div class="modal-footer border-0 justify-content-start py-0">
                    <button type="submit" name="add_user" class="btn btn-primary btn-xs">Save</button>
                     
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- DataTables + Buttons + FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script>
$.extend($.fn.dataTable.defaults, {
    language: {
        paginate: {
            previous: '<i class="fa fa-angle-left"></i>',
            next: '<i class="fa fa-angle-right"></i>'
        },
        search: "_INPUT_",
        searchPlaceholder: "Search users..."
    }
});

$(document).ready(function() {
    $('#usersTable').DataTable({
        dom: '<"d-block d-sm-flex justify-content-between mb-3"Bf>rtip',
        buttons: [
            { extend: 'copy', className: 'btn btn-xs btn-outline-default' },
            { extend: 'csv', className: 'btn btn-xs btn-outline-default' },
            { extend: 'excel', className: 'btn btn-xs btn-outline-default' },
            { extend: 'pdf', className: 'btn btn-xs btn-outline-default' },
            { extend: 'print', className: 'btn btn-xs btn-outline-default' }
        ],
        pageLength: 10,
        responsive: true,
        select: true,
        pagingType: "simple_numbers"
    });
});
</script>

<?php require_once('footer.php'); ?>

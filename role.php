<?php
require_once('header.php');

// ================== Add ===================
if (isset($_POST['add_role'])) {
    $role_name = trim($_POST['role_name'] ?? '');
    $role_permissions = $_POST['role_permission'] ?? []; 
    $status = trim($_POST['status'] ?? 1);

    $role_permission = json_encode($role_permissions);

    $response = internal_create_role($_SESSION['user_uuid'],$_SESSION['token'], $role_name, $role_permission, $status);
    alert($response);
}

// ================== Update ===================
if (isset($_POST['update_role'])) {
    $role_uuid = trim($_POST['role_uuid'] ?? '');
    $role_name = trim($_POST['role_name'] ?? '');
    $role_permissions = $_POST['role_permission'] ?? [];
    $status = trim($_POST['status'] ?? 1);

    $role_permission = json_encode($role_permissions);

    $response = internal_update_role($_SESSION['user_uuid'],$_SESSION['token'], $role_uuid, $role_name, $role_permission, $status);
    alert($response);
}

// ================== Page Access Check ===================
if (!has_permission($GLOBALS['permission_view_role'],$_SESSION['role_permission'])) {
   echo "<script>alert('Your do have not permission!'); window.location.href = 'index.php';</script>";   
    exit;
}

$roles = internal_list_roles();
$permissions = internal_list_permissions();
?>

<!-- <style>
.permission-scroll {
    max-height: 200px;
    overflow-y: auto;
    border: 1px solid #dee2e6;
    padding: 10px;
    border-radius: 4px;
}

.dataTables_filter label:before {
    content: "\f002";
    font-family: "Font Awesome 5 Free";
    font-weight: 900;
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #6373e7;
    pointer-events: none;
    z-index: 1;
    font-size: 16px;
}

.dataTables_filter label {
    position: relative;
}
</style> -->

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0 d-block d-sm-flex justify-content-between align-items-center"> 
                    <h4 class="fw-bolder text-black">Role Table</h4>
                    <?php if (has_permission($GLOBALS['permission_view_role'],$_SESSION['role_permission'])): ?>
                        <button type="button" class="btn btn-primary btn-xs" data-bs-toggle="modal"
                            data-bs-target="#addRoleModal">
                            <i class="ni ni-fat-add"></i> Add Role
                        </button>
                    <?php endif; ?>
                </div>

                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-3">
                        <table class="table align-items-center mb-0" id="roleTable">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder sorting sorting_asc">Role Name</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder sorting sorting_asc">Permissions</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder sorting sorting_asc">Status</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder sorting sorting_asc text-center">Actions</th> 
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles['data'] as $info): 
                                    $rolePerms = json_decode($info['role_permission'], true) ?? [];
                                ?>
                                    <tr>
                                        <td><h6 class="mb-0 text-xs"><?= $info['role_name']; ?></h6></td>
                                        <td class="text-wrap text-xs">
                                            <?php
                                            $permNames = [];
                                            foreach ($permissions['data'] as $p) {
                                                if (in_array($p['permission_uuid'], $rolePerms)) {
                                                    $permNames[] = $p['permission_name'];
                                                }
                                            }
                                            echo $permNames ? implode(", ", $permNames) : "No Permissions";
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge text-xs text-<?= $info['status'] ? 'success' : 'danger'; ?>">
                                                <?= $info['status'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if (has_permission($GLOBALS['permission_view_role'],$_SESSION['role_permission'])): ?>
                                                <button type="button" class="btn btn-sm m-0 p-0" data-bs-toggle="modal"
                                                    data-bs-target="#editRoleModal_<?= $info['role_uuid']; ?>" style="box-shadow: unset;">
                                                    <i class="fa-solid fa-pen text-primary text-xs"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- Edit Role Modal -->
                                    <?php if (has_permission($GLOBALS['permission_edit_role'],$_SESSION['role_permission'])): ?>
                                        <div class="modal fade" id="editRoleModal_<?= $info['role_uuid']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header border-0 pb-0">
                                                            <h5 class="modal-title text-primary fw-bolder">Edit Role</h5>
                                                            <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="role_uuid" value="<?= $info['role_uuid']; ?>">

                                                            <div class="row">
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group mb-1">
                                                                        <label class="m-0">Role Name</label>
                                                                        <input type="text" class="form-control" name="role_name"
                                                                            value="<?= $info['role_name']; ?>" required>
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group mb-0">
                                                                        <label class="m-0">Status</label>
                                                                        <select class="form-control" name="status" required>
                                                                            <option value="1" <?= ($info['status'] == 1) ? 'selected' : ''; ?>>Active</option>
                                                                            <option value="0" <?= ($info['status'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Permission Checkboxes -->
                                                            <div class="form-group mt-2">
                                                                <label class="m-0">Permissions</label>
                                                                <div class="row permission-scroll">
                                                                    <?php foreach ($permissions['data'] as $perm): ?>
                                                                        <div class="col-6">
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" type="checkbox"
                                                                                    name="role_permission[]"
                                                                                    value="<?= $perm['permission_uuid']; ?>"
                                                                                    id="edit_perm_<?= $info['role_uuid']; ?>_<?= $perm['permission_uuid']; ?>"
                                                                                    <?= in_array($perm['permission_uuid'], $rolePerms) ? 'checked' : '' ?>>
                                                                                <label class="form-check-label text-xs"
                                                                                    for="edit_perm_<?= $info['role_uuid']; ?>_<?= $perm['permission_uuid']; ?>">
                                                                                    <?= $perm['permission_name']; ?>
                                                                                </label>
                                                                            </div>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>

                                                        </div>
                                                        <div class="modal-footer justify-content-start border-0 py-0">
                                                            <button type="submit" name="update_role" class="btn btn-primary btn-xs">Update</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Role Modal -->
<?php if (has_permission($GLOBALS['permission_create_roles'],$_SESSION['role_permission'])): ?>
    <div class="modal fade" id="addRoleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title text-primary fw-bolder">Add Role</h5>
                        <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-12 col-sm-6">
                                <div class="form-group mb-0">
                                    <label class="m-0">Role Name</label>
                                    <input type="text" class="form-control text-xs" name="role_name" placeholder="Enter role name" required>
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

                        <!-- Permission Checkboxes -->
                        <div class="form-group mt-2">
                            <label class="m-0">Permissions</label>
                            <div class="row permission-scroll">
                                <?php foreach ($permissions['data'] as $perm): ?>
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                name="role_permission[]"
                                                value="<?= $perm['permission_uuid']; ?>"
                                                id="add_perm_<?= $perm['permission_uuid']; ?>">
                                            <label class="form-check-label text-xs"
                                                for="add_perm_<?= $perm['permission_uuid']; ?>">
                                                <?= $perm['permission_name']; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer border-0 py-0 justify-content-start">
                        <button type="submit" name="add_role" class="btn btn-primary btn-xs">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- DataTables + Buttons -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>

<script>
$.extend($.fn.dataTable.defaults, {
    language: {
        paginate: {
            previous: '<i class="fa fa-angle-left"></i>',
            next: '<i class="fa fa-angle-right"></i>'
        }, 
        search: "_INPUT_",
        searchPlaceholder: "Search roles..."
    }
});

$(document).ready(function() {
    $('#roleTable').DataTable({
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

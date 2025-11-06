<?php
require_once('header.php');

// ================== Add ===================
if (isset($_POST['add_permission'])) {
    $permission_cat_uuid = trim($_POST['permission_cat_uuid'] ?? '');
    $permission_name = trim($_POST['permission_name'] ?? '');
    $permission_description = trim($_POST['permission_description'] ?? '');

    $response = internal_create_permission($_SESSION['user_uuid'],$_SESSION['token'], $permission_cat_uuid, $permission_name, $permission_description);
    alert($response);
}

// ================== Update ===================
if (isset($_POST['update_permission'])) {
    $permission_uuid = trim($_POST['permission_uuid'] ?? '');
    $permission_cat_uuid = trim($_POST['permission_cat_uuid'] ?? '');
    $permission_name = trim($_POST['permission_name'] ?? '');
    $permission_description = trim($_POST['permission_description'] ?? '');

    $response = internal_update_permission($_SESSION['user_uuid'],$_SESSION['token'], $permission_uuid, $permission_cat_uuid, $permission_name, $permission_description);
    alert($response);
}


// ================== Page Access Check ===================
if(!has_permission($GLOBALS['permission_view_permission'],$_SESSION['role_permission'])) {
   echo "<script>alert('Your do have not permission!'); window.location.href = 'index.php';</script>";   
    exit;
}


$permissions = internal_list_permissions();
$permission_categories = internal_list_permission_categories();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0 d-block d-sm-flex justify-content-between align-items-center">
                    <h4 class="fw-bolder text-black">Permission Table</h4>
                      <?php if (has_permission($GLOBALS['permission_view_permission'],$_SESSION['role_permission'])): ?>
                    <button type="button" class="btn btn-primary btn-xs" data-bs-toggle="modal" data-bs-target="#addPermissionModal">
                        <i class="ni ni-fat-add"></i> Add Permission
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-3">
                        <table class="table align-items-center mb-0" id="permissionTable">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Permission Name</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Description</th>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Category</th>
                                    <th class="text-primary text-xs font-weight-bolder text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($permissions['data'] as $info) { 
                                    $cat = array_filter($permission_categories['data'], fn($c) => $c['permission_cat_uuid'] == $info['permission_cat_uuid']);
                                    $cat_name = $cat ? array_values($cat)[0]['permission_cat_name'] : "N/A";
                                ?>
                                    <tr>
                                        <td><h6 class="mb-0 text-xs"><?php echo $info['permission_name']; ?></h6></td>
                                        <td><h6 class="mb-0 text-xs"><?php echo $info['permission_description']; ?></h6></td>
                                        <td><h6 class="mb-0 text-xs"><?php echo $cat_name; ?></h6></td>
                                        <td class="text-center">
                                              <?php if (has_permission($GLOBALS['permission_edit_permission'],$_SESSION['role_permission'])): ?>
                                            <button type="button" class="btn btn-sm m-0 p-0" data-bs-toggle="modal" data-bs-target="#editPermissionModal_<?php echo $info['permission_uuid']; ?>"  style="box-shadow: unset;">
                                                <i class="fa-solid fa-pen text-primary text-xs"></i>
                                            </button>
                                             <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- Edit Modal -->
                                      <?php if (has_permission($GLOBALS['permission_edit_permission'],$_SESSION['role_permission'])): ?>
                                    <div class="modal fade" id="editPermissionModal_<?php echo $info['permission_uuid']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title text-primary fw-bolder">Edit Permission</h5>
                                                        <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button> 
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="permission_uuid" value="<?php echo $info['permission_uuid']; ?>">
                                                        <div class="row">
                                                            <div class="col-12 col-sm-6">
                                                                <div class="form-group mb-0">
                                                                    <label>Category</label>
                                                                    <select class="form-control mb-0 text-xs" name="permission_cat_uuid" required>
                                                                        <?php foreach ($permission_categories['data'] as $cat) { ?>
                                                                            <option value="<?php echo $cat['permission_cat_uuid']; ?>" <?php echo ($cat['permission_cat_uuid'] == $info['permission_cat_uuid']) ? 'selected' : ''; ?>>
                                                                                <?php echo $cat['permission_cat_name']; ?>
                                                                            </option>
                                                                        <?php } ?>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-12 col-sm-6">
                                                                <div class="form-group mb-0">
                                                                    <label>Name</label>
                                                                    <input type="text" class="form-control text-xs" name="permission_name" value="<?php echo $info['permission_name']; ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                <div class="form-group mb-0">
                                                                    <label>Description</label>
                                                                    <input type="text" class="form-control text-xs" name="permission_description" value="<?php echo $info['permission_description']; ?>" required>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer py-0 border-0 justify-content-start">
                                                        <button type="submit" name="update_permission" class="btn btn-primary btn-xs">Update</button> 
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Permission Modal -->
   <?php if (has_permission($GLOBALS['permission_add_permission'],$_SESSION['role_permission'])): ?>
<div class="modal fade" id="addPermissionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-primary fw-bolder">Add Permission</h5>
                    <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Category</label>
                                <select class="form-control mb-0 text-xs" name="permission_cat_uuid" required>
                                    <?php foreach ($permission_categories['data'] as $cat) {
                                        echo '<option value="'.$cat['permission_cat_uuid'].'">'.$cat['permission_cat_name'].'</option>';
                                    } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="m-0">Name</label>
                                <input type="text" class="form-control text-xs" placeholder="Enter Permission Name" name="permission_name" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group mb-0">
                                <label class="m-0">Description</label>
                                <input type="text" class="form-control text-xs" placeholder="Enter Permission Description" name="permission_description" required>
                            </div>
                        </div>
                    </div> 
                     
                </div>
                <div class="modal-footer py-0 border-0 justify-content-start">
                    <button type="submit" name="add_permission" class="btn btn-primary btn-xs">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- DataTables + FontAwesome -->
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
        searchPlaceholder: "Search permissions..."
    }
});

$(document).ready(function() {
    $('#permissionTable').DataTable({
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

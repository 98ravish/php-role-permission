<?php
require_once('header.php');

// ================== Add ===================
if (isset($_POST['add_permission_category'])) {
    $permission_cat_name = trim($_POST['permission_cat_name'] ?? '');
    $response = internal_create_permission_category($_SESSION['user_uuid'],$_SESSION['token'], $permission_cat_name);
    alert($response);
}

// ================== Update ===================
if (isset($_POST['update_permission_category'])) {
    $permission_cat_uuid = trim($_POST['permission_cat_uuid'] ?? '');
    $permission_cat_name = trim($_POST['permission_cat_name'] ?? '');
    $response = internal_update_permission_category($_SESSION['user_uuid'],$_SESSION['token'], $permission_cat_uuid, $permission_cat_name);
    alert($response);
}

// ================== Page Access Check ===================

if(!has_permission($GLOBALS['permission_view_permission_category'],$_SESSION['role_permission'])) {
   echo "<script>alert('Your do have not permission!'); window.location.href = 'index.php';</script>";   
    exit;
}



$permission_categories = internal_list_permission_categories();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0 d-block d-sm-flex justify-content-between align-items-center">
                    <h4 class="fw-bolder text-black">Permission Category Table</h4>
                     <?php if(has_permission($GLOBALS['permission_view_permission_category'],$_SESSION['role_permission'])): ?>
                    <button type="button" class="btn btn-primary btn-xs" data-bs-toggle="modal" data-bs-target="#addPermissionCategoryModal">
                        <i class="ni ni-fat-add"></i> Add Category
                    </button>
                      <?php endif; ?>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-3">
                        <table class="table align-items-center mb-0" id="permissionCategoryTable">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-primary text-xs font-weight-bolder">Category Name</th> 
                                    <th class="text-primary text-center text-xs font-weight-bolder">Actions</th>
                                </tr>
                            </thead>
                           <tbody>
    <?php foreach ($permission_categories['data'] as $info) { ?>
        <tr>
            <td>
                <h6 class="mb-0 text-xs"><?php echo $info['permission_cat_name']; ?></h6>
            </td>
            <td class="text-center">
                <?php if (has_permission($GLOBALS['permission_edit_permission_category'], $_SESSION['role_permission'])): ?>
                    <button type="button" 
                            class="btn btn-sm m-0 p-0" 
                            data-bs-toggle="modal" 
                            data-bs-target="#editPermissionCategoryModal_<?php echo $info['permission_cat_uuid']; ?>" 
                            style="box-shadow: unset;">
                        <i class="fa-solid fa-pen text-primary text-xs"></i>
                    </button>
                <?php endif; ?>
            </td>
        </tr>

        <!-- Edit Modal -->
        <?php if (has_permission($GLOBALS['permission_edit_permission_category'], $_SESSION['role_permission'])): ?>
            <div class="modal fade" id="editPermissionCategoryModal_<?php echo $info['permission_cat_uuid']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="">
                            <div class="modal-header pb-0 border-0">
                                <h5 class="modal-title text-primary fw-bolder">Edit Permission Category</h5>
                                <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button> 
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="permission_cat_uuid" value="<?php echo $info['permission_cat_uuid']; ?>">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group mb-0">
                                            <label class="m-0">Category Name</label>
                                            <input type="text" 
                                                   class="form-control text-xs" 
                                                   placeholder="Enter Category Name" 
                                                   name="permission_cat_name" 
                                                   value="<?php echo $info['permission_cat_name']; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer py-0 justify-content-start border-0">
                                <button type="submit" name="update_permission_category" class="btn btn-primary btn-xs">Update</button> 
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

<!-- Add Permission Category Modal -->
 <?php if (has_permission($GLOBALS['permission_add_permission_category'],$_SESSION['role_permission'])): ?>
<div class="modal fade" id="addPermissionCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-primary fw-bolder">Add Permission Category</h5>
                    <button type="button" class="btn-close bg-secondary rounded-circle" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group mb-0">
                                <label class="m-0">Category Name</label>
                                <input type="text" class="form-control text-xs" placeholder="Enter Category Name" name="permission_cat_name" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-0 border-0 justify-content-start">
                    <button type="submit" name="add_permission_category" class="btn btn-primary btn-xs">Save</button> 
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
        searchPlaceholder: "Search categories..."
    }
});

$(document).ready(function() {
    $('#permissionCategoryTable').DataTable({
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

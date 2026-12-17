<?php require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Settings</h4>
                    <h6>Manage your settings on portal</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-xl-12">

                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px; border-radius: 0px;">
                        <div class="sidebar-inner slimscroll">
                            <div id="sidebar-menu5" class="sidebar-menu">
                                <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                                <ul>
                                    <?php foreach (Menu::getSettingsMenu() as $menu): ?>
                                        <li class="submenu" style="margin-bottom: 2px;">
                                            <a href="javascript:void(0);">
                                                <i data-feather="<?= $menu['icon']; ?>"></i>
                                                <span><?= $menu['label']; ?></span>
                                                <span class="menu-arrow"></span>
                                            </a>
                                            <?php if (!empty($menu['sub_menu'])): ?>
                                                <ul>
                                                    <?php foreach ($menu['sub_menu'] as $sub): ?>
                                                        <li><a href="<?= $sub['url']; ?>"><?= $sub['label']; ?></a></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card flex-fill mb-0 w-50" style="border-radius: 0px;">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h4>Custom Fields</h4>
                            <div class="page-btn">
                                <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-custom-field"><i class="ti ti-circle-plus me-1"></i>Add New Field</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table border">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Module</th>
                                            <th>Label</th>
                                            <th>Type</th>
                                            <th>Default Value</th>
                                            <th>Required/Disable</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>
                                                <h6>Product</h6>
                                            </td>
                                            <td>
                                                Weight
                                            </td>
                                            <td>
                                                Number						
                                            </td>
                                            <td>0</td>
                                            <td>Required</td>
                                            <td>
                                                <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                                    <i class="ti ti-point-filled me-1"></i>Active
                                                </span>
                                            </td>
                                            <td class="action-table-data">
                                                <div class="edit-delete-action">
                                                    <a class="me-2 p-2" href="#" data-bs-toggle="modal" data-bs-target="#edit-custom-field">
                                                        <i data-feather="edit" class="feather-edit"></i>
                                                    </a>
                                                    <a class="p-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#delete-modal">
                                                        <i data-feather="trash-2" class="feather-trash-2"></i>
                                                    </a>
                                                </div>

                                            </td>
                                        </tr>	
                                        <tr>
                                            <td>
                                                <h6>Customer</h6>
                                            </td>
                                            <td>
                                                Type
                                            </td>
                                            <td>
                                                Select						
                                            </td>
                                            <td>Regular</td>
                                            <td>Required</td>
                                            <td>
                                                <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                                    <i class="ti ti-point-filled me-1"></i>Active
                                                </span>
                                            </td>
                                            <td class="action-table-data">
                                                <div class="edit-delete-action">
                                                    <a class="me-2 p-2" href="#" data-bs-toggle="modal" data-bs-target="#edit-custom-field">
                                                        <i data-feather="edit" class="feather-edit"></i>
                                                    </a>
                                                    <a class="p-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#delete-modal">
                                                        <i data-feather="trash-2" class="feather-trash-2"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>																		
                                        <tr>
                                            <td>
                                                <h6>Supplier</h6>
                                            </td>
                                            <td>
                                                Type
                                            </td>
                                            <td>
                                                Select						
                                            </td>
                                            <td>-</td>
                                            <td>Required</td>
                                            <td>
                                                <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                                    <i class="ti ti-point-filled me-1"></i>Active
                                                </span>
                                            </td>
                                            <td class="action-table-data">
                                                <div class="edit-delete-action">
                                                    <a class="me-2 p-2" href="#" data-bs-toggle="modal" data-bs-target="#edit-custom-field">
                                                        <i data-feather="edit" class="feather-edit"></i>
                                                    </a>
                                                    <a class="p-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#delete-modal">
                                                        <i data-feather="trash-2" class="feather-trash-2"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>																		
                                        <tr>
                                            <td>
                                                <h6>Biller</h6>
                                            </td>
                                            <td>
                                                Type
                                            </td>
                                            <td>
                                                Select						
                                            </td>
                                            <td>Utility</td>
                                            <td>Required</td>
                                            <td>
                                                <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                                    <i class="ti ti-point-filled me-1"></i>Active
                                                </span>
                                            </td>
                                            <td class="action-table-data">
                                                <div class="edit-delete-action">
                                                    <a class="me-2 p-2" href="#" data-bs-toggle="modal" data-bs-target="#edit-custom-field">
                                                        <i data-feather="edit" class="feather-edit"></i>
                                                    </a>
                                                    <a class="p-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#delete-modal">
                                                        <i data-feather="trash-2" class="feather-trash-2"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>																		
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>

</div>


<div class="modal fade" id="add-custom-field">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="page-title">
                    <h4>Add Signature</h4>
                </div>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="signatures.html">
                <div class="modal-body">
                    <div class="row new-employee-field">
                        <div class="col-lg-12">
                            <div class="profile-pic-upload">
                                <div class="profile-pic me-3">
                                    <span><i data-feather="plus-circle"></i>Add Image</span>
                                </div>
                                <div class="mb-0">
                                    <div class="image-upload mb-0">
                                        <input type="file">
                                        <div class="image-uploads">
                                            <h4>Upload Image</h4>
                                        </div>
                                    </div>
                                    <p class="mt-2">Image format should be png and jpg</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="mb-3">
                                <div class="custom-control custom-checkbox">
                                    <label class="checkboxs ps-4 mb-0 pb-0 line-height-1">
                                        <input type="checkbox" class="form-control">
                                        <span class="checkmarks"></span>Mark as Default
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="mb-3">
                                <label class="form-label">Signature Name<span> *</span></label>
                                <input type="text" class="form-control">
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                <span class="status-label">Status</span>
                                <input type="checkbox" id="user2" class="check" checked="">
                                <label for="user2" class="checktoggle"></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Signature</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

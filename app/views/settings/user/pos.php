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
                        <form action="pos-settings.html">
                            <div class="card-header">
                                <h4>POS Settings</h4>
                            </div>
                            <div class="card-body">
                                <div class="localization-info">
                                    <div class="row align-items-center">
                                        <div class="col-sm-4">
                                            <div class="setting-info">
                                                <h6>POS Printer</h6>
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="localization-select">
                                                <select class="select">
                                                    <option>A4</option>
                                                    <option>A4</option>
                                                    <option>A4</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>	
                                    <div class="row align-items-center">
                                        <div class="col-sm-4">
                                            <div class="setting-info">
                                                <h6>Payment Method</h6>
                                            </div>
                                        </div>
                                        <div class="col-sm-8">
                                            <div class="localization-select pos-payment-method d-flex align-items-center mb-0 w-100">
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>COD
                                                    </label>
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>Cheque
                                                    </label>
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>Card
                                                    </label>
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>Paypal
                                                    </label>
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>Bank Transfer
                                                    </label>
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <label class="checkboxs mb-0 pb-0 line-height-1">
                                                        <input type="checkbox">
                                                        <span class="checkmarks"></span>Cash
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>	
                                    <div class="row align-items-center">
                                        <div class="col-sm-4">
                                            <div class="setting-info">
                                                <h6>Enable Sound Effect </h6>
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="localization-select d-flex align-items-center">
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center me-3">
                                                    <input type="checkbox" id="user4" class="check" checked>
                                                    <label for="user4" class="checktoggle"></label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>									
                                </div>
                                <div class="d-flex align-items-center justify-content-end">
                                    <button type="button" class="btn btn-cancel me-2" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-submit">Save Changes</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>

</div>
<?php require view_path . "/global/footer.php"; ?>

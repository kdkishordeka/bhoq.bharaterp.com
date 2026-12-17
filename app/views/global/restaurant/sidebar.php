<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo active">
        <a href="/" class="logo logo-normal">
            <img src="/assets/img/logo.png" alt="Img">
        </a>
        <a href="index.html" class="logo logo-white">
            <img src="/assets/img/logo-white.svg" alt="Img">
        </a>
        <a href="index.html" class="logo-small">
            <img src="/assets/img/logo-small.png" alt="Img">
        </a>
        <a id="toggle_btn" href="javascript:void(0);">
            <i data-feather="chevrons-left" class="feather-16"></i>
        </a>
    </div>
    <!-- /Logo -->
    <div class="sidebar-inner slimscroll">
        <div id="sidebar-menu" class="sidebar-menu">
            <ul>
                <li class="submenu-open">
                    <ul>
                        <li><a href="/"<?= !empty($isOperationsDashboard) ? ' class="active" aria-current="page"' : '' ?>><i class="ti ti-layout-dashboard fs-16 me-2" aria-hidden="true"></i><span>Dashboard</span></a></li>
                        <?php $hotelMenu = Module::getStatus(Module::ROOM_BOOKING) ? Menu::getHotelManagement() : []; ?>
                        <?php if ($hotelMenu) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-package fs-16 me-2"></i><span>Booking</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach ($hotelMenu as $item) { ?>
                                        <li><a href="<?= $item["url"] ?>"><?= $item["label"] ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>
                        <?php } ?>
                        <li class="submenu">
                            <a href="javascript:void(0);" class="subdrop active"><i class="ti ti-package fs-16 me-2"></i><span>RMS Order</span><span class="menu-arrow"></span></a>
                            <ul>
                                <?php foreach (Menu::getTableOrder() as $i) { ?>
                                    <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                                <?php } ?>
                            </ul>
                        </li>
                        <?php if (Module::getStatus(Module::INVENTORY)) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-package fs-16 me-2"></i><span>Inventory</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach (Menu::getInventoryMenu() as $i) { ?>
                                        <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>
                        <?php } ?>
                        <?php if (Module::getStatus(Module::SALES)) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-shopping-bag fs-16 me-2"></i><span>Sale</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach (Menu::getSale() as $i) { ?>
                                        <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>
                        <?php } ?>
                        <?php if (Module::getStatus(Module::PURCHASE)) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-shopping-cart fs-16 me-2"></i><span>Purchase</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach (Menu::getPurchase() as $i) { ?>
                                        <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>
                        <?php } ?>
                        <?php if (Module::getStatus(Module::ACCOUNTING)) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-book fs-16 me-2"></i><span>Ledger</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach (Menu::getLedger() as $menu) { ?>
                                        <li class="submenu">
                                            <a href="javascript:void(0);">
                                                <span><?= $menu['label'] ?></span>
                                                <?php if (isset($menu['sub_menu'])) { ?>
                                                    <span class="menu-arrow"></span>
                                                <?php } ?>
                                            </a>
                                            <?php if (isset($menu['sub_menu'])) { ?>
                                                <ul>
                                                    <?php foreach ($menu['sub_menu'] as $subMenu) { ?>
                                                        <li>
                                                            <a href="<?= $subMenu['url'] ?>">
                                                                <?= $subMenu['label'] ?>
                                                            </a>
                                                        </li>
                                                    <?php } ?>
                                                </ul>
                                            <?php } ?>
                                        </li>
                                    <?php } ?>
                                </ul>
                            </li>
                            <li class="submenu">
                                <a href="javascript:void(0);"><i class="ti ti-calculator fs-16 me-2"></i><span>Accounts</span><span class="menu-arrow"></span></a>
                                <ul>
                                    <?php foreach (Menu::getAccounts() as $i) { ?>
                                        <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
                <li class="submenu-open">
                    <h6 class="submenu-hdr">Reports</h6>
                    <ul>
                        <?php foreach (Menu::reports_menu as $menu) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);" class="<?= isset($menu['active']) && $menu['active'] ? 'subdrop active' : '' ?>">
                                    <i data-feather="<?= $menu['icon'] ?>"></i>
                                    <span><?= $menu['label'] ?></span>
                                    <?php if (isset($menu['sub_menu'])) { ?>
                                        <span class="menu-arrow"></span>
                                    <?php } ?>
                                </a>
                                <?php if (isset($menu['sub_menu'])) { ?>
                                    <ul>
                                        <?php foreach ($menu['sub_menu'] as $subMenu) { ?>
                                            <li>
                                                <a href="<?= $subMenu['url'] ?>" class="<?= isset($subMenu['active']) && $subMenu['active'] ? 'active' : '' ?>">
                                                    <?= $subMenu['label'] ?>
                                                </a>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                <?php } ?>
                            </li>
                        <?php } ?>
                    </ul>
                </li>
                <?php if (Session::admin_access()) { ?>
                    <li class="submenu-open">
                        <h6 class="submenu-hdr">Settings</h6>
                        <ul>
                            <?php foreach (Menu::getSettingsMenu() as $menu) { ?>
                                <li class="submenu">
                                    <a href="javascript:void(0);" class="<?= isset($menu['active']) && $menu['active'] ? 'subdrop active' : '' ?>">
                                        <i data-feather="<?= $menu['icon'] ?>"></i>
                                        <span><?= $menu['label'] ?></span>
                                        <?php if (isset($menu['sub_menu'])) { ?>
                                            <span class="menu-arrow"></span>
                                        <?php } ?>
                                    </a>
                                    <?php if (isset($menu['sub_menu'])) { ?>
                                        <ul>
                                            <?php foreach ($menu['sub_menu'] as $subMenu) { ?>
                                                <li>
                                                    <a href="<?= $subMenu['url'] ?>" class="<?= isset($subMenu['active']) && $subMenu['active'] ? 'active' : '' ?>">
                                                        <?= $subMenu['label'] ?>
                                                    </a>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    <?php } ?>
                                </li>
                            <?php } ?>
                            <li>
                                <a href="/user/signout"><i class="ti ti-logout fs-16 me-2"></i><span>Logout</span> </a>
                            </li>
                        </ul>
                    </li>
                <?php } ?>

            </ul>
        </div>
    </div>
</div>
<!-- /Sidebar -->

<!-- Horizontal Sidebar -->
<div class="sidebar sidebar-horizontal" id="horizontal-menu">
    <div id="sidebar-menu-3" class="sidebar-menu">
        <div class="main-menu">
            <ul class="nav-menu"> 
                <li><a href="/"<?= !empty($isOperationsDashboard) ? ' class="active" aria-current="page"' : '' ?>><span>Dashboard</span></a></li>
                <?php $hotelMenu = Module::getStatus(Module::ROOM_BOOKING) ? Menu::getHotelManagement() : []; ?>
                <?php if ($hotelMenu) { ?>
                    <li class="submenu">
                        <a href="javascript:void(0);"><span>Booking</span> <span class="menu-arrow"></span></a>
                        <ul>
                            <?php foreach ($hotelMenu as $item) { ?>
                                <li><a href="<?= $item["url"] ?>"><?= $item["label"] ?></a></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
                <li class="submenu">
                    <a href="javascript:void(0);"><span> RMS Order
                        </span> <span class="menu-arrow"></span></a>
                    <ul>
                        <?php foreach (Menu::getTableOrder() as $i) { ?>
                            <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                        <?php } ?>
                    </ul>
                </li>
                <?php if (Module::getStatus(Module::INVENTORY)) { ?>
                    <li class="submenu">
                        <a href="javascript:void(0);"><span> Inventory
                            </span> <span class="menu-arrow"></span></a>
                        <ul>
                            <?php foreach (Menu::getInventoryMenu() as $i) { ?>
                                <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
                <?php if (Module::getStatus(Module::SALES)) { ?>
                    <li class="submenu">
                        <a href="javascript:void(0);"><span> Sale
                            </span> <span class="menu-arrow"></span></a>
                        <ul>
                            <?php foreach (Menu::getSale() as $i) { ?>
                                <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
                <?php if (Module::getStatus(Module::PURCHASE)) { ?>

                    <li class="submenu">
                        <a href="javascript:void(0);"><span> Purchase
                            </span> <span class="menu-arrow"></span></a>
                        <ul>
                            <?php foreach (Menu::getPurchase() as $i) { ?>
                                <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
                <li class="submenu">
                    <a href="javascript:void(0);"><span> Reports
                        </span> <span class="menu-arrow"></span></a>
                    <ul>
                        <?php foreach (Menu::reports_menu as $menu) { ?>
                            <li class="submenu">
                                <a href="javascript:void(0);" class="<?= isset($menu['active']) && $menu['active'] ? 'subdrop active' : '' ?>">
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
                <?php if (Module::getStatus(Module::ACCOUNTING)) { ?>
                    <li class="submenu">
                        <a href="javascript:void(0);"><span> Ledger
                            </span> <span class="menu-arrow"></span></a>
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
                        <a href="javascript:void(0);"><span> Accounts
                            </span> <span class="menu-arrow"></span></a>
                        <ul>
                            <?php foreach (Menu::getAccounts() as $i) { ?>
                                <li><a href="<?= $i["url"] ?>"><?= $i["label"] ?></a></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
                <?php if (Session::admin_access()) { ?>
                    <li class="submenu">
                        <a href="javascript:void(0);"><span>Settings</span><span class="menu-arrow"></span></a>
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
                                <a href="/user/signout"><span>Logout</span> </a>
                            </li>
                        </ul>
                    </li>                    
                <?php } ?>
            </ul>
        </div>
    </div>
</div>
<!-- /Horizontal Sidebar -->

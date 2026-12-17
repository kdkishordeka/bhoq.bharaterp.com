</div>
<!-- /Main Wrapper -->
<!-- jQuery -->
<script src="/assets/js/jquery-3.7.1.min.js"></script>
<!-- Feather Icon JS -->
<script src="/assets/js/feather.min.js"></script>
<!-- Slimscroll JS -->
<script src="/assets/js/jquery.slimscroll.min.js"></script>
<!-- Bootstrap Core JS -->
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<!-- Datatable JS -->
<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>

<!-- Sweetalert 2 -->
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalerts.min.js"></script>
<!-- ApexChart JS -->
<script src="/assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="/assets/plugins/apexchart/chart-data.js"></script>
<!-- Chart JS -->
<script src="/assets/plugins/chartjs/chart.min.js"></script>
<script src="/assets/plugins/chartjs/chart-data.js"></script>
<!-- Daterangepikcer JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/plugins/daterangepicker/daterangepicker.js"></script>
<!-- Select2 JS -->
<script src="/assets/plugins/select2/js/select2.min.js"></script>
<!-- Summernote JS -->
<script src="/assets/plugins/summernote/summernote-bs4.min.js"></script>
<!-- Datetimepicker JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/js/bootstrap-datetimepicker.min.js"></script>
<!-- Bootstrap Tagsinput JS -->
<script src="/assets/plugins/bootstrap-tagsinput/bootstrap-tagsinput.js"></script>
<!-- Color Picker JS -->
<script src="/assets/plugins/@simonwep/pickr/pickr.es5.min.js"></script>



<!-- Fullcalendar JS -->
<script src="/assets/plugins/fullcalendar/index.global.min.js"></script>
<script src="/assets/plugins/fullcalendar/calendar-data.js"></script>

<!-- toastr JS -->
<script src="/assets/js/toastr.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.22/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/theia-sticky-sidebar@1.7.0/dist/theia-sticky-sidebar.min.js"></script>
<!-- Custom JS -->
<script src="/assets/js/selectize.min.js"></script>
<script src="/assets/js/theme-colorpicker.js"></script>
<script src="/assets/js/script.js"></script>
<script src="/assets/js/command-bar.js"></script>
<!-- Native Thermal Printer Engine -->
<script src="/assets/js/printer/EscPosBuilder.js?v=3.6"></script>
<script src="/assets/js/printer/drivers/WebSerialDriver.js?v=2.4"></script>
<script src="/assets/js/printer/drivers/AndroidIntentDriver.js?v=2.4"></script>
<script src="/assets/js/printer/drivers/LocalAgentDriver.js?v=3.5"></script>
<script src="/assets/js/printer/drivers/NetworkSocketDriver.js?v=2.4"></script>
<script src="/assets/js/printer/NativePrinter.js?v=3.9"></script>
<?php if (Session::is_login()) { ?>
    <?php
    if (!Session::isCompanySubscriptionValid()) {
        $validTillRaw = Session::getCompanyValidTill();
        $validTillDisplay = "N/A";
        if ($validTillRaw > 0) {
            $validTillSec = $validTillRaw > 32503680000 ? $validTillRaw / 1000 : $validTillRaw;
            $validTillDisplay = date("d M Y", $validTillSec);
        }
        ?>
        <!-- Subscription Expired Modal -->
        <div class="modal fade" id="subscriptionExpiredModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="subscriptionExpiredLabel" aria-hidden="true" style="z-index: 10999;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title text-white" id="subscriptionExpiredLabel">
                            <i class="ti ti-alert-triangle me-2"></i> Subscription Expired
                        </h5>
                    </div>
                    <div class="modal-body text-center p-4">
                        <div class="mb-3">
                            <span class="avatar avatar-xl rounded-circle text-danger d-inline-flex align-items-center justify-content-center m-auto" style="width: 70px; height: 70px; background-color: rgba(220, 53, 69, 0.1);">
                                <i class="ti ti-calendar-off text-danger" style="font-size: 36px;"></i>
                            </span>
                        </div>
                        <h4 class="fw-bold mb-2">Company Subscription Required</h4>
                        <p class="text-muted mb-1">
                            Your company subscription expired on <strong><?= $validTillDisplay ?></strong>.
                        </p>
                        <p class="text-muted mb-3">
                            Please renew or upgrade your plan to continue accessing features.
                        </p>
                        <div class="p-3 bg-light rounded text-start border">
                            <div class="fw-bold mb-2 text-dark"><i class="ti ti-headset me-1 text-danger"></i> Support & Assistance:</div>
                            <div class="d-flex align-items-center mb-1 text-dark small">
                                <i class="ti ti-phone me-2 text-danger"></i>
                                <a href="tel:+917636969184" class="text-dark text-decoration-none me-3">+91 7636969184</a>
                                <a href="tel:+916002041462" class="text-dark text-decoration-none">+91 6002041462</a>
                            </div>
                            <div class="d-flex align-items-center text-dark small">
                                <i class="ti ti-mail me-2 text-danger"></i>
                                <a href="mailto:info@bharaterp.com" class="text-dark text-decoration-none">info@bharaterp.com</a>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-top-0 pt-0 pb-4">
                        <a href="https://bharaterp.com/bharaterp_pricing.html" target="_blank" class="btn btn-danger btn-lg px-4 me-2">
                            <i class="ti ti-credit-card me-1"></i> Upgrade / Renew Subscription
                        </a>
                        <a href="/user/signout" class="btn btn-light btn-lg px-3">
                            <i class="ti ti-logout me-1"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                var subModalEl = document.getElementById("subscriptionExpiredModal");
                if (subModalEl && typeof bootstrap !== "undefined") {
                    var subModal = new bootstrap.Modal(subModalEl, {
                        backdrop: 'static',
                        keyboard: false
                    });
                    subModal.show();
                }
            });
        </script>
    <?php } ?>

    <script>
        $(document).on('click', '.godown-switcher-item', function (e) {
            e.preventDefault();
            var gid = $(this).data('id');
            if (gid) {
                var $item = $(this);
                $item.css('opacity', '0.6').css('pointer-events', 'none');
                $.ajax({
                    url: '/api/inventory/switch_active_godown',
                    type: 'POST',
                    data: {GODOWN_ID: gid},
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': `<?= Session::getCompanyId() ?>`,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: function (resp) {
                        location.reload();
                    },
                    error: function () {
                        location.reload();
                    }
                });
            }
        });

        $(document).on('keyup', '.godown-search-box', function (e) {
            e.stopPropagation();
            var q = $(this).val().toLowerCase().trim();
            var $items = $(this).closest('.godown-switcher-dropdown').find('.godown-switcher-item');
            $items.each(function () {
                var txt = $(this).find('.godown-name').text().toLowerCase();
                $(this).toggle(txt.indexOf(q) > -1);
            });
        });

        $(document).on('click', '.godown-search-box', function (e) {
            e.stopPropagation();
        });
    </script>
<?php } ?>
</body>
</html>

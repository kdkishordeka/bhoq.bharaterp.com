<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Meta Tags -->
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Free GST Billing & Accounting Software for small businesses. Billing Software. Accounting Software. GST & more. Download Now. Learn More">
        <meta name="keywords" content="free billing software, best gst accounting software, billing software, gST billing software, billing software for gst, billing software with gst, gst bill software, software for gst billing, gst billing software free download, gst billing software free, free gst billing software, billing software free, gst billing">
        <meta name="author" content="OPENLOGIC">
        <meta name="robots" content="index, follow">
        <title>Best Accounting Software for Small Businesses | <?=app_name?></title>
        <!-- Favicon -->
        <link rel="shortcut icon" type="image/x-icon" href="/assets/img/favicon.png">
        <!-- Apple Touch Icon -->
        <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
        <!-- Bootstrap CSS -->
        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
        <!-- Fontawesome CSS -->
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/fontawesome.min.css">
        <link rel="stylesheet" href="/assets/plugins/fontawesome/css/all.min.css">
        <!-- toastr CSS -->
        <link rel="stylesheet" href="/assets/css/toastr.min.css">
        <!-- Tabler Icon CSS -->
        <link rel="stylesheet" href="/assets/plugins/tabler-icons/tabler-icons.css">
        <!-- Animate CSS -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
        <!-- Main CSS -->
        <link rel="stylesheet" href="/assets/css/style.css">
        <style>
            /* Custom Progress Bar Styles */
            .progress {
                height: 12px;
                border-radius: 10px;
                background-color: #f0f0f0;
                box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
                overflow: visible;
                margin-bottom: 1.5rem;
            }

            .progress-bar {
                border-radius: 10px;
                background: linear-gradient(90deg, #4e54c8, #8f94fb);
                position: relative;
                transition: width 0.6s ease, background-color 0.3s;
                box-shadow: 0 2px 10px rgba(78, 84, 200, 0.3);
                overflow: hidden;
            }

            .progress-bar::after {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0) 0%,
                    rgba(255, 255, 255, 0.3) 50%,
                    rgba(255, 255, 255, 0) 100%
                    );
                animation: shimmer 2s infinite;
            }

            @keyframes shimmer {
                0% { transform: translateX(-100%); }
                100% { transform: translateX(100%); }
            }

            /* Status Message Styles */
            .status-message {
                font-size: 14px;
                margin-top: 10px;
                color: #555;
                min-height: 20px;
                transition: all 0.3s ease;
            }

            .status-message.success {
                color: #28a745;
            }

            .status-message.error {
                color: #dc3545;
            }

            /* Card Animation */
            .authent-content {
                animation: fadeInUp 0.5s ease-out;
            }

            /* Button Pulse Animation */
            .btn-pulse {
                animation: pulse 2s infinite;
            }

            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
                100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
            }

            /* Enhanced Loader */
            .whirly-loader {
                border: 4px solid rgba(255, 255, 255, 0.3);
                border-radius: 50%;
                border-top: 4px solid #4e54c8;
                width: 40px;
                height: 40px;
                animation: spin 1s linear infinite;
                margin: 0 auto;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            /* Progress Details */
            .progress-details {
                display: flex;
                justify-content: space-between;
                margin-bottom: 5px;
                font-size: 13px;
                color: #666;
            }

            /* Checkmark Animation */
            .checkmark {
                width: 30px;
                height: 30px;
                border-radius: 50%;
                display: block;
                stroke-width: 2;
                stroke: #fff;
                stroke-miterlimit: 10;
                margin: 0 auto;
                box-shadow: inset 0 0 0 #4e54c8;
                animation: fill .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both;
            }

            .checkmark__circle {
                stroke-dasharray: 166;
                stroke-dashoffset: 166;
                stroke-width: 2;
                stroke-miterlimit: 10;
                stroke: #4e54c8;
                fill: none;
                animation: stroke .6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
            }

            .checkmark__check {
                transform-origin: 50% 50%;
                stroke-dasharray: 48;
                stroke-dashoffset: 48;
                animation: stroke .3s cubic-bezier(0.65, 0, 0.45, 1) .8s forwards;
            }

            @keyframes stroke {
                100% { stroke-dashoffset: 0; }
            }

            @keyframes scale {
                0%, 100% { transform: none; }
                50% { transform: scale3d(1.1, 1.1, 1); }
            }

            @keyframes fill {
                100% { box-shadow: inset 0 0 0 100px #4e54c8; }
            }

            /* Alert container */
            #alert-container {
                position: fixed;
                top: 20px;
                right: 20px;
                width: 350px;
                z-index: 9999;
            }
        </style>
    </head>
    <body class="account-page">
        <div id="global-loader">
            <div class="whirly-loader"></div>
        </div>

        <!-- Alert container -->
        <div id="alert-container"></div>

        <!-- Main Wrapper -->
        <div class="main-wrapper">
            <div class="account-content">
                <div class="login-wrapper forgot-pass-wrap bg-img">
                    <div class="login-content authent-content">
                        <div class="card flex-fill">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div class="d-inline-flex align-items-center">
                                    <span class="title-icon bg-soft-danger fs-16 me-2"><i class="ti ti-database"></i></span>
                                    <h5 class="card-title mb-0">Database &amp; RMS Setup Progress</h5>
                                </div>								
                            </div>
                            <div class="card-body">
                                <div class="progress-details">
                                    <span id="progressText">Initializing database setup...</span>
                                    <span id="progressPercent">0%</span>
                                </div>
                                <div class="progress mb-3">
                                    <div id="progressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div id="statusMessage" class="status-message">Checking database requirements...</div>
                                <div id="currentOperation" class="status-message text-muted small"></div>
                                <div id="successIndicator" class="text-center mt-3 d-none">
                                    <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                                    <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                                    <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                                    </svg>
                                    <h5 class="mt-3 text-success">Database Ready!</h5>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button class="btn btn-primary d-none animate__animated animate__fadeIn" id="next">Continue <i class="fas fa-arrow-right ms-2"></i></button>
                                <button class="btn btn-success d-none btn-pulse" id="retry">Retry <i class="fas fa-sync-alt ms-2"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Main Wrapper -->
        <!-- jQuery -->
        <script src="/assets/js/jquery-3.7.1.min.js"></script>
        <!-- Feather Icon JS -->
        <script src="/assets/js/feather.min.js"></script>
        <!-- Bootstrap Core JS -->
        <script src="/assets/js/bootstrap.bundle.min.js"></script>
        <!-- toastr JS -->
        <script src="/assets/js/toastr.min.js"></script>
        <!-- Custom JS -->
        <script src="/assets/js/script.js"></script>

        <script>
            $(document).ready(() => {
                // Hide global loader after page is loaded
                setTimeout(() => {
                    $('#global-loader').fadeOut();
                }, 500);

                // Start the unified migration process immediately
                startMigration();
            });

            const startMigration = async () => {
                updateCurrentOperation('Initializing database setup...');
                updateProgressBar(0);

                try {
                    const response = await fetch('/api/database_migrator/database_upgrade', {
                        method: 'GET',
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': '<?= Session::getCompanyId() ?>',
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        }
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    const reader = response.body.getReader();
                    const decoder = new TextDecoder();
                    let partialData = '';

                    while (true) {
                        const {done, value} = await reader.read();
                        if (done)
                            break;

                        const chunk = decoder.decode(value, {stream: true});
                        partialData += chunk;

                        const lines = partialData.split('\n\n');
                        partialData = lines.pop();

                        for (const line of lines) {
                            if (line.trim().startsWith('data: ')) {
                                const jsonStr = line.trim().substring(6);
                                try {
                                    const json = JSON.parse(jsonStr);

                                    if (json.SUCCESS === -1) {
                                        updateStatusMessage('Unauthorized: Session invalid', 'error');
                                        $('#progressBar').css('background', '#dc3545');
                                        showRetryButton();
                                        await reader.cancel();
                                        return;
                                    }

                                    if (json.MESSAGE) {
                                        updateCurrentOperation(json.MESSAGE);
                                        if (json.PROGRESS !== undefined) {
                                            updateProgressBar(json.PROGRESS);
                                        }
                                    }

                                    if (json.DONE) {
                                        updateStatusMessage('Database setup completed successfully!', 'success');
                                        updateProgressBar(100);
                                        $('#successIndicator').removeClass('d-none').addClass('animate__animated animate__fadeIn');

                                        // Show finish button that redirects
                                        showFinishButton();

                                        await reader.cancel();
                                        return;
                                    }
                                } catch (e) {
                                    console.error("Error parsing stream data:", e);
                                }
                            }
                        }
                    }
                } catch (error) {
                    console.error('Migration failed:', error);
                    updateStatusMessage('Database setup failed or disconnected', 'error');
                    $('#progressBar').css('background', '#dc3545');
                    showRetryButton();
                }
            };

            // UI Update Functions
            const updateProgressBar = (progress) => {
                progress = Math.min(100, Math.max(0, Math.round(progress)));
                $('#progressBar').css('width', progress + '%').attr('aria-valuenow', progress);
                $('#progressPercent').text(progress + '%');

                if (progress === 100) {
                    $('#progressBar').css('background', 'linear-gradient(90deg, #28a745, #5cb85c)');
                }
            };

            const updateStatusMessage = (message, type = '') => {
                const statusElement = $('#statusMessage');
                statusElement.text(message).removeClass('status-message success error');
                if (type)
                    statusElement.addClass('status-message ' + type);
            };

            const updateCurrentOperation = (operation) => {
                $('#currentOperation').text(operation);
            };

            const showFinishButton = () => {
                $('#next').removeClass('d-none').addClass('animate__animated animate__fadeIn')
                        .off('click').on('click', async () => {
                    const btn = $('#next');
                    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Finalizing...');

                    try {
                        const response = await fetch('/api/database_migrator/db_upgrade', {
                            method: 'GET',
                            headers: {
                                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                'mid': '<?= Session::getCompanyId() ?>',
                                'uid': <?= Session::getAppUserId() ?>,
                                'channel': 'WEB',
                                'request-on': Date.now()
                            }
                        });

                        const json = await response.json();
                        if (json.SUCCESS > 0) {
                            window.location.href = '/company/processing/<?= Session::getCompanyUUID() ?>';
                        } else {
                            btn.prop('disabled', false).html('Continue <i class="fas fa-arrow-right ms-2"></i>');
                            updateStatusMessage('Final sync failed: ' + json.MASSAGE, 'error');
                        }
                    } catch (error) {
                        console.error('Final sync error:', error);
                        btn.prop('disabled', false).html('Continue <i class="fas fa-arrow-right ms-2"></i>');
                        updateStatusMessage('Could not complete final sync. Please try again.', 'error');
                    }
                });
            };

            const showRetryButton = () => {
                $('#retry').removeClass('d-none').addClass('animate__animated animate__fadeIn')
                        .off('click').on('click', () => {
                    location.reload();
                });
            };
        </script>
    </body>
</html>

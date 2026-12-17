<?php

class recurring_invoice_cron extends Controller {

    public function index() {
        $this->run();
    }

    public function run() {
        Session::apiHeader();
        header('Content-Type: application/json');

        $company = (string) (isset($_GET['company']) ? $_GET['company'] : '');
        $secret = '';
        if (isset($_SERVER['HTTP_X_RECURRING_CRON_SECRET'])) {
            $secret = $_SERVER['HTTP_X_RECURRING_CRON_SECRET'];
        } elseif (isset($_POST['token'])) {
            $secret = $_POST['token'];
        } elseif (isset($_GET['token'])) {
            $secret = $_GET['token'];
        }
        $adminRun = PHP_SAPI === 'cli' || RecurringInvoiceEngine::authorizeCron($secret);
        if (!$adminRun && ($company === '' || !RecurringInvoiceEngine::authorizeCron($secret, 'batch:' . $company))) {
            http_response_code(401);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
            return;
        }

        try {
            $auth = new OpenAuth();
            if ($company !== '') {
                if (!$auth->cronJob($company) || (!$adminRun && empty($auth->getCompany()['IS_DATABASE']))) {
                    http_response_code(401);
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
                    return;
                }
                $database = $auth->getDatabase();
            } else {
                $database = $auth->authCompany() ? $auth->getDatabase() : Config::getServerDb();
            }
            $engine = new RecurringInvoiceEngine($database, $company);
            $id = (int) (isset($_REQUEST['id']) ? $_REQUEST['id'] : 0);
            $result = $id > 0 ? $engine->processSingleInvoice($id) : $engine->processDueInvoices();
            if ($id > 0) {
                $engine->dispatchWhatsApp($id);
            }
            if (in_array($result['MASSAGE'], ['RECURRING_RUN_FAILED', 'MISSING_DATABASE_CONFIG'], true)) {
                http_response_code(500);
            }
            echo json_encode($result);
        } catch (Exception $error) {
            error_log('Recurring invoice cron failed: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'CRON_EXECUTION_FAILED']);
        }
    }
}

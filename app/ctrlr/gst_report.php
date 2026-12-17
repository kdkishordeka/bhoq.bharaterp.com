<?php

class gst_report extends Controller {

    private $database = null;

    public function index() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_GST_REPORT");
            if (Session::isMobile()) {
                $this->load_data("main/reports/gst/sale", ["report_config" => $data]);
            } else {
                $this->load_data("main/reports/gst/sale", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }
    
    
    
    public function generate() {
        if (Session::is_login()) {
            $this->load("main/reports/gst/generate/generate_gst_india");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function returns() {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        require_once __DIR__ . '/../core/GstReturnGuide.php';
        $company = Session::getArr(Session::COMPANY_DETAIL);
        $filters = filter_input_array(INPUT_GET) ?: [];
        $registration = isset($company['GSTN_REG_TYPE']) ? $company['GSTN_REG_TYPE'] : '';
        $this->load_data('main/reports/gst/return_guide', GstReturnGuide::selection($registration, $filters));
    }

    public function gstr3b_estimate() {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        require_once __DIR__ . '/../core/GstPeriodReport.php';
        require_once __DIR__ . '/../core/Gst3bEstimate.php';

        $input = filter_input_array(INPUT_POST) ?: [];
        $from = isset($input['from']) && is_string($input['from']) ? $input['from'] : date('Y-m-01');
        $to = isset($input['to']) && is_string($input['to']) ? $input['to'] : date('Y-m-t');
        $range = GstPeriodReport::dateRange($from, $to);
        $options = [];
        $report = $cash = null;
        $gstin = '';
        $error = '';
        $estimateCash = isset($input['estimate_cash']) && $input['estimate_cash'] === '1';
        $amounts = $paise = [];
        foreach (['credit', 'reverse_charge'] as $field) {
            foreach (Gst3bEstimate::HEADS as $head => $label) {
                $value = isset($input[$field][$head]) ? $input[$field][$head] : '';
                $amounts[$field][$head] = is_string($value) ? $value : '';
                $paise[$field][$head] = 0;
                if ($estimateCash && $value !== '') {
                    if (!is_string($value) || !preg_match('/^(?:\d{1,12}(?:\.\d{1,2})?|\.\d{1,2})$/D', $value)) {
                        $error = 'Enter non-negative ITC and reverse-charge amounts with up to two decimal places.';
                    } else {
                        $paise[$field][$head] = (int) round((float) $value * 100);
                    }
                }
            }
        }

        try {
            $company = Session::getArr(Session::COMPANY_DETAIL);
            $estimate = new Gst3bEstimate(Config::getDatabase(), $company);
            $options = $estimate->registrations();
            $requested = isset($input['gstin']) ? $input['gstin'] : key($options);
            if (!is_string($requested) || !array_key_exists($requested, $options)) {
                $error = 'Choose a GSTIN configured for this company.';
            } elseif (!$range) {
                $gstin = $requested;
                $error = 'Choose a valid start date and end date.';
            } else {
                $gstin = $requested;
                $from = date('Y-m-d', $range[0]);
                $to = date('Y-m-d', $range[1]);
                $report = $estimate->summarize($range, $gstin);
                if ($estimateCash && $error === '') {
                    $cash = Gst3bEstimate::cashEstimate($report['rows']['net_outward'], $paise['credit'], $paise['reverse_charge']);
                }
            }

            if (isset($input['action']) && $input['action'] === 'download' && $report !== null && $error === '') {
                $this->downloadGstr3bEstimate($from, $to, $gstin, $report, $cash, $paise);
                return;
            }
        } catch (Exception $exception) {
            error_log('GSTR-3B estimate failed: ' . $exception->getMessage());
            $error = 'The GSTR-3B estimate could not be loaded. Try again.';
        }
        $this->load_data('main/reports/gst/gstr3b_estimate', compact(
            'from', 'to', 'gstin', 'options', 'report', 'cash', 'amounts', 'estimateCash', 'error'
        ));
    }

    private function downloadGstr3bEstimate($from, $to, $gstin, $report, $cash, $paise) {
        $lines = [];
        $write = static function ($row) use (&$lines) { $lines[] = $row; };
        $money = static function ($value) {
            return number_format($value / 100, 2, '.', '');
        };

        $write(['GSTR-3B Estimate', $gstin !== '' ? $gstin : 'Company GSTIN unassigned', $from, $to]);
        $write(['Estimate for review. Confirm with the GST Portal, GSTR-2B and the electronic ledgers.']);
        $write(array_merge(['Book summary', 'Vouchers', 'Book taxable value'], array_values(Gst3bEstimate::HEADS), ['State cess', 'Recorded tax', 'GST total']));
        foreach (Gst3bEstimate::ROWS as $key => $label) {
            $row = $report['rows'][$key];
            $taxes = array_intersect_key($row, Gst3bEstimate::HEADS);
            $taxColumns = $key === 'review' ? array_fill(0, count(Gst3bEstimate::HEADS), '') : array_map($money, array_values($taxes));
            $write(array_merge([$label, $row['COUNT'], $money($row['TAXABLE'])], $taxColumns, [
                $key === 'review' ? '' : $money($row['STATE_CESS']), $money($row['RECORDED_TAX']), $key === 'review' ? '' : $money(array_sum($taxes))
            ]));
        }
        if ($cash !== null) {
            $write([]);
            $write(array_merge(['Cash estimate from confirmed inputs before other adjustments'], array_values(Gst3bEstimate::HEADS), ['Total']));
            foreach (['Available eligible ITC' => $paise['credit'], 'Confirmed reverse charge payable' => $paise['reverse_charge'],
                'Estimated cash liability' => $cash] as $label => $heads) {
                $write(array_merge([$label], array_map($money, array_values($heads)), [$money(array_sum($heads))]));
            }
            if ($report['omittedOutward'] > 0) {
                $write(['Partial estimate', $report['omittedOutward'] . ' outward vouchers await review.']);
            }
        }
        if ($report['issues']) {
            $write([]);
            $write(['Voucher type', 'Voucher number', 'Date', 'Recorded tax', 'Review reason']);
            foreach ($report['issues'] as $issue) {
                $write([$issue['type'], $issue['number'], $issue['date'], $money($issue['recordedTax']), $issue['reason']]);
            }
        }

        $this->streamGstCsv('GSTR-3B_Estimate_' . $from . '_to_' . $to . '.csv', $lines);
    }

    public function gstr1_summary() {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }

        require_once __DIR__ . '/../core/GstPeriodReport.php';
        require_once __DIR__ . '/../core/Gstr1Summary.php';

        $input = filter_input_array(INPUT_POST) ?: [];
        $from = isset($input['from']) && is_string($input['from']) ? $input['from'] : date('Y-m-01');
        $to = isset($input['to']) && is_string($input['to']) ? $input['to'] : date('Y-m-t');
        $range = GstPeriodReport::dateRange($from, $to);
        $options = [];
        $report = null;
        $gstin = $error = '';
        $advanceInput = $advances = [];
        foreach (['AT', 'ATADJ'] as $section) {
            foreach (Gstr1Summary::AMOUNTS as $field => $label) {
                $value = isset($input['advance'][$section][$field]) ? $input['advance'][$section][$field] : '';
                $advanceInput[$section][$field] = is_string($value) ? $value : '';
                if ($value !== '') {
                    if (!is_string($value) || !preg_match('/^(?:\d{1,12}(?:\.\d{1,2})?|\.\d{1,2})$/D', $value)) {
                        $error = 'Enter non-negative advance amounts with up to two decimal places.';
                    } else {
                        $advances[$section][$field] = (int) round((float) $value * 100);
                    }
                }
            }
            if (isset($advances[$section])) {
                $advances[$section] += array_fill_keys(array_keys(Gstr1Summary::AMOUNTS), 0);
            }
        }

        try {
            $book = new Gstr1Summary(Config::getDatabase(), Session::getArr(Session::COMPANY_DETAIL));
            $options = $book->registrations();
            $requested = isset($input['gstin']) ? $input['gstin'] : key($options);
            if (!is_string($requested) || !array_key_exists($requested, $options)) {
                $error = 'Choose a GSTIN configured for this company.';
            } elseif (!$range) {
                $gstin = $requested;
                $error = 'Choose a valid start date and end date.';
            } else {
                $gstin = $requested;
                $from = date('Y-m-d', $range[0]);
                $to = date('Y-m-d', $range[1]);
                $report = $book->summarize($range, $gstin, $advances);
            }
            if (isset($input['action']) && $input['action'] === 'download' && $report !== null && $error === '') {
                $this->downloadGstr1Summary($from, $to, $gstin, $report);
                return;
            }
        } catch (Exception $exception) {
            error_log('GSTR-1 summary failed: ' . $exception->getMessage());
            $error = 'The GSTR-1 summary could not be loaded. Try again.';
        }
        $this->load_data('main/reports/gst/gstr1_summary', compact('from', 'to', 'gstin', 'options', 'report', 'advanceInput', 'error'));
    }

    private function downloadGstr1Summary($from, $to, $gstin, $report) {
        $money = static function ($value) { return $value === null ? '' : number_format($value / 100, 2, '.', ''); };
        $lines = [
            ['GSTR-1 Summary', $gstin !== '' ? $gstin : 'Company GSTIN unassigned', $from, $to],
            array_merge(['Section', 'Description', 'GSTR-1 table', 'Records'], array_values(Gstr1Summary::AMOUNTS), ['GST total', 'Basis'])
        ];
        foreach (Gstr1Summary::SECTIONS as $section => list($label, $table)) {
            $row = $report['rows'][$section];
            $taxes = array_diff_key($row === null ? [] : $row, ['COUNT' => 0, 'TAXABLE' => 0]);
            $total = isset($row['GST_TOTAL']) ? $row['GST_TOTAL'] : array_sum($taxes);
            $amounts = [];
            foreach (Gstr1Summary::AMOUNTS as $key => $name) {
                $amounts[] = $money(isset($row[$key]) ? $row[$key] : null);
            }
            $basis = in_array($section, ['AT', 'ATADJ'], true) ? ($row === null ? 'Requires manual totals' : 'Manually entered') : 'Book records';
            $lines[] = array_merge([$section, $label, $table, isset($row['COUNT']) ? $row['COUNT'] : ''], $amounts, [
                $money($row === null ? null : $total), $basis
            ]);
        }
        if ($report['hsn']) {
            $lines[] = [];
            $lines[] = ['HSN category', 'HSN/SAC', 'Unit', 'Rate (%)', 'Net quantity', 'Taxable / supply value', 'GST total', 'Cess'];
            foreach ($report['hsn'] as $row) {
                $lines[] = [$row['CATEGORY'], $row['HSN'], $row['UQC'], $row['RATE'], $row['QUANTITY'],
                    $money($row['TAXABLE']), $money($row['GST_TOTAL']), $money($row['CESS'])];
            }
        }
        if ($report['issues']) {
            $lines[] = [];
            $lines[] = ['Date', 'Voucher type', 'Voucher number', 'Review reason'];
            foreach ($report['issues'] as $issue) {
                $lines[] = [$issue['date'], $issue['type'], $issue['number'], $issue['reason']];
            }
        }
        $this->streamGstCsv('GSTR-1_Summary_' . $from . '_to_' . $to . '.csv', $lines);
    }

    private function streamGstCsv($filename, $lines) {
        $output = fopen('php://temp', 'w+');
        fwrite($output, "\xEF\xBB\xBF");
        // PHP versions before 7.4 require a one-byte escape character.
        $escape = PHP_VERSION_ID < 70400 ? "\0" : '';
        foreach ($lines as $row) {
            foreach ($row as &$value) {
                if (is_string($value) && !is_numeric($value) && preg_match('/^\s*[=+@-]/', $value)) {
                    $value = "'" . $value;
                }
            }
            unset($value);
            fputcsv($output, $row, ',', '"', $escape);
        }
        rewind($output);
        while (ob_get_level() > 0 && @ob_end_clean()) {
            // Discard incidental output before streaming the download.
        }
        header('Cache-Control: private, no-store');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        fpassthru($output);
        fclose($output);
    }

    public function sale_hsn_summary() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_HSN_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/reports/gst/sale_hsn_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/reports/gst/sale_hsn_summary", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PURCHASE_HSN_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/reports/gst/purchase", ["report_config" => $data]);
            } else {
                $this->load_data("main/reports/gst/purchase", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase_hsn_summary() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PURCHASE_HSN_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/reports/gst/purchase_hsn_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/reports/gst/purchase_hsn_summary", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}

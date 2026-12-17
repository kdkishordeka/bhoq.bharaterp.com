<?php

require_once __DIR__ . '/../core/GstPeriodReport.php';

class gst_export extends Controller {
    public function index($companyUuid = null, $from = null, $to = null) {
        header('Cache-Control: private, no-store');
        if ($companyUuid !== null && Session::is_login() && $companyUuid === Session::getCompanyUUID()) {
            $database = Config::getDatabase();
        } elseif (OpenAuth::authCompany()) {
            $company = OpenAuth::getCompany();
            if ($companyUuid !== null && (!isset($company['UUID']) || $companyUuid !== $company['UUID'])) {
                $this->fail(401, 'Sign in to the selected company to download GST data.');
                return;
            }
            $database = OpenAuth::getDatabase();
        } else {
            $this->fail(401, 'Sign in to the selected company to download GST data.');
            return;
        }

        $range = GstPeriodReport::dateRange(
            $from !== null ? $from : filter_input(INPUT_POST, 'START_DATE'),
            $to !== null ? $to : filter_input(INPUT_POST, 'END_DATE')
        );
        if (!$range) {
            $this->fail(400, 'Choose a valid report period.');
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $path = false;
        try {
            if (!class_exists('ZipArchive')) {
                throw new RuntimeException('GST ZIP export requires the PHP ZIP extension.');
            }
            $report = new GstPeriodReport($database, $range);
            $datasets = $report->salesCsv();
            if (count($datasets['hsn']) === 1) {
                $this->fail(404, 'No sales invoice items are available for the selected period.');
                return;
            }
            $path = tempnam(sys_get_temp_dir(), 'gst_sales_');
            if ($path === false) {
                throw new RuntimeException('Cannot allocate GST ZIP file.');
            }

            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot open GST ZIP file.');
            }
            try {
                foreach ($datasets as $name => $rows) {
                    if (!$zip->addFromString($name . '.csv', $this->csv($rows))) {
                        throw new RuntimeException('Cannot add GST CSV to ZIP file.');
                    }
                }
            } finally {
                $saved = $zip->close();
            }
            if (!$saved) {
                throw new RuntimeException('Cannot save GST ZIP file.');
            }

            $filename = 'GST_Sales_' . date('Y-m-d', $range[0]) . '_to_' . date('Y-m-d', $range[1]) . '.zip';
            while (ob_get_level() > 0 && @ob_end_clean()) {
                // Discard incidental output before sending the binary archive.
            }
            if (function_exists('apache_setenv')) {
                apache_setenv('no-gzip', '1');
            }
            ini_set('zlib.output_compression', '0');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: ' . filesize($path));
            readfile($path);
        } catch (Exception $exception) {
            error_log('GST ZIP export failed: ' . $exception->getMessage());
            $this->fail(500, 'The GST CSV ZIP could not be generated. Try again.');
        } finally {
            if ($path !== false) {
                unlink($path);
            }
        }
    }

    private function csv($rows) {
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw new RuntimeException('Cannot open GST CSV stream.');
        }
        $escape = PHP_VERSION_ID < 70400 ? "\0" : '';
        try {
            foreach ($rows as $row) {
                foreach ($row as &$value) {
                    if (is_string($value) && !is_numeric($value) && preg_match('/^\s*[=+\-@]/', $value)) {
                        $value = "'" . $value;
                    }
                }
                unset($value);
                if (fputcsv($stream, $row, ',', '"', $escape) === false) {
                    throw new RuntimeException('Cannot write GST CSV row.');
                }
            }
            rewind($stream);
            $content = stream_get_contents($stream);
            if ($content === false) {
                throw new RuntimeException('Cannot read GST CSV.');
            }
            return $content;
        } finally {
            fclose($stream);
        }
    }

    private function fail($status, $message) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array('SUCCESS' => 0, 'MASSAGE' => $message));
    }
}

<?php

class GstPeriodReport {
    private $db;
    private $range;

    public function __construct($database, $range) {
        $this->db = new DbCompanyLoader($database);
        $this->range = $range;
    }

    public static function dateRange($from, $to) {
        $start = self::parseDate($from);
        $end = self::parseDate($to);
        if (!$start || !$end || $start > $end) {
            return null;
        }
        return array($start->getTimestamp(), $end->setTime(23, 59, 59)->getTimestamp());
    }

    private static function parseDate($value) {
        if (!is_string($value) || !preg_match('/^(?:\d{4}-\d{2}-\d{2}|\d{2}-\d{2}-\d{4})$/D', $value)) {
            return null;
        }
        $format = strlen(explode('-', $value, 2)[0]) === 4 ? 'Y-m-d' : 'd-m-Y';
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
        return $date && $date->format($format) === $value ? $date : null;
    }

    private function withPeriod($query, $type) {
        return $query->where(array('IV.VCH_TYPE' => $type, 'IV.IS_ACTIVE' => 1))
                ->filter("IV.LONGDATE BETWEEN ? AND ?
                    AND COALESCE(IV.VCH_STATUS, '') NOT IN ('CANCELLED', 'CANCELED', 'DRAFT')", $this->range);
    }

    private function fetchRows($query) {
        $rows = $query->fetchAll();
        if ($rows === null) {
            throw new RuntimeException('Could not read GST report data.');
        }
        return $rows;
    }

    public function invoices($type) {
        $query = $this->db->select(array(
            'IV.ID', 'IV.LONGDATE', 'IV.VCH_NO', 'IV.LEDGER_NAME', 'ROUND(IV.TAXABLE_VALUE, 2) AS TAXABLE_VALUE',
            'ROUND(IV.TOTAL_IGST_VALUE, 2) AS IGST', 'ROUND(IV.TOTAL_CGST_VALUE, 2) AS CGST', 'ROUND(IV.TOTAL_SGST_VALUE, 2) AS SGST',
            'ROUND(IV.TOTAL_CESS_VALUE, 2) AS CESS', 'ROUND(IV.TOTAL_STATE_CESS_VALUE, 2) AS STATE_CESS',
            'ROUND(IV.TAX_AMOUNT, 2) AS RECORDED_TAX', 'ROUND(IV.GRAND_TOTAL, 2) AS TOTAL_AMOUNT'
        ), tableName::INV_VOUCHER_MASTER . ' IV');
        $query = $this->withPeriod($query, $type)
                ->filter("(IV.GRAND_TOTAL <> 0 OR IV.TAXABLE_VALUE <> 0 OR IV.TAX_AMOUNT <> 0
                    OR EXISTS (SELECT 1 FROM " . tableName::INV_VOUCHER_ITEM . " ITEM
                        WHERE ITEM.MASTER_ID = IV.ID AND ITEM.IS_ACTIVE = 1
                        AND (ITEM.VCH_TYPE = IV.VCH_TYPE OR ITEM.MODULE_TYPE = IV.VCH_TYPE)
                        AND ITEM.IO_TYPE IN ('I', 'IN', 'O', 'OUT')))")
                ->order('IV.LONGDATE, IV.ID');
        return $this->fetchRows($query);
    }

    private function salesLines($columns) {
        $query = $this->db->select($columns, tableName::INV_VOUCHER_MASTER . ' IV')
                ->innerJoin(tableName::INV_VOUCHER_ITEM . ' ITEM', 'ITEM.MASTER_ID', 'IV.ID')
                ->leftJoin(tableName::LEDGER_MASTER . ' LM', 'LM.ID', 'IV.LEDGER_ID');
        return $this->withPeriod($query, 'SALE')
                ->filter("ITEM.IS_ACTIVE = 1 AND (ITEM.VCH_TYPE = IV.VCH_TYPE OR ITEM.MODULE_TYPE = IV.VCH_TYPE)
                    AND ITEM.IO_TYPE IN ('O', 'OUT')");
    }

    public function salesCsv() {
        $gstin = "TRIM(COALESCE(IV.BUYER_GSTN, CASE WHEN IV.IS_GST_REGISTERED IN ('N', 'NO') THEN '' ELSE LM.GSTN END, ''))";
        $hasGstin = "{$gstin} <> '' AND UPPER({$gstin}) NOT IN ('URP', 'UNREGISTERED', 'N/A', 'NA', '-')";
        $rate = 'COALESCE(NULLIF(ITEM.GST_PERCENTAGE, 0), ITEM.TAX_PERCENTAGE, 0)';
        $hsnColumns = array(
            'ITEM.HSN_CODE AS HSN', "MIN(COALESCE(ITEM.ITEM_NAME, '')) AS DESCRIPTION",
            "COALESCE(NULLIF(ITEM.GST_UQC, ''), NULLIF(ITEM.QNTY_UNIT, ''), ITEM.UNIT) AS UQC",
            'SUM(ITEM.QNTY_BILLED) AS QUANTITY', 'SUM(ITEM.TOTAL_AMOUNT) AS TOTAL_VALUE',
            'SUM(ITEM.TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE', 'SUM(ITEM.TOTAL_IGST_VALUE) AS IGST',
            'SUM(ITEM.TOTAL_CGST_VALUE) AS CGST', 'SUM(ITEM.TOTAL_SGST_VALUE) AS SGST',
            'SUM(ITEM.TOTAL_CESS_AMOUNT) AS CESS', "{$rate} AS RATE"
        );
        $hsnHeader = array('HSN', 'Description', 'UQC', 'Total Quantity', 'Total Value', 'Taxable Value',
            'Integrated Tax Amount', 'Central Tax Amount', 'State/UT Tax Amount', 'Cess Amount', 'Rate');

        $datasets = array();
        foreach (array('hsn' => '', 'hsn_b2c_' => "NOT ({$hasGstin})", 'hsn_b2b_' => $hasGstin) as $name => $condition) {
            $query = $this->salesLines($hsnColumns);
            if ($condition !== '') {
                $query->filter($condition);
            }
            $rows = $this->fetchRows($query->groupBy('HSN, UQC, RATE')->order('HSN, UQC, RATE'));
            $datasets[$name] = array_merge(array($hsnHeader), array_map('array_values', $rows));
        }

        $place = "COALESCE(NULLIF(TRIM(IV.GST_PLACE_OF_SUPPLY), ''), LM.STATE, '')";
        $ecommerce = "COALESCE(NULLIF(TRIM(IV.ECOMMERCE_GSTIN), ''), '')";
        $b2b = $this->fetchRows($this->salesLines(array(
            "{$gstin} AS GSTIN", 'IV.LEDGER_NAME', 'IV.VCH_NO', 'IV.LONGDATE', 'IV.GRAND_TOTAL',
            "{$place} AS PLACE_OF_SUPPLY", 'IV.IS_GST_RCM', "{$ecommerce} AS ECOMMERCE",
            "{$rate} AS RATE", 'SUM(ITEM.TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE', 'SUM(ITEM.TOTAL_CESS_AMOUNT) AS CESS'
        ))->filter($hasGstin)
          ->groupBy('IV.ID, GSTIN, IV.LEDGER_NAME, IV.VCH_NO, IV.LONGDATE, IV.GRAND_TOTAL, PLACE_OF_SUPPLY, IV.IS_GST_RCM, ECOMMERCE, RATE')
          ->order('IV.LONGDATE, IV.ID, RATE'));
        $datasets['b2b'] = array(array('GSTIN/UIN of Recipient', 'Receiver Name', 'Invoice Number', 'Invoice date',
            'Invoice Value', 'Place Of Supply', 'Reverse Charge', 'Applicable % of Tax Rate', 'Invoice Type',
            'E-Commerce GSTIN', 'Rate', 'Taxable Value', 'Cess Amount'));
        foreach ($b2b as $row) {
            $reverseCharge = in_array(strtoupper((string) $row['IS_GST_RCM']), array('Y', 'YES'), true) ? 'Y' : 'N';
            $datasets['b2b'][] = array($row['GSTIN'], $row['LEDGER_NAME'], $row['VCH_NO'], date('d-M-Y', $row['LONGDATE']),
                $row['GRAND_TOTAL'], $row['PLACE_OF_SUPPLY'], $reverseCharge, '', '', $row['ECOMMERCE'],
                $row['RATE'], $row['TAXABLE'], $row['CESS']);
        }

        $b2cs = $this->fetchRows($this->salesLines(array(
            "{$place} AS PLACE_OF_SUPPLY", "{$rate} AS RATE", "{$ecommerce} AS ECOMMERCE",
            'SUM(ITEM.TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE', 'SUM(ITEM.TOTAL_CESS_AMOUNT) AS CESS'
        ))->filter("NOT ({$hasGstin})")
          ->groupBy('PLACE_OF_SUPPLY, RATE, ECOMMERCE')
          ->order('PLACE_OF_SUPPLY, RATE, ECOMMERCE'));
        $datasets['b2cs'] = array(array('Type', 'Place Of Supply', 'Rate', 'Applicable % of Tax Rate', 'Taxable Value', 'Cess Amount', 'E-Commerce GSTIN'));
        foreach ($b2cs as $row) {
            $datasets['b2cs'][] = array($row['ECOMMERCE'] !== '' ? 'E' : 'OE', $row['PLACE_OF_SUPPLY'], $row['RATE'],
                '', $row['TAXABLE'], $row['CESS'], $row['ECOMMERCE']);
        }
        return $datasets;
    }
}

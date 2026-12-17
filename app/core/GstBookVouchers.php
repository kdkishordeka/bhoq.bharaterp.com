<?php

class GstBookVouchers {
    protected $db;
    private $companyGstin;
    private $companyState;
    private $locationGstin;

    public function __construct($database, $company) {
        $this->db = new DbCompanyLoader($database);
        $this->companyGstin = isset($company['GSTN']) ? strtoupper(trim((string) $company['GSTN'])) : '';
        $this->companyState = isset($company['STATE']) ? strtoupper(trim((string) $company['STATE'])) : '';
        try {
            $this->locationGstin = $this->db->pdo()->query('SELECT GSTIN FROM ' . tableName::INVENTORY_GODOWN . ' WHERE 1 = 0') !== false;
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '42S22') {
                throw $exception;
            }
            // The location GSTIN field is optional in older installations.
            $this->locationGstin = false;
        }
    }

    public function registrations() {
        $registrations = [$this->companyGstin => $this->companyGstin === '' ? 'Company GSTIN unassigned' : $this->companyGstin . ' (company)'];
        if (!$this->locationGstin) {
            return $registrations;
        }
        $locations = $this->read($this->db->select(['DISTINCT UPPER(TRIM(GSTIN)) AS GSTIN'], tableName::INVENTORY_GODOWN)
                ->filter("NULLIF(TRIM(GSTIN), '') IS NOT NULL")->order('GSTIN'));
        foreach ($locations as $location) {
            $gstin = $location['GSTIN'];
            if (!isset($registrations[$gstin])) {
                $registrations[$gstin] = $gstin;
            }
        }
        return $registrations;
    }

    protected function read($query) {
        $rows = $query->fetchAll();
        if ($rows === null) {
            throw new RuntimeException('Could not read GST estimate records.');
        }
        return $rows;
    }

    protected function scope($query, $range, $gstin, $types) {
        if ($this->locationGstin) {
            $location = 'COALESCE(NULLIF(IV.GODOWN_ID, 0), NULLIF(IV.GODOWN_ID_IN, 0), NULLIF(IV.GODOWN_ID_OUT, 0))';
            $query->leftJoin(tableName::INVENTORY_GODOWN . ' GD', 'GD.ID', $location);
        }
        $query->where(['IV.IS_ACTIVE' => 1])
                ->filter("IV.VCH_TYPE IN (" . implode(", ", array_fill(0, count($types), "?")) . ") AND IV.LONGDATE BETWEEN ? AND ?
                    AND COALESCE(IV.VCH_STATUS, '') NOT IN ('DRAFT', 'CANCELLED', 'CANCELED')",
                    array_merge($types, $range));
        if ($this->locationGstin) {
            $query->filter("COALESCE(NULLIF(UPPER(TRIM(GD.GSTIN)), ''), ?) = ?", [$this->companyGstin, $gstin]);
        }
        return $query;
    }

    protected function voucherData($range, $gstin, $types, $withReferences = false) {
        $columns = [
            'IV.ID', 'IV.VCH_NO', 'IV.VCH_TYPE', 'IV.LONGDATE', 'IV.TAX_NAME', 'IV.GRAND_TOTAL', 'IV.TAXABLE_VALUE', 'IV.TAX_AMOUNT',
            'IV.TOTAL_IGST_VALUE AS IGST', 'IV.TOTAL_CGST_VALUE AS CGST', 'IV.TOTAL_SGST_VALUE AS SGST',
            'IV.TOTAL_CESS_VALUE AS CESS', 'IV.TOTAL_STATE_CESS_VALUE AS STATE_CESS', 'IV.IS_GST_RCM',
            'IV.IS_INTERSTATE', 'IV.IGST_ON_INTRA', 'IV.GST_PLACE_OF_SUPPLY', 'IV.SUPPLY_TYPE', 'IV.EXPORT_TYPE',
            'IV.BUYER_GSTN', 'LM.GSTN AS PARTY_GSTIN', 'LM.STATE AS PARTY_STATE'
        ];
        if ($withReferences) {
            $columns = array_merge($columns, ['SRC.LONGDATE AS SOURCE_DATE', 'SRC.GRAND_TOTAL AS SOURCE_TOTAL',
                'SRC.IS_INTERSTATE AS SOURCE_INTERSTATE', 'SRC.GST_PLACE_OF_SUPPLY AS SOURCE_PLACE',
                'SRC.SUPPLY_TYPE AS SOURCE_SUPPLY', 'SRC.EXPORT_TYPE AS SOURCE_EXPORT', 'SRC.BUYER_GSTN AS SOURCE_GSTIN',
                'IV.IS_GST_REGISTERED']);
        }
        $vouchers = $this->db->select($columns, tableName::INV_VOUCHER_MASTER . ' IV')
                ->leftJoin(tableName::LEDGER_MASTER . ' LM', 'LM.ID', 'IV.LEDGER_ID');
        if ($withReferences) {
            $reference = 'COALESCE(NULLIF(IV.RETURN_VCH_ID, 0), NULLIF(IV.CONVERT_ID, 0), NULLIF(IV.PARENT_ID, 0))';
            $vouchers->leftJoin(tableName::INV_VOUCHER_MASTER . ' SRC', 'SRC.ID', $reference . " AND SRC.VCH_TYPE = 'SALE'");
        }
        $vouchers = $this->read($this->scope($vouchers, $range, $gstin, $types)->order('IV.LONGDATE, IV.ID'));

        $items = $this->db->select([
            'IV.ID', 'COUNT(ITEM.ID) AS ITEM_COUNT', 'SUM(ITEM.TOTAL_TAX_AMOUNT) AS GST',
            'SUM(ITEM.TOTAL_CGST_VALUE) AS CGST', 'SUM(ITEM.TOTAL_SGST_VALUE) AS SGST', 'SUM(ITEM.TOTAL_IGST_VALUE) AS IGST',
            'SUM(ITEM.TOTAL_CESS_AMOUNT) AS CESS', 'SUM(ITEM.TOTAL_STATE_CESS_VALUE) AS STATE_CESS',
            'SUM(ITEM.TOTAL_VAT_AMOUNT) AS VAT',
            "SUM(CASE WHEN UPPER(ITEM.IS_GST_RCM) IN ('Y', 'YES') THEN 1 ELSE 0 END) AS RCM_ITEMS"
        ], tableName::INV_VOUCHER_MASTER . ' IV')
                ->innerJoin(tableName::INV_VOUCHER_ITEM . ' ITEM', 'ITEM.MASTER_ID', 'IV.ID');
        $items = $this->activeItems($this->scope($items, $range, $gstin, $types))->groupBy('IV.ID');
        return [$vouchers, array_column($this->read($items), null, 'ID')];
    }

    protected function activeItems($query) {
        return $query->filter("ITEM.IS_ACTIVE = 1 AND (ITEM.VCH_TYPE = IV.VCH_TYPE OR ITEM.MODULE_TYPE = IV.VCH_TYPE)
                    AND (ITEM.IO_TYPE IN ('I', 'IN', 'O', 'OUT') OR NULLIF(TRIM(ITEM.ITEM_NAME), '') IS NOT NULL)");
    }

    protected function voucherTaxes($voucher, $items, $gstin, $outward) {
        $cess = self::paise(isset($items['CESS']) ? $items['CESS'] : $voucher['CESS']);
        $stateCess = self::paise(isset($items['STATE_CESS']) ? $items['STATE_CESS'] : $voucher['STATE_CESS']);
        $vat = isset($items['VAT']) ? self::paise($items['VAT']) : 0;
        $headerGst = self::paise($voucher['TAX_AMOUNT']) - $cess - $stateCess - $vat;
        $gst = $items !== null ? self::paise($items['GST']) : $headerGst;
        if ($gst === 0 && $headerGst !== 0) {
            $gst = $headerGst;
        }
        if (abs($headerGst - $gst) > 2 && $headerGst !== 0) {
            return null;
        }
        if ($gst !== 0 && in_array(strtoupper(trim((string) $voucher['TAX_NAME'])), ['VAT', 'NON GST', 'NON-GST'], true)) {
            return null;
        }

        $taxes = ['IGST' => 0, 'CGST' => 0, 'SGST' => 0, 'CESS' => $cess, 'STATE_CESS' => $stateCess];
        if ($gst === 0) {
            return $taxes;
        }
        $mode = strtoupper(trim((string) $voucher['IS_INTERSTATE']));
        if (self::yes($voucher['IGST_ON_INTRA']) || self::yes($mode)) {
            $taxes['IGST'] = $gst;
            return $taxes;
        }
        if (!in_array($mode, ['N', 'NO'], true)) {
            foreach ([$voucher, $items] as $source) {
                $integrated = isset($source['IGST']) ? self::paise($source['IGST']) : 0;
                $central = isset($source['CGST']) ? self::paise($source['CGST']) : 0;
                $state = isset($source['SGST']) ? self::paise($source['SGST']) : 0;
                $total = $integrated + $central + $state;
                if ($total === 0 || abs($total - $gst) > 1 || ($integrated !== 0 && ($central !== 0 || $state !== 0)) ||
                        (min($integrated, $central, $state) < 0 && max($integrated, $central, $state) > 0)) {
                    continue;
                }
                if ($integrated !== 0) {
                    $taxes['IGST'] = $gst;
                } else {
                    $taxes['CGST'] = $gst > 0 ? min($central, $gst) : max($central, $gst);
                    $taxes['SGST'] = $gst - $taxes['CGST'];
                }
                return $taxes;
            }

            $isInterstate = $this->inferInterstate($voucher, $gstin, $outward);
            if ($isInterstate === null) {
                return null;
            }
            if ($isInterstate) {
                $taxes['IGST'] = $gst;
                return $taxes;
            }
        }
        $taxes['CGST'] = (int) round($gst / 2);
        $taxes['SGST'] = $gst - $taxes['CGST'];
        return $taxes;
    }

    protected function inferInterstate($voucher, $gstin, $outward) {
        $partystate = strtoupper(trim((string) $voucher['PARTY_STATE']));
        $place = strtoupper(trim((string) $voucher['GST_PLACE_OF_SUPPLY']));
        $partyGstin = strtoupper(trim((string) (isset($voucher['BUYER_GSTN']) ? $voucher['BUYER_GSTN'] : $voucher['PARTY_GSTIN'])));
        if ($gstin === $this->companyGstin && $this->companyState !== '' && ($place !== '' || $partystate !== '')) {
            if ($outward) {
                return $this->companyState !== ($place !== '' ? $place : $partystate);
            }
            if ($partystate !== '') {
                return $partystate !== ($place !== '' ? $place : $this->companyState);
            }
        }
        if ($place === '' && preg_match('/^\d{2}[A-Z0-9]{13}$/D', $gstin) && preg_match('/^\d{2}[A-Z0-9]{13}$/D', $partyGstin)) {
            return substr($gstin, 0, 2) !== substr($partyGstin, 0, 2);
        }
        if ($outward && $gstin === $this->companyGstin && $this->companyState !== '' && $place === '' && $partystate === '' && $partyGstin === '') {
            // Follow the ERP's GST reconciliation default for a walk-in party without a state.
            return false;
        }
        return null;
    }

    protected static function paise($amount) {
        return (int) round((float) $amount * 100);
    }

    protected static function yes($value) {
        return in_array(strtoupper(trim((string) $value)), ['Y', 'YES', '1'], true);
    }

}

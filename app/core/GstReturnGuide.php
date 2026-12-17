<?php

class GstReturnGuide {
    const REGISTRATIONS = [
        'regular' => 'Regular',
        'composition' => 'Composition',
        'special' => 'Special and event-based'
    ];

    const FREQUENCIES = [
        '' => 'Show both frequencies',
        'monthly' => 'Monthly',
        'qrmp' => 'Quarterly under QRMP'
    ];

    const TURNOVER_BANDS = [
        '' => 'Show all thresholds',
        'up-to-2' => 'Up to ₹2 crore',
        '2-to-5' => 'Above ₹2 crore and up to ₹5 crore',
        'above-5' => 'Above ₹5 crore'
    ];

    const GST_PORTAL_RETURNS = 'https://tutorial.gst.gov.in/userguide/returns/';
    const AMENDMENT_2024 = 'https://gstcouncil.gov.in/sites/default/files/2024-09/central-tax-12-2024-11072024.pdf';

    const SPECIAL_RETURNS = [
        'GSTR-5' => ['Non-resident taxable person', 'Reports activity during the temporary GST registration.',
            'Monthly and on registration expiry, as applicable. Check the expiry-based rules.', self::GST_PORTAL_RETURNS . 'GSTR-5_FAQ.htm'],
        'GSTR-5A' => ['Overseas OIDAR or online money gaming supplier', 'Reports covered digital supplies from outside India.',
            '20th of the following month.', 'https://gstcouncil.gov.in/sites/default/files/2024-05/51_eng.pdf'],
        'GSTR-6' => ['Input Service Distributor', 'Distributes input tax credit to eligible units.',
            '13th of the following month.', self::GST_PORTAL_RETURNS . 'GSTR-6_faq.htm'],
        'GSTR-7' => ['GST TDS deductor', 'Reports tax deducted at source under GST.',
            '10th of the following month.', self::GST_PORTAL_RETURNS . 'GSTR7_FAQ.htm'],
        'GSTR-8' => ['E-commerce operator collecting GST TCS', 'Reports covered marketplace supplies and tax collected at source.',
            '10th of the following month when a statement is due.', self::GST_PORTAL_RETURNS . 'FAQs_GSTR-8.htm'],
        'GSTR-10' => ['Registration cancellation', 'Final return for taxpayers covered by section 45 of the CGST Act.',
            'Within three months of the effective cancellation date or the date of the cancellation order, whichever is later.',
            'https://cbic-gst.gov.in/pdf/Circular-69-43-SOP-CANCELLATION.pdf'],
        'GSTR-11' => ['UIN holder claiming a refund', 'Statement of inward supplies for a refund claim.',
            'Filed as part of the refund process.', 'https://cbic-gst.gov.in/pdf/CGST-Rules-updated-13092018.pdf']
    ];

    public static function selection($savedRegistration, $query) {
        $saved = strtolower(trim((string) $savedRegistration));
        $registration = self::readOption($query, 'registration', self::REGISTRATIONS);
        if ($registration === '' && in_array($saved, ['regular', 'composition'], true)) {
            $registration = $saved;
        }

        $specialOptions = ['' => 'Show all special and event-based forms'];
        foreach (self::SPECIAL_RETURNS as $form => $details) {
            $specialOptions[$form] = $details[0];
        }
        $frequency = self::readOption($query, 'frequency', self::FREQUENCIES);
        $turnover = self::readOption($query, 'turnover', self::TURNOVER_BANDS);
        $activity = self::readOption($query, 'activity', $specialOptions);

        $forms = [];
        switch ($registration) {
            case 'regular':
                $forms = self::regularReturns($frequency, $turnover);
                break;
            case 'composition':
                $forms = [
                    'CMP-08' => ['Quarterly statement and payment', 'Report and pay self-assessed composition tax.',
                        '18th of the month following the quarter.', 'https://cbic-gst.gov.in/pdf/10112020_CGST-Rules-2017_Part-A_Rules.pdf'],
                    'GSTR-4' => ['Annual composition return', 'Report activity for the part of the financial year covered by the composition scheme.',
                        '30 June following the financial year, from FY 2024–25 onward.', self::AMENDMENT_2024]
                ];
                break;
            case 'special':
                $forms = $activity === '' ? self::SPECIAL_RETURNS : [$activity => self::SPECIAL_RETURNS[$activity]];
                break;
        }
        return compact('registration', 'frequency', 'turnover', 'activity', 'specialOptions', 'forms');
    }

    private static function readOption($query, $key, $options) {
        return isset($query[$key]) && is_string($query[$key]) && isset($options[$query[$key]]) ? $query[$key] : '';
    }

    private static function regularReturns($frequency, $turnover) {
        $outwardTiming = [
            '' => 'Monthly filers use the 11th of the next month. Quarterly filers use the 13th of the month after the quarter.',
            'monthly' => '11th of the following month.',
            'qrmp' => '13th of the month following the quarter.'
        ];
        $summaryTiming = [
            '' => 'Monthly filers generally use the 20th of the next month. QRMP filers use the 22nd or 24th after the quarter, depending on state or UT.',
            'monthly' => 'Generally the 20th of the following month.',
            'qrmp' => '22nd or 24th of the month following the quarter, depending on the principal place of business.'
        ];
        $annualTiming = $turnover === 'up-to-2'
                ? 'Exempt for this turnover band from FY 2024–25 onward.'
                : '31 December following the financial year, when applicable.';
        $reconciliationTiming = in_array($turnover, ['up-to-2', '2-to-5'], true)
                ? 'This turnover band is below or at the filing threshold.'
                : 'Filed with GSTR-9 when the turnover threshold is met.';

        return [
            'GSTR-1' => ['Outward supplies', 'Report sales and other outward supplies for the filing period.',
                $outwardTiming[$frequency], 'https://gstcouncil.gov.in/sites/default/files/2024-05/notfctn-83-central-tax-english-2020.pdf'],
            'GSTR-1A' => ['Optional correction for the same period', 'Add missing outward supplies or amend eligible details from GSTR-1.',
                'Opens at the later of the GSTR-1 due date or filing date. Closes when GSTR-3B for that period is filed.', self::AMENDMENT_2024],
            'GSTR-3B' => ['Summary return and tax payment', 'Report GST liability, eligible input tax credit and payment.',
                $summaryTiming[$frequency], 'https://gstcouncil.gov.in/sites/default/files/2024-05/notfctn-82-central-tax-english-2020.pdf'],
            'GSTR-9' => ['Annual return', 'From FY 2024–25 onward, the filing exemption covers aggregate turnover up to ₹2 crore for the financial year.',
                $annualTiming, 'https://egazette.gov.in/WriteReadData/2025/266213.pdf'],
            'GSTR-9C' => ['Annual reconciliation statement', 'Self-certified reconciliation when aggregate turnover for the financial year exceeds ₹5 crore.',
                $reconciliationTiming, 'https://cbic-gst.gov.in/pdf/cir-cgst-246-03-2025.pdf']
        ];
    }
}

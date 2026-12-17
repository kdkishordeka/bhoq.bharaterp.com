<?php
$master = $data["master"];
$company = $data["company"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Voucher</title>
    <style>
        @page {
            size: A4;
            margin: 15mm 10mm 10mm 10mm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            background-color: white;
        }
        
        .voucher-container {
            width: 100%;
            max-width: 210mm;
            height: auto;
            max-height: 297mm;
            margin: 0 auto;
            background: white;
            border: 2px solid #0a4275;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #0a4275, #3498db);
            color: white;
            padding: 15px;
            text-align: center;
            position: relative;
        }
        
        .voucher-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }
        
        .voucher-subtitle {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .company-info {
            text-align: center;
            padding: 12px 15px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #0a4275;
            margin-bottom: 6px;
        }
        
        .company-details {
            font-size: 11px;
            color: #666;
            line-height: 1.3;
        }
        
        .voucher-body {
            padding: 15px;
        }
        
        .voucher-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            gap: 20px;
        }
        
        .info-section {
            flex: 1;
        }
        
        .info-section h3 {
            color: #0a4275;
            font-size: 14px;
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid #3498db;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            padding: 3px 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            font-size: 11px;
        }
        
        .info-value {
            color: #333;
            font-weight: 500;
            font-size: 11px;
        }
        
        .recipient-section {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 12px;
            margin: 12px 0;
            border-left: 4px solid #0a4275;
        }
        
        .recipient-label {
            font-size: 12px;
            font-weight: bold;
            color: #0a4275;
            margin-bottom: 6px;
        }
        
        .recipient-name {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }
        
        .amount-section {
            background: #f0f7ff;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
            border: 1px solid #0a4275;
            position: relative;
        }
        
        .amount-label {
            font-size: 12px;
            color: #555;
            margin-bottom: 6px;
        }
        
        .amount-words {
            font-size: 14px;
            font-weight: bold;
            color: #0a4275;
            margin-bottom: 8px;
            text-transform: capitalize;
        }
        
        .amount-figure {
            position: absolute;
            top: -10px;
            right: 15px;
            background: #0a4275;
            color: white;
            padding: 6px 15px;
            border-radius: 15px;
            font-size: 16px;
            font-weight: bold;
        }
        
        .received-text {
            font-style: italic;
            color: #666;
            font-size: 11px;
            margin-top: 6px;
        }
        
        .payment-details {
            background-color: #f8f9fa;
            border-radius: 6px;
            padding: 12px;
            margin: 15px 0;
        }
        
        .payment-details h3 {
            color: #0a4275;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .payment-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .payment-table td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 11px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .payment-table tr:last-child td {
            border-bottom: none;
        }
        
        .payment-label {
            font-weight: bold;
            color: #555;
            width: 22%;
        }
        
        .payment-value {
            color: #333;
            width: 28%;
        }
        
        .payment-note {
            background-color: #fff8e1;
            border-left: 3px solid #ffc107;
            padding: 8px;
            margin-top: 10px;
            border-radius: 0 4px 4px 0;
            font-size: 10px;
            font-style: italic;
            color: #f57c00;
        }
        
        .notes-section {
            background-color: #fff8e1;
            border-left: 3px solid #ffc107;
            padding: 10px;
            margin: 12px 0;
            border-radius: 0 4px 4px 0;
        }
        
        .notes-title {
            font-weight: bold;
            color: #f57c00;
            margin-bottom: 6px;
            font-size: 11px;
        }
        
        .notes-content {
            font-size: 10px;
            color: #666;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
            gap: 30px;
        }
        
        .signature-box {
            flex: 1;
            text-align: center;
        }
        
        .signature-title {
            font-weight: bold;
            margin-bottom: 25px;
            color: #0a4275;
            font-size: 11px;
        }
        
        .signature-line {
            border-top: 1px solid #0a4275;
            padding-top: 6px;
            font-size: 10px;
            color: #666;
        }
        
        .footer {
            background-color: #0a4275;
            color: white;
            text-align: center;
            padding: 8px 15px;
            font-size: 9px;
            line-height: 1.3;
        }
        
        .status-badge {
            position: absolute;
            top: 8px;
            right: 15px;
            background: #27ae60;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            transform: rotate(15deg);
        }
        
        /* Print-specific styles */
        @media print {
            body {
                background: white !important;
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            
            .voucher-container {
                border: 2px solid #0a4275 !important;
                box-shadow: none !important;
                margin: 0 !important;
                page-break-inside: avoid !important;
                height: auto !important;
                max-height: none !important;
            }
            
            .header {
                background: linear-gradient(135deg, #0a4275, #3498db) !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
            }
            
            .amount-figure {
                background: #0a4275 !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
            }
            
            .status-badge {
                background: #27ae60 !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
            }
            
            .footer {
                background-color: #0a4275 !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
            }
            
            /* Ensure single page */
            * {
                page-break-inside: avoid !important;
            }
        }
        
        /* Screen view only */
        @media screen {
            .voucher-container {
                margin: 20px auto;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
        }
    </style>
</head>
<body>
    <div class="voucher-container">
        <div class="header">
            <div class="voucher-title">PAYMENT VOUCHER</div>
            <div class="voucher-subtitle">Official Payment Documentation</div>
            <div class="status-badge">PAID</div>
        </div>
        
        <div class="company-info">
            <div class="company-name"><?=$company["COMPANY_NAME"]?></div>
            <div class="company-details">
                <?=$company["ADDRESS"]?>, <?=$company["CITY"]?>, <?=$company["STATE"]?>, <?=$company["ZIP"]?><br>
                Phone: <?=$company["PHONE_NO"]?>
            </div>
        </div>
        
        <div class="voucher-body">
            <div class="voucher-info">
                <div class="info-section">
                    <h3>Voucher Details</h3>
                    <div class="info-item">
                        <span class="info-label">Voucher No:</span>
                        <span class="info-value"><?=$master["VCH_NO"]?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date:</span>
                        <span class="info-value"><?= date("d-m-Y", $master["LONGDATE"])?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value" style="color: #27ae60; font-weight: bold;">Completed</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>Payment Info</h3>
                    <div class="info-item">
                        <span class="info-label">Paid By:</span>
                        <span class="info-value"><?=$master["DR_LEDGER_NAME"]?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Reference:</span>
                        <span class="info-value">ON ACCOUNT</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Mode:</span>
                        <span class="info-value">Cash/Transfer</span>
                    </div>
                </div>
            </div>
            
            <div class="recipient-section">
                <div class="recipient-label">Payment Made To:</div>
                <div class="recipient-name"><?=$master["CR_LEDGER_NAME"]?></div>
            </div>
            
            <div class="amount-section">
                <div class="amount-label">Amount Paid:</div>
                <div class="amount-words"><?= Session::convertNumberToWords($master["TOTAL_AMOUNT"])?></div>
                <div class="received-text">Note: <?=$master["NOTES"]?></div>
                <div class="received-text">PAYMENT MADE with acknowledgment</div>
                <div class="amount-figure"><?=Session::getCurrencySymble()?><?= number_format($master["TOTAL_AMOUNT"], 2)?></div>
            </div>
            
            <div class="payment-details">
                <h3>Transaction Details</h3>
                <table class="payment-table">
                    <tr>
                        <td class="payment-label">Paid by:</td>
                        <td class="payment-value"><?=$master["DR_LEDGER_NAME"]?></td>
                        <td class="payment-label">Mode:</td>
                        <td class="payment-value">Cash/Bank</td>
                    </tr>
                    <tr>
                        <td class="payment-label">Reference:</td>
                        <td class="payment-value">ON ACCOUNT</td>
                        <td class="payment-label">Voucher ID:</td>
                        <td class="payment-value"><?=$master["VCH_NO"]?></td>
                    </tr>
                </table>
                <div class="payment-note">
                    Cheque/Draft payments are subject to clearance.
                </div>
            </div>
            
            <?php if(!empty($master["NOTES"])): ?>
            <div class="notes-section">
                <div class="notes-title">Notes:</div>
                <div class="notes-content"><?=$master["NOTES"]?></div>
            </div>
            <?php endif; ?>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-title">Authorized By</div>
                    <div class="signature-line">Authorized Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-title">ACKNOWLEDGED</div>
                    <div class="signature-line">Payee's Signature</div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            This is a computer generated voucher. | Powered by www.dulonerp.com
        </div>
    </div>
</body>
</html>
<?php
$master = $data["master"];
$company = $data["company"];


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Money Receipt - Half A4</title>
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            background-color: #fff;
        }
        .page {
            width: 210mm; /* A4 width */
            height: 297mm; /* A4 height */
            position: relative;
        }
        .half-page {
            width: 210mm; /* Full width of A4 */
            height: 148.5mm; /* Half height of A4 */
            page-break-after: always;
            position: relative;
        }
        .receipt-container {
            border: 2px solid #0a4275;
            border-radius: 8px;
            padding: 15px;
            margin: 10px;
            position: relative;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            background-color: #fff;
            height: calc(148.5mm - 20px);
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0a4275;
            padding-bottom: 8px;
            margin-bottom: 12px;
            background-color: #f8f9fa;
            border-radius: 6px 6px 0 0;
            padding-top: 8px;
        }
        .title {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
            color: #0a4275;
            text-shadow: 1px 1px 1px rgba(0,0,0,0.1);
            letter-spacing: 1px;
        }
        .address {
            font-size: 11px;
            margin: 3px 0;
            color: #444;
        }
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin: 8px 0 3px;
            color: #0a4275;
        }
        .receipt-details {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
            background-color: #f8f9fa;
            padding: 8px;
            border-radius: 6px;
        }
        .recipient {
            margin: 10px 0;
            padding: 6px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #0a4275;
        }
        .amount-section {
            margin: 12px 0;
            padding: 10px;
            border: 1px solid #0a4275;
            border-radius: 6px;
            background-color: #f0f7ff;
            position: relative;
        }
        .amount-words {
            font-weight: bold;
            color: #0a4275;
            font-size: 14px;
            margin: 6px 0;
        }
        .amount-figure {
            font-size: 20px;
            font-weight: bold;
            color: #0a4275;
            position: absolute;
            right: 15px;
            top: -12px;
            background-color: white;
            padding: 4px 12px;
            border: 1px solid #0a4275;
            border-radius: 18px;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        .received-text {
            font-style: italic;
            color: #555;
            font-size: 12px;
        }
        .payment-details {
            margin: 12px 0;
            background-color: #f8f9fa;
            padding: 8px;
            border-radius: 6px;
        }
        .payment-table {
            width: 100%;
            border-collapse: collapse;
        }
        .payment-table td {
            padding: 6px;
            vertical-align: top;
            font-size: 12px;
        }
        .payment-label {
            font-weight: bold;
            color: #555;
            width: 25%;
        }
        .payment-value {
            color: #333;
        }
        .payment-note {
            font-size: 10px;
            font-style: italic;
            margin-top: 6px;
            color: #666;
            text-align: center;
        }
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
        }
        .signature-box {
            width: 45%;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #0a4275;
            margin-top: 25px;
            padding-top: 4px;
            color: #0a4275;
            font-weight: 500;
            font-size: 12px;
        }
        .signature-title {
            font-weight: bold;
            margin-bottom: 5px;
            color: #0a4275;
            font-size: 12px;
        }
        .footer {
            font-size: 9px;
            text-align: center;
            margin-top: 15px;
            font-style: italic;
            color: #777;
            border-top: 1px dashed #ccc;
            padding-top: 8px;
            position: absolute;
            bottom: 15px;
            left: 15px;
            right: 15px;
        }
        .stamp {
            position: absolute;
            right: 40px;
            bottom: 80px;
            transform: rotate(-15deg);
            opacity: 0.5;
            font-size: 16px;
            font-weight: bold;
            color: #0a4275;
            border: 2px solid #0a4275;
            padding: 8px;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .print-instructions {
            background-color: #fffae6;
            border: 1px dashed #e6d292;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 12px;
            display: block;
        }
        .print-instructions h3 {
            margin-top: 0;
            color: #8a6d3b;
        }
        .print-instructions ul {
            margin-bottom: 0;
        }
        @media print {
            .print-instructions {
                display: none;
            }
            .half-page {
                page-break-after: always;
            }
            .receipt-container {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="half-page">
            <div class="receipt-container">
                <div class="header">
                    <div class="title">MONEY RECEIPT</div>
                    <div class="address"><?=$company["ADDRESS"]?>, <?=$company["CITY"]?>, <?=$company["STATE"]?>, <?=$company["ZIP"]?></div>
                    <div class="address">Phone No: <?=$company["PHONE_NO"]?></div>
                    <div class="company-name"><?=$company["COMPANY_NAME"]?></div>
                </div>
                
                <div class="receipt-details">
                    <div>
                        <strong>Voucher No:</strong> <?=$master["VCH_NO"]?>
                    </div>
                    <div>
                        <strong>Date:</strong> <?= date("d-m-Y", $master["LONGDATE"])?>
                    </div>
                </div>
                
                <div class="recipient">
                    <strong>To:</strong> <?=$master["CR_LEDGER_NAME"]?>
                </div>
                
                <div class="amount-section">
                    <div>An amount of</div>
                    <div class="amount-words"><?= Session::convertNumberToWords($master["TOTAL_AMOUNT"])?></div>
                    <div class="received-text">Note: <?=$master["NOTES"]?></div>
                    <div class="received-text">RECEIVED with thanks</div>
                    <div class="amount-figure"><?=Session::getCurrencySymble()?><?= number_format($master["TOTAL_AMOUNT"], 2)?></div>
                </div>
                
                <div class="payment-details">
                    <table class="payment-table">
                        <tr>
                            <td class="payment-label">Paid by:</td>
                            <td class="payment-value"><?=$master["DR_LEDGER_NAME"]?></td>
                            <td class="payment-label">Mode:</td>
                            <td class="payment-value">-</td>
                        </tr>
                        <tr>
                            <td class="payment-label">Ref. Type:</td>
                            <td class="payment-value">ON ACCOUNT</td>
                            <td class="payment-label">Cash Inst. No.:</td>
                            <td class="payment-value">-</td>
                        </tr>
                    </table>
                    <div class="payment-note">Cheque/Draft payment is subject to clearance.</div>
                </div>
                
                <div class="signature-section">
                    <div class="signature-box">
                        <div class="signature-line">Authorised Signature</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-title">RCVD</div>
                        <div class="signature-line">Receiver's Signature</div>
                    </div>
                </div>
                
                <div class="stamp">PAID</div>
                
                <div class="footer">
                    This is a computer generated voucher. | Powered by www.dulonerp.com
                </div>
            </div>
        </div>
    </div>
</body>
</html>
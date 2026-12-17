<?php
// Secure Request
if (!Session::getCompanyId()) { exit("Access Denied"); }

// Data passed from Controller
$reportDateVal = isset($data['date']) ? $data['date'] : date('Y-m-d');
$companyName = Session::getCompanyName();
$reportDateDisplay = date('d-M-Y', strtotime($reportDateVal));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daily Police Report - <?= $reportDateDisplay ?></title>
    <style>
        body { font-family: 'Times New Roman', serif; font-size: 12px; color: #000; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; font-weight: bold; text-transform: uppercase; }
        .sub-header { text-align: center; margin-bottom: 30px; font-size: 14px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; white-space: nowrap; font-size: 11px; }
        
        .loading { text-align: center; padding: 20px; font-style: italic; color: #666; }
        
        @media print {
            button, .loading { display: none; }
            @page { size: landscape; margin: 10mm; }
        }
    </style>
    <script src="/assets/js/jquery-3.7.1.min.js"></script>
</head>
<body>

<div style="text-align: right; margin-bottom: 10px;">
    <button onclick="window.print()" style="padding: 8px 15px; background: #333; color: white; border: none; cursor: pointer;">Print Report</button>
</div>

<div class="header">
    DAILY ARRIVAL REPORT FOR POLICE STATION<br>
    <span style="font-size: 16px;"><?= $companyName ?></span>
</div>

<div class="sub-header">
    <strong>Date of Arrival:</strong> <?= $reportDateDisplay ?>
</div>

<div id="loading-msg" class="loading">Fetching guests from API...</div>

<table id="report-table" style="display:none;">
    <thead>
        <tr>
            <th width="3%">#</th>
            <th width="5%">Room</th>
            <th width="15%">Name of Guest</th>
            <th width="5%">Age</th>
            <th width="5%">Sex</th>
            <th width="8%">Nationality</th>
            <th width="20%">Permanent Address</th>
            <th width="10%">Mobile No</th>
            <th width="10%">ID Proof Type</th>
            <th width="10%">ID Number</th>
            <th width="9%">Check-In Time</th>
        </tr>
    </thead>
    <tbody id="guests-body">
    </tbody>
</table>

<div id="footer-sig" style="margin-top: 50px; display:none;">
    <table style="border: 0; width: 100%;">
        <tr>
            <td style="border: 0; text-align: left; width: 50%;">
                _________________<br>
                Signature of Hotel Manager
            </td>
            <td style="border: 0; text-align: right; width: 50%;">
                _________________<br>
                Station House Officer (Seal)
            </td>
        </tr>
    </table>
</div>

<script>
    $(document).ready(function() {
        loadReportData();
    });

    function loadReportData() {
        $.ajax({
            url: "/api/room_bookings/get_daily_arrivals?date=<?= $reportDateVal ?>",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getAppUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (json.SUCCESS && json.RS) {
                    renderTable(json.RS);
                } else {
                    $('#loading-msg').text("No arrivals found for this date.");
                }
            },
            error: function() {
                $('#loading-msg').text("Error loading data from API.");
            }
        });
    }

    function renderTable(guests) {
        let body = $('#guests-body');
        body.empty();
        
        if (guests.length === 0) {
            body.append('<tr><td colspan="11" style="text-align: center; padding: 20px;">No Arrivals Found for this Date</td></tr>');
        } else {
            guests.forEach((g, i) => {
                let gender = g.GENDER ? g.GENDER.substring(0, 1) : 'M';
                let nationality = g.NATIONALITY || 'Indian';
                let checkInTime = g.CHECK_IN_TIME ? new Date('2024-01-01 ' + g.CHECK_IN_TIME).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : '12:00 PM';
                
                body.append(`
                    <tr>
                        <td>${i + 1}</td>
                        <td>${g.ROOM_NUMBER}</td>
                        <td>${g.GUEST_NAME}</td>
                        <td>${g.AGE || '-'}</td>
                        <td>${gender}</td>
                        <td>${nationality}</td>
                        <td>${g.ADDRESS || '-'}</td>
                        <td>${g.MOBILE_NUMBER}</td>
                        <td>${g.ID_TYPE || 'Aadhar'}</td>
                        <td>${g.ID_NUMBER || '-'}</td>
                        <td>${checkInTime}</td>
                    </tr>
                `);
            });
        }
        
        $('#loading-msg').hide();
        $('#report-table, #footer-sig').show();
    }
</script>

</body>
</html>

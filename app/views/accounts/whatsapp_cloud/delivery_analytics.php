<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper"><div class="content" style="padding:0;border-radius:0;">
    <div class="page-header" style="padding:10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0 <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>;margin-bottom:0;">
        <div class="add-item d-flex"><div class="page-title"><h4>WhatsApp Cloud Delivery Analytics</h4><h6>Delivery, read and failure performance by template</h6></div></div>
        <ul class="table-top-head">
            <li class="me-2"><a href="/tally/whatsapp_cloud_outbox" data-bs-toggle="tooltip" title="Outbox"><i class="ti ti-send"></i></a></li>
            <li class="me-2"><a href="/tally/whatsapp_cloud_inbox" data-bs-toggle="tooltip" title="Inbox"><i class="ti ti-inbox"></i></a></li>
            <li class="me-2"><a id="refresh_report" data-bs-toggle="tooltip" title="Refresh"><i class="ti ti-refresh"></i></a></li>
            <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
        </ul>
    </div>
    <div class="row g-3 p-3" id="summary_cards"></div>
    <div class="row g-3 px-3 pb-3">
        <div class="col-xl-8"><div class="card no-search" style="border-radius:0;"><div class="card-header"><h5 class="mb-0">By Template</h5></div><div class="card-body p-0"><div class="table-responsive"><table class="table"><thead class="thead-light"><tr><th>Template</th><th>Total</th><th>Sent</th><th>Delivered</th><th>Read</th><th>Failed</th><th>Delivery %</th><th>Read %</th></tr></thead><tbody id="template_rows"></tbody></table></div></div></div></div>
        <div class="col-xl-4"><div class="card no-search" style="border-radius:0;"><div class="card-header"><h5 class="mb-0">Failure Reasons</h5></div><div class="card-body p-0"><div class="table-responsive"><table class="table"><thead class="thead-light"><tr><th>Reason</th><th>Total</th></tr></thead><tbody id="failure_rows"></tbody></table></div></div></div></div>
    </div>
    <div class="card no-search mx-3" style="border-radius:0;"><div class="card-header"><h5 class="mb-0">Recent Messages</h5></div><div class="card-body p-0"><div class="table-responsive"><table class="table"><thead class="thead-light"><tr><th>ID</th><th>To</th><th>Template</th><th>Status</th><th>Provider ID</th><th>Error</th><th>Sent</th><th>Delivered</th><th>Read</th></tr></thead><tbody id="recent_rows"></tbody></table></div></div></div>
</div><?php require view_path . "/global/company_footer.php"; ?></div>
<?php require view_path . "/global/footer.php"; ?>
<script>
const apiHeaders=()=>({'Authorization':'Bearer <?= Session::getAppKey() ?>','mid':<?= Session::getCompanyId() ?>,'uid':<?= Session::getAppUserId() ?>,'channel':'WEB','request-on':Date.now()}); const esc=v=>$('<div>').text(v==null?'':v).html(); const n=v=>parseInt(v||0); const fmt=s=>{s=n(s);return s?new Date(s*1000).toLocaleString():'-';}; const pct=v=>(parseFloat(v||0)).toFixed(2)+'%';
$(document).ready(()=>{loadReport();$(document).on('click','#refresh_report',loadReport);});
const loadReport=()=>$.ajax({url:'/api/whatsapp_cloud/delivery_analytics',type:'GET',headers:apiHeaders(),success:r=>{const j=JSON.parse(r); if(parseInt(j.SUCCESS)<=0){toastr.warning(j.MASSAGE||'Unable to load analytics');return;} render(j.RS||{});},error:()=>toastr.error('Unable to load analytics')});
const render=rs=>{const s=rs.SUMMARY||{}; const cards=[['Total',s.TOTAL,'primary'],['Sent',s.SENT,'info'],['Delivered',s.DELIVERED,'success'],['Read',s.READ_COUNT,'success'],['Failed',s.FAILED,n(s.FAILED)?'danger':'success'],['Delivery Rate',pct(s.DELIVERY_RATE),'primary'],['Read Rate',pct(s.READ_RATE),'primary']]; let h=''; cards.forEach(c=>h+=`<div class="col-xl col-md-3 col-sm-6"><div class="card h-100" style="border-radius:0;"><div class="card-body"><div class="text-muted small">${esc(c[0])}</div><div class="fs-5 fw-bold text-${c[2]}">${esc(c[1])}</div></div></div></div>`); $('#summary_cards').html(h);
h=''; (rs.BY_TEMPLATE||[]).forEach(x=>h+=`<tr><td>${esc(x.TEMPLATE_NAME||'-')}</td><td>${n(x.TOTAL)}</td><td>${n(x.SENT)}</td><td>${n(x.DELIVERED)}</td><td>${n(x.READ_COUNT)}</td><td>${n(x.FAILED)}</td><td>${pct(x.DELIVERY_RATE)}</td><td>${pct(x.READ_RATE)}</td></tr>`); $('#template_rows').html(h||'<tr><td colspan="8" class="text-center text-muted">No template data.</td></tr>');
h=''; (rs.FAILURES||[]).forEach(x=>h+=`<tr><td>${esc(x.LAST_ERROR||'Unknown')}</td><td>${n(x.TOTAL)}</td></tr>`); $('#failure_rows').html(h||'<tr><td colspan="2" class="text-center text-muted">No failures.</td></tr>');
h=''; (rs.RECENT||[]).forEach(x=>h+=`<tr><td>${esc(x.ID)}</td><td>${esc(x.TO_NUMBER)}</td><td>${esc(x.TEMPLATE_NAME)}</td><td>${esc(x.STATUS)}</td><td>${esc(x.PROVIDER_MESSAGE_ID)}</td><td>${esc(x.LAST_ERROR)}</td><td>${fmt(x.SENT_ON)}</td><td>${fmt(x.DELIVERED_ON)}</td><td>${fmt(x.READ_ON)}</td></tr>`); $('#recent_rows').html(h||'<tr><td colspan="9" class="text-center text-muted">No messages.</td></tr>');};
</script>

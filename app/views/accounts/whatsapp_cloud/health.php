<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper"><div class="content" style="padding:0;border-radius:0;">
    <div class="page-header" style="padding:10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0 <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>;margin-bottom:0;">
        <div class="add-item d-flex"><div class="page-title"><h4>WhatsApp Cloud Health</h4><h6>Readiness checks for templates, outbox delivery and webhook processing</h6></div></div>
        <ul class="table-top-head">
            <li class="me-2"><a href="/tally/whatsapp_cloud_outbox" data-bs-toggle="tooltip" title="Outbox"><i class="ti ti-send"></i></a></li>
            <li class="me-2"><a id="refresh_report" data-bs-toggle="tooltip" title="Refresh"><i class="ti ti-refresh"></i></a></li>
            <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
        </ul>
    </div>
    <div class="row g-3 p-3" id="health_cards"></div>
    <div class="px-3 pb-3" id="health_alert"></div>
    <div class="card no-search mx-3" style="border-radius:0;"><div class="card-header"><h5 class="mb-0">Checks</h5></div><div class="card-body p-0"><div class="table-responsive">
        <table class="table"><thead class="thead-light"><tr><th>Check</th><th>Status</th><th>Message</th><th>Action</th></tr></thead><tbody id="checks_body"></tbody></table>
    </div></div></div>
</div><?php require view_path . "/global/company_footer.php"; ?></div>
<?php require view_path . "/global/footer.php"; ?>
<script>
const apiHeaders=()=>({'Authorization':'Bearer <?= Session::getAppKey() ?>','mid':<?= Session::getCompanyId() ?>,'uid':<?= Session::getAppUserId() ?>,'channel':'WEB','request-on':Date.now()});
const esc=v=>$('<div>').text(v==null?'':v).html(); const n=v=>parseInt(v||0); const fmt=s=>{s=n(s);return s?new Date(s*1000).toLocaleString():'-';};
const badge=s=>{s=(s||'WARNING').toUpperCase();let c=s==='GOOD'?'bg-success':(s==='ERROR'?'bg-danger':'bg-warning');return `<span class="badge ${c}">${esc(s)}</span>`;};
$(document).ready(()=>{loadHealth();$(document).on('click','#refresh_report',loadHealth);});
const loadHealth=()=>$.ajax({url:'/api/whatsapp_cloud/health',type:'GET',headers:apiHeaders(),success:r=>{const j=JSON.parse(r); if(parseInt(j.SUCCESS)<=0){toastr.warning(j.MASSAGE||'Unable to load health');return;} render(j.RS||{});},error:()=>toastr.error('Unable to load WhatsApp health')});
const render=rs=>{const m=rs.METRICS||{}; const cards=[['Templates',m.TEMPLATES,'primary'],['Outbox',m.OUTBOX_TOTAL,'primary'],['Failed',m.OUTBOX_FAILED,n(m.OUTBOX_FAILED)?'danger':'success'],['Pending',m.OUTBOX_PENDING,n(m.OUTBOX_PENDING)?'warning':'success'],['Delivered',m.DELIVERED,'success'],['Last Webhook',fmt(m.LAST_WEBHOOK_ON),n(m.LAST_WEBHOOK_ON)?'success':'warning']]; let h=''; cards.forEach(c=>h+=`<div class="col-xl-2 col-md-4 col-sm-6"><div class="card h-100" style="border-radius:0;"><div class="card-body"><div class="text-muted small">${esc(c[0])}</div><div class="fs-5 fw-bold text-${c[2]}">${esc(c[1])}</div></div></div></div>`); $('#health_cards').html(h); const st=(rs.OVERALL_STATUS||'WARNING').toUpperCase(); $('#health_alert').html(`<div class="alert ${st==='GOOD'?'alert-success':(st==='ERROR'?'alert-danger':'alert-warning')} mb-0"><strong>${esc(st)}</strong> - WhatsApp Cloud operational checks loaded.</div>`); h=''; (rs.CHECKS||[]).forEach(r=>h+=`<tr><td>${esc(r.TITLE)}</td><td>${badge(r.STATUS)}</td><td>${esc(r.MESSAGE)}</td><td>${r.URL ? `<a class="btn btn-sm btn-outline-primary" href="${esc(r.URL)}">Open</a>` : ''}</td></tr>`); $('#checks_body').html(h||'<tr><td colspan="4" class="text-center text-muted">No checks.</td></tr>');};
</script>

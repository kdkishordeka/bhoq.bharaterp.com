<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper"><div class="content" style="padding:0;border-radius:0;">
    <div class="page-header" style="padding:10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0 <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>;margin-bottom:0;">
        <div class="add-item d-flex"><div class="page-title"><h4>WhatsApp Cloud Inbox</h4><h6>Customer replies grouped by phone number</h6></div></div>
        <ul class="table-top-head">
            <li class="me-2"><a href="/tally/whatsapp_cloud_outbox" data-bs-toggle="tooltip" title="Outbox"><i class="ti ti-send"></i></a></li>
            <li class="me-2"><a href="/tally/whatsapp_cloud_webhooks" data-bs-toggle="tooltip" title="Webhooks"><i class="ti ti-webhook"></i></a></li>
            <li class="me-2"><a id="refresh_report" data-bs-toggle="tooltip" title="Refresh"><i class="ti ti-refresh"></i></a></li>
            <li><a data-bs-toggle="tooltip" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
        </ul>
    </div>
    <div class="card no-search m-3" style="border-radius:0;">
        <div class="card-header"><div class="row g-2"><div class="col-md-6"><input class="form-control" id="SEARCH" placeholder="Search phone, provider id, message"></div><div class="col-md-2"><button class="btn btn-primary" id="load_btn">Load</button></div></div></div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table"><thead class="thead-light"><tr><th>Phone</th><th>Latest Reply</th><th>Status</th><th>Messages</th><th>Latest On</th><th>Action</th></tr></thead><tbody id="rows"></tbody></table></div></div>
    </div>
</div><?php require view_path . "/global/company_footer.php"; ?></div>
<div class="modal fade" id="threadModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="thread_title">Conversation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="table-responsive"><table class="table"><thead class="thead-light"><tr><th>Received</th><th>Type</th><th>Message</th><th>Provider ID</th><th>Process</th></tr></thead><tbody id="thread_rows"></tbody></table></div></div></div></div></div>
<?php require view_path . "/global/footer.php"; ?>
<script>
let inboxRows=[]; const apiHeaders=()=>({'Authorization':'Bearer <?= Session::getAppKey() ?>','mid':<?= Session::getCompanyId() ?>,'uid':<?= Session::getAppUserId() ?>,'channel':'WEB','request-on':Date.now()}); const esc=v=>$('<div>').text(v==null?'':v).html(); const fmt=s=>{s=parseInt(s||0);return s?new Date(s*1000).toLocaleString():'-';};
$(document).ready(()=>{loadRows();$(document).on('click','#refresh_report,#load_btn',loadRows);$(document).on('click','.view-thread',function(){openThread($(this).data('idx'));});});
const loadRows=()=>$.ajax({url:'/api/whatsapp_cloud/inbox',type:'POST',headers:apiHeaders(),data:{SEARCH:$('#SEARCH').val()},success:r=>{const j=JSON.parse(r); inboxRows=j.RS||[]; $('#rows').html(inboxRows.map((x,i)=>`<tr><td><strong>${esc(x.FROM_NUMBER)}</strong></td><td>${esc(x.LATEST_MESSAGE||'-')}</td><td>${esc(x.LATEST_STATUS)}</td><td>${esc(x.MESSAGE_COUNT)}</td><td>${fmt(x.LATEST_RECEIVED_ON)}</td><td><button class="btn btn-sm btn-outline-primary view-thread" data-idx="${i}">Open</button></td></tr>`).join('')||'<tr><td colspan="6" class="text-center text-muted">No inbox messages.</td></tr>');},error:()=>toastr.error('Unable to load inbox')});
const openThread=idx=>{const row=inboxRows[idx]||{}; $('#thread_title').text('Conversation: '+(row.FROM_NUMBER||'')); const events=row.EVENTS||[]; $('#thread_rows').html(events.map(e=>`<tr><td>${fmt(e.RECEIVED_ON)}</td><td>${esc(e.EVENT_TYPE)}</td><td>${esc(e.MESSAGE_TEXT||'-')}</td><td>${esc(e.PROVIDER_MESSAGE_ID)}</td><td>${esc(e.PROCESS_STATUS)}</td></tr>`).join('')||'<tr><td colspan="5" class="text-center text-muted">No messages.</td></tr>'); $('#threadModal').modal('show');};
</script>

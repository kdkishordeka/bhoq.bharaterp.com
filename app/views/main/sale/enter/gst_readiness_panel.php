<?php if (!empty($data['gst_readiness_url'])) {
    $gstReadinessUrl = htmlspecialchars($data['gst_readiness_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <section class="card mx-2 mx-md-3 my-3" aria-labelledby="gst-sale-eligibility-title" data-gst-sale-readiness="<?= $gstReadinessUrl ?>">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h5 mb-0" id="gst-sale-eligibility-title">GST document eligibility</h2>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-gst-sale-refresh hidden>Recheck saved voucher</button>
            </div>
            <div data-gst-sale-result aria-live="polite"></div>
            <a href="<?= $gstReadinessUrl ?>" data-gst-sale-fallback>Open GST eligibility details</a>
        </div>
    </section>
    <script src="/assets/js/gst-sale-readiness.js" defer></script>
<?php } ?>

<?php if (!empty($company["COMPANY_LOGO"])): ?>
    <img src="<?= htmlspecialchars($company["COMPANY_LOGO"], ENT_QUOTES, "UTF-8") ?>"
         alt="Company logo" style="max-width: 100px; max-height: 60px; margin-bottom: 4px;">
<?php endif; ?>

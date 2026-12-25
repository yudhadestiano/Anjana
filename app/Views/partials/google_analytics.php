<?php
$googleTagId = \App\Libraries\AnjanaCms::getGoogleAnalyticsId();
if ($googleTagId === '') {
    return;
}
$isGtmTag = str_starts_with($googleTagId, 'GTM-');
?>
<?php if ($isGtmTag): ?>
<!-- Google Analytics / Tag (<?= esc($googleTagId) ?>) -->
<script async src="https://www.googletagmanager.com/gtm.js?id=<?= esc($googleTagId, 'url') ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
<?php else: ?>
<!-- Google Analytics 4 (<?= esc($googleTagId) ?>) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($googleTagId, 'url') ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '<?= esc($googleTagId, 'js') ?>');
</script>
<?php endif; ?>

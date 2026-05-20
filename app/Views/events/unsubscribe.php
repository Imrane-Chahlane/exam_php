<?php $title = 'Desinscription - EventHub Pro'; require __DIR__ . '/../layouts/header.php'; ?>
<main class="unsubscribe-page">
  <section class="unsubscribe-card">
    <h1>EventHub Pro</h1>
    <p class="<?php echo !empty($success) ? 'ok' : 'error'; ?>">
      <?php echo htmlspecialchars($message ?? '', ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <a href="/eventhub-pro/index.php">Retour aux evenements</a>
  </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>

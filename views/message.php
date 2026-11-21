<section class="auth-card message-card">
    <h1><?= ps($title ?? '') ?></h1>
    <p><?= ps($message ?? '') ?></p>
    <?php if (isset($link, $linkLabel)): ?>
        <a href="<?= ps($link) ?>" class="btn"><?= ps($linkLabel) ?></a>
    <?php endif; ?>
</section>

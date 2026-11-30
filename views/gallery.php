<?php
/** @var Image[] $images */
?>
<section class="hero">
    <h1>Bienvenue sur Camagru</h1>
    <p>Prends une photo, ajoute un cadre, partage-la.</p>
</section>

<?php if ($images === []): ?>
    <p class="empty-state">Aucune photo pour l'instant.</p>
<?php else: ?>
    <?= render_partial('partials/image_grid', ['images' => $images]) ?>
<?php endif; ?>

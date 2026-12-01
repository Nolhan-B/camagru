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
    <div class="feed" id="feed">
        <?php foreach ($images as $image): ?>
            <?= render_partial('partials/post', ['image' => $image]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

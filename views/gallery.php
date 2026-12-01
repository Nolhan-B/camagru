<?php
/** @var array<int, array{image: Image, liked: bool, comments: Comment[]}> $posts */
?>
<section class="hero">
    <h1>Bienvenue sur Camagru</h1>
    <p>Prends une photo, ajoute un cadre, partage-la.</p>
</section>

<?php if ($posts === []): ?>
    <p class="empty-state">Aucune photo pour l'instant.</p>
<?php else: ?>
    <div class="feed" id="feed">
        <?php foreach ($posts as $post): ?>
            <?= render_partial('partials/post', $post) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
/**
 * @var array<int, array{image: Image, liked: bool, comments: Comment[]}> $posts
 * @var int $page
 * @var int $totalPages
 */
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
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
            <?= render_partial('partials/post', $post + ['page' => $page]) ?>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination de la galerie">
            <?php if ($page > 1): ?>
                <a href="/?page=<?= $page - 1 ?>" rel="prev" class="btn btn-small btn-outline">← Précédent</a>
            <?php endif; ?>
            <span class="pagination-status">Page <?= $page ?> sur <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="/?page=<?= $page + 1 ?>" rel="next" class="btn btn-small btn-outline">Suivant →</a>
            <?php endif; ?>
            <span class="pagination-loader" aria-hidden="true">Chargement…</span>
        </nav>
    <?php endif; ?>
<?php endif; ?>

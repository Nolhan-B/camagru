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
    <h1>Welcome to Camagru</h1>
    <p>Take a photo, add a frame, share it.</p>
</section>

<?php if ($posts === []): ?>
    <p class="empty-state">No photos yet.</p>
<?php else: ?>
    <div class="feed" id="feed">
        <?php foreach ($posts as $post): ?>
            <?= render_partial('partials/post', $post + ['page' => $page]) ?>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Gallery pagination">
            <?php if ($page > 1): ?>
                <a href="/?page=<?= $page - 1 ?>" rel="prev" class="btn btn-small btn-outline">← Previous</a>
            <?php endif; ?>
            <span class="pagination-status">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="/?page=<?= $page + 1 ?>" rel="next" class="btn btn-small btn-outline">Next →</a>
            <?php endif; ?>
            <span class="pagination-loader" aria-hidden="true">Loading…</span>
        </nav>
    <?php endif; ?>
<?php endif; ?>

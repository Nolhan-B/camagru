<?php
/** @var Image[] $images */
?>
<ul class="image-grid">
    <?php foreach ($images as $image): ?>
        <li class="image-card">
            <a href="/image?id=<?= ps($image->uuid) ?>" class="image-card-link">
                <img src="<?= ps($image->url()) ?>" alt="Photo de <?= ps($image->authorUsername) ?>" loading="lazy">
            </a>
            <div class="image-card-meta">
                <a href="/users?id=<?= ps($image->authorUuid) ?>" class="image-author"><?= ps($image->authorUsername) ?></a>
                <span class="image-stats">
                    <span title="J'aime">♥ <?= $image->likeCount ?></span>
                    <span title="Commentaires">💬 <?= $image->commentCount ?></span>
                </span>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

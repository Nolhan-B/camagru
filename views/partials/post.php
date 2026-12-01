<?php
/** @var Image $image */
?>
<article class="post">
    <header class="post-header">
        <a href="/users?id=<?= ps($image->authorUuid) ?>" class="image-author"><?= ps($image->authorUsername) ?></a>
        <time datetime="<?= ps($image->createdAt) ?>"><?= ps(format_date($image->createdAt)) ?></time>
    </header>
    <a href="/image?id=<?= ps($image->uuid) ?>" class="post-image">
        <img src="<?= ps($image->url()) ?>" alt="Photo de <?= ps($image->authorUsername) ?>" loading="lazy">
    </a>
    <footer class="post-footer">
        <a href="/image?id=<?= ps($image->uuid) ?>" title="J'aime">♥ <?= $image->likeCount ?></a>
        <a href="/image?id=<?= ps($image->uuid) ?>#comments" title="Commentaires">💬 <?= $image->commentCount ?></a>
    </footer>
</article>

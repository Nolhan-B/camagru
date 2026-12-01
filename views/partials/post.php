<?php
/**
 * @var Image $image
 * @var bool $liked
 * @var Comment[] $comments latest comments only (see GalleryController::PREVIEW_COMMENTS)
 */
$loggedIn = current_user() !== null;
$imageLink = '/image?id=' . $image->uuid;
?>
<article class="post" id="post-<?= ps($image->uuid) ?>">
    <header class="post-header">
        <a href="/users?id=<?= ps($image->authorUuid) ?>" class="image-author"><?= ps($image->authorUsername) ?></a>
        <time datetime="<?= ps($image->createdAt) ?>"><?= ps(format_date($image->createdAt)) ?></time>
    </header>

    <a href="<?= ps($imageLink) ?>" class="post-image">
        <img src="<?= ps($image->url()) ?>" alt="Photo de <?= ps($image->authorUsername) ?>" loading="lazy">
    </a>

    <div class="post-actions">
        <?php if ($loggedIn): ?>
            <form method="post" action="/image/like">
                <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                <input type="hidden" name="from" value="feed">
                <button type="submit" class="post-like<?= $liked ? ' is-liked' : '' ?>"
                        aria-pressed="<?= $liked ? 'true' : 'false' ?>"
                        title="<?= $liked ? 'Je n\'aime plus' : 'J\'aime' ?>">♥ <?= $image->likeCount ?></button>
            </form>
        <?php else: ?>
            <span class="post-like" title="J'aime">♥ <?= $image->likeCount ?></span>
        <?php endif; ?>
        <a href="<?= ps($imageLink) ?>#comments" class="post-comment-count" title="Commentaires">💬 <?= $image->commentCount ?></a>
    </div>

    <?php if ($comments !== []): ?>
        <ul class="post-comments">
            <?php foreach ($comments as $comment): ?>
                <li>
                    <a href="/users?id=<?= ps($comment->authorUuid) ?>" class="post-comment-author"><?= ps($comment->authorUsername) ?></a>
                    <span class="post-comment-content"><?= ps($comment->content) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($image->commentCount > count($comments)): ?>
        <a href="<?= ps($imageLink) ?>#comments" class="post-more">Voir les <?= $image->commentCount ?> commentaires</a>
    <?php endif; ?>

    <?php if ($loggedIn): ?>
        <form method="post" action="/image/comment" class="post-comment-form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
            <input type="hidden" name="from" value="feed">
            <input type="text" name="content" maxlength="<?= CommentValidator::MAX_LENGTH ?>"
                   placeholder="Ajouter un commentaire…" aria-label="Ajouter un commentaire" required>
            <button type="submit">Publier</button>
        </form>
    <?php endif; ?>
</article>

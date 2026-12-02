<?php
/**
 * @var Image $image
 * @var bool $liked
 * @var Comment[] $comments latest comments only (see GalleryController::PREVIEW_COMMENTS)
 * @var ?int $page gallery page the post is shown on, to come back to it after a like/comment
 */
$loggedIn = current_user() !== null;
$page = $page ?? null;
$imageLink = '/image?id=' . $image->uuid;
?>
<article class="post" id="post-<?= ps($image->uuid) ?>">
    <header class="post-header">
        <a href="/users?id=<?= ps($image->authorUuid) ?>" class="image-author"><?= ps($image->authorUsername) ?></a>
        <time datetime="<?= ps($image->createdAt) ?>"><?= ps(format_date($image->createdAt)) ?></time>
    </header>

    <a href="<?= ps($imageLink) ?>" class="post-image">
        <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo de <?= ps($image->authorUsername) ?>" loading="lazy">
    </a>

    <div class="post-actions">
        <?php if ($loggedIn): ?>
            <form method="post" action="/image/like">
                <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                <input type="hidden" name="from" value="feed">
                <?php if ($page !== null): ?>
                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                <?php endif; ?>
                <button type="submit" class="post-like<?= $liked ? ' is-liked' : '' ?>"
                        aria-pressed="<?= $liked ? 'true' : 'false' ?>"
                        title="<?= $liked ? 'Je n\'aime plus' : 'J\'aime' ?>">♥ <?= $image->likeCount ?></button>
            </form>
        <?php else: ?>
            <a href="/login" class="post-like" title="Connecte-toi pour aimer">♥ <?= $image->likeCount ?></a>
        <?php endif; ?>
        <a href="<?= ps($imageLink) ?>#comments" class="post-comment-count" title="Commentaires">💬 <?= $image->commentCount ?></a>
    </div>

    <?= render_partial('partials/share', ['image' => $image]) ?>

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
            <?php if ($page !== null): ?>
                <input type="hidden" name="page" value="<?= (int) $page ?>">
            <?php endif; ?>
            <input type="text" name="content" maxlength="<?= CommentValidator::MAX_LENGTH ?>"
                   placeholder="Ajouter un commentaire…" aria-label="Ajouter un commentaire" required>
            <button type="submit">Publier</button>
        </form>
    <?php else: ?>
        <p class="post-login"><a href="/login">Connecte-toi</a> pour aimer et commenter.</p>
    <?php endif; ?>
</article>

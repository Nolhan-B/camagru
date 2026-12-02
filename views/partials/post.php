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
        <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo by <?= ps($image->authorUsername) ?>" loading="lazy">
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
                        title="<?= $liked ? 'Unlike' : 'Like' ?>">♥ <?= $image->likeCount ?></button>
            </form>
        <?php else: ?>
            <a href="/login" class="post-like" title="Log in to like">♥ <?= $image->likeCount ?></a>
        <?php endif; ?>
        <a href="<?= ps($imageLink) ?>#comments" class="post-comment-count" title="Comments">💬 <?= $image->commentCount ?></a>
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
        <a href="<?= ps($imageLink) ?>#comments" class="post-more">View all <?= $image->commentCount ?> comments</a>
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
                   placeholder="Add a comment…" aria-label="Add a comment" required>
            <button type="submit">Post</button>
        </form>
    <?php else: ?>
        <p class="post-login"><a href="/login">Log in</a> to like and comment.</p>
    <?php endif; ?>
</article>

<?php
/**
 * @var Image $image
 * @var Comment[] $comments
 * @var bool $liked
 * @var bool $loggedIn
 * @var ?string $commentError
 * @var string $oldComment
 */
?>
<article class="image-page">
    <figure class="image-full">
        <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo by <?= ps($image->authorUsername) ?>">
    </figure>

    <div class="image-details">
        <header class="image-header">
            <a href="/users?id=<?= ps($image->authorUuid) ?>" class="image-author"><?= ps($image->authorUsername) ?></a>
            <time datetime="<?= ps($image->createdAt) ?>"><?= ps(format_date($image->createdAt)) ?></time>
        </header>

        <div class="like-row">
            <?php if ($loggedIn): ?>
                <form method="post" action="/image/like">
                    <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                    <button type="submit" class="btn btn-small <?= $liked ? '' : 'btn-outline' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>">
                        ♥ <?= $liked ? 'Liked' : 'Like' ?>
                    </button>
                </form>
            <?php endif; ?>
            <span class="like-count"><?= $image->likeCount ?> like<?= $image->likeCount === 1 ? '' : 's' ?></span>
        </div>

        <?= render_partial('partials/share', ['image' => $image]) ?>

        <section id="comments" class="comments">
            <h2>Comments (<?= count($comments) ?>)</h2>

            <?php if ($comments === []): ?>
                <p class="empty-state">No comments yet.</p>
            <?php else: ?>
                <ul class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <li class="comment">
                            <div class="comment-meta">
                                <a href="/users?id=<?= ps($comment->authorUuid) ?>"><?= ps($comment->authorUsername) ?></a>
                                <time datetime="<?= ps($comment->createdAt) ?>"><?= ps(format_date($comment->createdAt)) ?></time>
                            </div>
                            <p class="comment-content"><?= ps($comment->content) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($loggedIn): ?>
                <form method="post" action="/image/comment" class="form comment-form">
                    <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                    <div class="field">
                        <label for="content">Add a comment</label>
                        <textarea id="content" name="content" rows="3"
                                  maxlength="<?= CommentValidator::MAX_LENGTH ?>" required><?= ps($oldComment) ?></textarea>
                        <?php if ($commentError !== null): ?>
                            <small class="field-error"><?= ps($commentError) ?></small>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn">Post</button>
                </form>
            <?php else: ?>
                <p class="auth-switch"><a href="/login">Log in</a> to like and comment.</p>
            <?php endif; ?>
        </section>
    </div>
</article>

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
        <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo de <?= ps($image->authorUsername) ?>">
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
                        ♥ <?= $liked ? 'Aimé' : 'J\'aime' ?>
                    </button>
                </form>
            <?php endif; ?>
            <span class="like-count"><?= $image->likeCount ?> j'aime</span>
        </div>

        <?= render_partial('partials/share', ['image' => $image]) ?>

        <section id="comments" class="comments">
            <h2>Commentaires (<?= count($comments) ?>)</h2>

            <?php if ($comments === []): ?>
                <p class="empty-state">Pas encore de commentaire.</p>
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
                        <label for="content">Ajouter un commentaire</label>
                        <textarea id="content" name="content" rows="3"
                                  maxlength="<?= CommentValidator::MAX_LENGTH ?>" required><?= ps($oldComment) ?></textarea>
                        <?php if ($commentError !== null): ?>
                            <small class="field-error"><?= ps($commentError) ?></small>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn">Publier</button>
                </form>
            <?php else: ?>
                <p class="auth-switch"><a href="/login">Connecte-toi</a> pour aimer et commenter.</p>
            <?php endif; ?>
        </section>
    </div>
</article>

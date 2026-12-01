<?php
/**
 * @var string $username
 * @var bool $isMe
 * @var Image[] $images
 * @var Comment[] $comments
 */
?>
<section class="user-profile">
    <header class="profile-header">
        <div>
            <h1><?= ps($username) ?></h1>
            <p class="auth-subtitle">
                <?= count($images) ?> photo<?= count($images) > 1 ? 's' : '' ?>
                · <?= count($comments) ?> commentaire<?= count($comments) > 1 ? 's' : '' ?>
            </p>
        </div>
        <?php if ($isMe): ?>
            <a href="/profile" class="btn btn-small btn-outline">Paramètres</a>
        <?php endif; ?>
    </header>

    <section class="user-section">
        <h2>Photos</h2>
        <?php if ($images === []): ?>
            <p class="empty-state">Aucune photo publiée.</p>
        <?php else: ?>
            <?= render_partial('partials/image_grid', ['images' => $images]) ?>
        <?php endif; ?>
    </section>

    <section class="user-section">
        <h2>Commentaires</h2>
        <?php if ($comments === []): ?>
            <p class="empty-state">Aucun commentaire.</p>
        <?php else: ?>
            <ul class="user-comments">
                <?php foreach ($comments as $comment): ?>
                    <li class="user-comment">
                        <a href="/image?id=<?= ps($comment->imageUuid) ?>" class="user-comment-thumb">
                            <img src="<?= ps(image_url($comment->imageUuid)) ?>" alt="Photo commentée" loading="lazy">
                        </a>
                        <div>
                            <time class="user-comment-date" datetime="<?= ps($comment->createdAt) ?>"><?= ps(format_date($comment->createdAt)) ?></time>
                            <p class="comment-content"><?= ps($comment->content) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</section>

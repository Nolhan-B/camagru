<?php
/**
 * @var array<string, string> $overlays name (public/overlays/<name>.png) => label
 * @var Image[] $images the user's own images, newest first
 */
?>
<div class="editor" id="editor">
    <section class="editor-main">
        <h1>Créer une photo</h1>

        <p class="alert alert-error" id="editor-error" role="alert" hidden></p>
        <noscript><p class="alert alert-error">Active JavaScript pour créer une photo.</p></noscript>

        <form method="post" action="/editor" enctype="multipart/form-data" id="editor-form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

            <div class="editor-stage">
                <video id="editor-video" autoplay playsinline muted hidden></video>
                <canvas id="editor-canvas" width="800" height="600" hidden></canvas>
                <img id="editor-overlay" class="editor-overlay" alt="" hidden>

                <div class="editor-choice" id="editor-choice">
                    <p>Comment veux-tu ajouter ta photo ?</p>
                    <button type="button" class="btn" id="editor-use-webcam">Utiliser ma webcam</button>
                    <button type="button" class="btn btn-outline" id="editor-use-file">Importer une photo</button>
                </div>
            </div>
            <input type="file" id="editor-file" accept="image/*" aria-label="Photo à importer" hidden>

            <fieldset class="editor-overlays">
                <legend>Choisis une image à superposer</legend>
                <?php foreach ($overlays as $name => $label): ?>
                    <label class="editor-overlay-option">
                        <input type="radio" name="overlay" value="<?= ps($name) ?>" autocomplete="off">
                        <img src="/overlays/<?= ps($name) ?>.png" width="800" height="600" alt="">
                        <span><?= ps($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <p class="hint" id="editor-hint">Choisis d'abord une image à superposer.</p>
            <div class="editor-actions">
                <button type="button" class="btn" id="editor-capture" disabled>Prendre la photo</button>
                <button type="submit" class="btn" id="editor-publish" disabled hidden>Publier</button>
                <button type="button" class="btn btn-outline" id="editor-retake" hidden>Reprendre</button>
                <button type="button" class="btn btn-outline" id="editor-back" hidden>Changer de source</button>
            </div>
        </form>
    </section>

    <aside class="editor-side" id="editor-photos">
        <h2>Mes photos</h2>
        <?php if ($images === []): ?>
            <p class="empty-state">Aucune photo pour l'instant.</p>
        <?php else: ?>
            <ul class="editor-thumbs">
                <?php foreach ($images as $image): ?>
                    <li>
                        <a href="/image?id=<?= ps($image->uuid) ?>">
                            <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo du <?= ps(format_date($image->createdAt)) ?>" loading="lazy">
                        </a>
                        <form method="post" action="/image/delete" class="editor-delete">
                            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

<?php
/**
 * @var array<string, string> $overlays name (public/overlays/<name>.png) => label
 * @var Image[] $images the user's own images, newest first
 */
?>
<div class="editor" id="editor">
    <section class="editor-main">
        <h1>Create a photo</h1>

        <p class="alert alert-error" id="editor-error" role="alert" hidden></p>
        <noscript><p class="alert alert-error">Enable JavaScript to create a photo.</p></noscript>

        <form method="post" action="/editor" enctype="multipart/form-data" id="editor-form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

            <div class="editor-stage">
                <video id="editor-video" autoplay playsinline muted hidden></video>
                <canvas id="editor-canvas" width="800" height="600" hidden></canvas>
                <img id="editor-overlay" class="editor-overlay" alt="" hidden>

                <div class="editor-choice" id="editor-choice">
                    <p>How do you want to add your photo?</p>
                    <button type="button" class="btn" id="editor-use-webcam">Use my webcam</button>
                    <button type="button" class="btn btn-outline" id="editor-use-file">Upload a photo</button>
                </div>
            </div>
            <input type="file" id="editor-file" accept="image/*" aria-label="Photo to upload" hidden>

            <fieldset class="editor-overlays">
                <legend>Choose an overlay</legend>
                <?php foreach ($overlays as $name => $label): ?>
                    <label class="editor-overlay-option">
                        <input type="radio" name="overlay" value="<?= ps($name) ?>" autocomplete="off">
                        <img src="/overlays/<?= ps($name) ?>.png" width="800" height="600" alt="">
                        <span><?= ps($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <p class="hint" id="editor-hint">Choose an overlay first.</p>
            <div class="editor-actions">
                <button type="button" class="btn" id="editor-capture" disabled>Take the photo</button>
                <button type="submit" class="btn" id="editor-publish" disabled hidden>Publish</button>
                <button type="button" class="btn btn-outline" id="editor-retake" hidden>Retake</button>
                <button type="button" class="btn btn-outline" id="editor-back" hidden>Change source</button>
            </div>
        </form>
    </section>

    <aside class="editor-side" id="editor-photos">
        <h2>My photos</h2>
        <?php if ($images === []): ?>
            <p class="empty-state">No photos yet.</p>
        <?php else: ?>
            <ul class="editor-thumbs">
                <?php foreach ($images as $image): ?>
                    <li>
                        <a href="/image?id=<?= ps($image->uuid) ?>">
                            <img src="<?= ps($image->url()) ?>" width="800" height="600" alt="Photo from <?= ps(format_date($image->createdAt)) ?>" loading="lazy">
                        </a>
                        <form method="post" action="/image/delete" class="editor-delete">
                            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= ps($image->uuid) ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

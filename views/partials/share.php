<?php
/** @var Image $image */
$shareUrl = absolute_url('/image?id=' . $image->uuid);
$shareText = 'Photo de ' . $image->authorUsername . ' sur Camagru';
// Plain links: no third-party script, so nothing is sent before the click
$shareLinks = [
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?' . http_build_query(['u' => $shareUrl]),
    'X' => 'https://twitter.com/intent/tweet?' . http_build_query(['url' => $shareUrl, 'text' => $shareText]),
    'WhatsApp' => 'https://wa.me/?' . http_build_query(['text' => $shareText . ' ' . $shareUrl]),
];
?>
<details class="share">
    <summary>Partager</summary>
    <div class="share-links">
        <?php foreach ($shareLinks as $network => $link): ?>
            <a href="<?= ps($link) ?>" target="_blank" rel="noopener noreferrer"><?= ps($network) ?></a>
        <?php endforeach; ?>
        <button type="button" class="share-copy" data-url="<?= ps($shareUrl) ?>">Copier le lien</button>
    </div>
</details>

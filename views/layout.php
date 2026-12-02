<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= ps($title ?? 'Camagru') ?> · Camagru</title>
    <?php foreach ($data['og'] ?? [] as $property => $value): ?>
        <meta property="<?= ps($property) ?>" content="<?= ps($value) ?>">
    <?php endforeach; ?>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="brand">Camagru</a>
            <nav class="nav">
                <a href="/">Galerie</a>
                <?php if (current_user() !== null): ?>
                    <a href="/editor">Créer</a>
                    <a href="/profile">Profil</a>
                    <form method="post" action="/logout" class="nav-logout">
                        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
                        <button type="submit">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="/login">Connexion</a>
                    <a href="/register" class="btn btn-small">Inscription</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container site-main">
        <?php if (($flash = take_flash()) !== null): ?>
            <p class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?> flash"><?= ps($flash['message']) ?></p>
        <?php endif; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">Camagru · projet 42</div>
    </footer>

    <script src="/js/app.js"></script>
</body>
</html>

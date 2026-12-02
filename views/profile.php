<?php
/** @var User $user */
$errors = $errors ?? [];
$old = $old ?? [];

$fieldError = function (string $form, string $field) use ($errors): string {
    $message = $errors[$form][$field] ?? null;
    return $message === null ? '' : '<small class="field-error">' . ps($message) . '</small>';
};
?>
<section class="profile">
    <header class="profile-header">
        <div>
            <h1>Mon profil</h1>
            <p class="auth-subtitle">Gère ton compte et tes préférences.</p>
        </div>
        <a href="/users?id=<?= ps($user->uuid) ?>" class="btn btn-small btn-outline">Voir mon profil public</a>
    </header>

    <div class="settings-card">
        <h2>Nom d'utilisateur</h2>
        <form method="post" action="/profile/username" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username"
                       value="<?= ps($old['username'] ?? $user->username) ?>"
                       minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"
                       autocomplete="username" required>
                <small class="hint">3 à 30 caractères : lettres, chiffres et _</small>
                <?= $fieldError('username', 'username') ?>
            </div>
            <button type="submit" class="btn">Enregistrer</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Adresse email</h2>
        <p class="settings-text">Adresse actuelle : <strong><?= ps($user->email) ?></strong></p>
        <?php if ($user->pendingEmail !== null): ?>
            <p class="settings-text">En attente de confirmation : <strong><?= ps($user->pendingEmail) ?></strong></p>
        <?php endif; ?>
        <form method="post" action="/profile/email" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="email">Nouvelle adresse</label>
                <input type="email" id="email" name="email"
                       value="<?= ps($old['email'] ?? '') ?>"
                       maxlength="255" autocomplete="email" required>
                <small class="hint">Un lien de confirmation sera envoyé à cette adresse.</small>
                <?= $fieldError('email', 'email') ?>
            </div>
            <div class="field">
                <label for="email_current_password">Mot de passe actuel</label>
                <input type="password" id="email_current_password" name="current_password"
                       autocomplete="current-password" required>
                <?= $fieldError('email', 'current_password') ?>
            </div>
            <button type="submit" class="btn">Changer d'adresse</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Mot de passe</h2>
        <form method="post" action="/profile/password" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password"
                       autocomplete="current-password" required>
                <?= $fieldError('password', 'current_password') ?>
            </div>
            <div class="field">
                <label for="password">Nouveau mot de passe</label>
                <input type="password" id="password" name="password"
                       minlength="8" autocomplete="new-password" required>
                <small class="hint">8 caractères minimum, avec une majuscule, une minuscule et un chiffre</small>
                <?= $fieldError('password', 'password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirmation</label>
                <input type="password" id="password_confirm" name="password_confirm"
                       autocomplete="new-password" required>
                <?= $fieldError('password', 'password_confirm') ?>
            </div>
            <button type="submit" class="btn">Changer le mot de passe</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Notifications</h2>
        <form method="post" action="/profile/notifications" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <label class="checkbox">
                <input type="checkbox" name="notify_comments" value="1"
                    <?= $user->notifyComments ? 'checked' : '' ?>>
                Recevoir un email quand quelqu'un aime ou commente une de mes photos
            </label>
            <button type="submit" class="btn">Enregistrer</button>
        </form>
    </div>
</section>

<?php
$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="auth-card">
    <h1>Inscription</h1>
    <p class="auth-subtitle">Crée ton compte pour publier et commenter des photos.</p>

    <?php if (isset($errors['global'])): ?>
        <p class="alert alert-error"><?= ps($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="/register" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

        <div class="field">
            <label for="username">Nom d'utilisateur</label>
            <input type="text" id="username" name="username"
                   value="<?= ps($old['username'] ?? '') ?>"
                   minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"
                   autocomplete="username" required>
            <small class="hint">3 à 30 caractères : lettres, chiffres et _</small>
            <?php if (isset($errors['username'])): ?>
                <small class="field-error"><?= ps($errors['username']) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= ps($old['email'] ?? '') ?>"
                   maxlength="255" autocomplete="email" required>
            <?php if (isset($errors['email'])): ?>
                <small class="field-error"><?= ps($errors['email']) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password"
                   minlength="8" autocomplete="new-password" required>
            <small class="hint">8 caractères minimum, avec une majuscule, une minuscule et un chiffre</small>
            <?php if (isset($errors['password'])): ?>
                <small class="field-error"><?= ps($errors['password']) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">Confirmation du mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm"
                   autocomplete="new-password" required>
            <?php if (isset($errors['password_confirm'])): ?>
                <small class="field-error"><?= ps($errors['password_confirm']) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-block">Créer mon compte</button>
    </form>

    <p class="auth-switch">Déjà inscrit ? <a href="/login">Se connecter</a></p>
</section>

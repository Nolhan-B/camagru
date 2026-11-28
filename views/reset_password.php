<?php
$errors = $errors ?? [];
?>
<section class="auth-card">
    <h1>Nouveau mot de passe</h1>
    <p class="auth-subtitle">Choisis ton nouveau mot de passe.</p>

    <form method="post" action="/reset-password" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= ps($token) ?>">

        <div class="field">
            <label for="password">Nouveau mot de passe</label>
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

        <button type="submit" class="btn btn-block">Modifier le mot de passe</button>
    </form>
</section>

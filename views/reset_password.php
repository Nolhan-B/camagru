<?php
$errors = $errors ?? [];
?>
<section class="auth-card">
    <h1>New password</h1>
    <p class="auth-subtitle">Choose your new password.</p>

    <form method="post" action="/reset-password" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= ps($token) ?>">

        <div class="field">
            <label for="password">New password</label>
            <input type="password" id="password" name="password"
                   minlength="8" autocomplete="new-password" required>
            <small class="hint">At least 8 characters, with an uppercase letter, a lowercase letter and a digit</small>
            <?php if (isset($errors['password'])): ?>
                <small class="field-error"><?= ps($errors['password']) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm"
                   autocomplete="new-password" required>
            <?php if (isset($errors['password_confirm'])): ?>
                <small class="field-error"><?= ps($errors['password_confirm']) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-block">Change password</button>
    </form>
</section>

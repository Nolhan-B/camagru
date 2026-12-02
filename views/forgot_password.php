<section class="auth-card">
    <h1>Forgot password</h1>
    <p class="auth-subtitle">Enter your email address and we will send you a link to choose a new password.</p>

    <form method="post" action="/forgot-password" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= ps($oldEmail ?? '') ?>"
                   maxlength="255" autocomplete="email" required>
            <?php if (isset($error)): ?>
                <small class="field-error"><?= ps($error) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-block">Send the link</button>
    </form>

    <p class="auth-switch"><a href="/login">Back to log in</a></p>
</section>

<section class="auth-card">
    <h1>Log in</h1>
    <p class="auth-subtitle">Welcome back.</p>

    <?php if (isset($error)): ?>
        <p class="alert alert-error">
            <?= ps($error) ?>
            <?php if (!empty($unverified)): ?>
                <a href="/resend-verification">Resend the confirmation link</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <form method="post" action="/login" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= ps($oldUsername ?? '') ?>"
                   autocomplete="username" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-block">Log in</button>
    </form>

    <p class="auth-switch"><a href="/forgot-password">Forgot your password?</a></p>
    <p class="auth-switch">No account yet? <a href="/register">Sign up</a></p>
</section>

<section class="auth-card">
    <h1>Connexion</h1>
    <p class="auth-subtitle">Content de te revoir.</p>

    <?php if (isset($error)): ?>
        <p class="alert alert-error">
            <?= ps($error) ?>
            <?php if (!empty($unverified)): ?>
                <a href="/resend-verification">Renvoyer le lien de confirmation</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <form method="post" action="/login" class="form">
        <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">

        <div class="field">
            <label for="username">Nom d'utilisateur</label>
            <input type="text" id="username" name="username"
                   value="<?= ps($oldUsername ?? '') ?>"
                   autocomplete="username" required>
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-block">Se connecter</button>
    </form>

    <p class="auth-switch"><a href="/forgot-password">Mot de passe oublié ?</a></p>
    <p class="auth-switch">Pas encore de compte ? <a href="/register">S'inscrire</a></p>
</section>

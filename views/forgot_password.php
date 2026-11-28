<section class="auth-card">
    <h1>Mot de passe oublié</h1>
    <p class="auth-subtitle">Entre ton adresse email, on t'envoie un lien pour en choisir un nouveau.</p>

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

        <button type="submit" class="btn btn-block">Envoyer le lien</button>
    </form>

    <p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
</section>

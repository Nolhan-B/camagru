<section class="auth-card">
    <h1>Renvoyer le lien</h1>
    <p class="auth-subtitle">Entre l'adresse utilisée à l'inscription, on t'envoie un nouveau lien de confirmation.</p>

    <form method="post" action="/resend-verification" class="form">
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

        <button type="submit" class="btn btn-block">Renvoyer le lien</button>
    </form>

    <p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
</section>

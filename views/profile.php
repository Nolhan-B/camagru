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
            <h1>My profile</h1>
            <p class="auth-subtitle">Manage your account and preferences.</p>
        </div>
        <a href="/users?id=<?= ps($user->uuid) ?>" class="btn btn-small btn-outline">View my public profile</a>
    </header>

    <div class="settings-card">
        <h2>Username</h2>
        <form method="post" action="/profile/username" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= ps($old['username'] ?? $user->username) ?>"
                       minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"
                       autocomplete="username" required>
                <small class="hint">3 to 30 characters: letters, digits and _</small>
                <?= $fieldError('username', 'username') ?>
            </div>
            <button type="submit" class="btn">Save</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Email address</h2>
        <p class="settings-text">Current address: <strong><?= ps($user->email) ?></strong></p>
        <?php if ($user->pendingEmail !== null): ?>
            <p class="settings-text">Awaiting confirmation: <strong><?= ps($user->pendingEmail) ?></strong></p>
        <?php endif; ?>
        <form method="post" action="/profile/email" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="email">New address</label>
                <input type="email" id="email" name="email"
                       value="<?= ps($old['email'] ?? '') ?>"
                       maxlength="255" autocomplete="email" required>
                <small class="hint">A confirmation link will be sent to this address.</small>
                <?= $fieldError('email', 'email') ?>
            </div>
            <div class="field">
                <label for="email_current_password">Current password</label>
                <input type="password" id="email_current_password" name="current_password"
                       autocomplete="current-password" required>
                <?= $fieldError('email', 'current_password') ?>
            </div>
            <button type="submit" class="btn">Change address</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Password</h2>
        <form method="post" action="/profile/password" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <div class="field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password"
                       autocomplete="current-password" required>
                <?= $fieldError('password', 'current_password') ?>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input type="password" id="password" name="password"
                       minlength="8" autocomplete="new-password" required>
                <small class="hint">At least 8 characters, with an uppercase letter, a lowercase letter and a digit</small>
                <?= $fieldError('password', 'password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm"
                       autocomplete="new-password" required>
                <?= $fieldError('password', 'password_confirm') ?>
            </div>
            <button type="submit" class="btn">Change password</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Notifications</h2>
        <form method="post" action="/profile/notifications" class="form">
            <input type="hidden" name="csrf" value="<?= ps(get_csrf_token()) ?>">
            <label class="checkbox">
                <input type="checkbox" name="notify_comments" value="1"
                    <?= $user->notifyComments ? 'checked' : '' ?>>
                Email me when someone likes or comments on one of my photos
            </label>
            <button type="submit" class="btn">Save</button>
        </form>
    </div>
</section>

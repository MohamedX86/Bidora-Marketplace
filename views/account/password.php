<?php

require __DIR__ . '/../layouts/header.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<main class="section">

    <div class="container">

        <div class="section-heading">

            <div>
                <span class="section-eyebrow">
                    ACCOUNT SECURITY
                </span>

                <h2>Change Password</h2>

                <p>Update your password to keep your account secure.</p>
            </div>

            <a href="index.php?page=account">
                Back to My Account
            </a>

        </div>

        <div class="card"
             style="max-width: 650px;
                    margin: 24px auto;
                    padding: 32px;">

            <!-- Validation Errors -->

            <?php if (!empty($errors)): ?>

                <div role="alert"
                     style="background: var(--bad-soft);
                            color: var(--bad);
                            padding: 16px;
                            border-radius: 10px;
                            margin-bottom: 24px;">

                    <strong>Please fix the following:</strong>

                    <ul>

                        <?php foreach ($errors as $error): ?>

                            <li><?= e($error) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <!-- Change Password Form -->

            <form action="index.php?page=change_password"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">

                <!-- Current Password -->

                <div style="margin-bottom: 20px;">

                    <label for="current_password">
                        Current Password
                    </label>

                    <input type="password"
                           id="current_password"
                           name="current_password"
                           class="form-control"
                           placeholder="Enter current password"
                           autocomplete="current-password"
                           required>

                </div>

                <!-- New Password -->

                <div style="margin-bottom: 20px;">

                    <label for="new_password">
                        New Password
                    </label>

                    <input type="password"
                           id="new_password"
                           name="new_password"
                           class="form-control"
                           placeholder="Enter new password"
                           minlength="8"
                           maxlength="72"
                           autocomplete="new-password"
                           required>

                    <small class="text-muted">
                        Use at least 8 characters.
                    </small>

                </div>

                <!-- Confirm Password -->

                <div style="margin-bottom: 20px;">

                    <label for="confirm_password">
                        Confirm New Password
                    </label>

                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="Confirm new password"
                           minlength="8"
                           maxlength="72"
                           autocomplete="new-password"
                           required>

                </div>

                <!-- Show Passwords -->

                <label style="display: flex;
                              align-items: center;
                              gap: 8px;
                              margin-bottom: 24px;">

                    <input type="checkbox"
                           id="showPasswords">

                    Show passwords

                </label>

                <!-- Form Actions -->

                <div style="display: flex;
                            flex-wrap: wrap;
                            gap: 12px;
                            padding-top: 20px;
                            border-top: 1px solid var(--border);">

                    <button type="submit"
                            class="btn btn-primary">

                        Update Password

                    </button>

                    <a href="index.php?page=account"
                       class="btn btn-outline">

                        Cancel

                    </a>

                </div>

            </form>

        </div>

    </div>

</main>

<script>

    document.getElementById('showPasswords')
        .addEventListener('change', function () {

            const type = this.checked ? 'text' : 'password';

            document.getElementById('current_password').type = type;

            document.getElementById('new_password').type = type;

            document.getElementById('confirm_password').type = type;

        });

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

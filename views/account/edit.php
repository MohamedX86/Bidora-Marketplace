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
                <span class="section-eyebrow">ACCOUNT SETTINGS</span>

                <h2>Edit Profile</h2>

                <p>Update your personal information.</p>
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

            <!-- Edit Profile Form -->

            <form action="index.php?page=edit_profile"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">

                <!-- Full Name -->

                <div style="margin-bottom: 20px;">

                    <label for="name">
                        Full Name
                    </label>

                    <input type="text"
                           id="name"
                           name="name"
                           class="form-control"
                           value="<?= e($name) ?>"
                           minlength="3"
                           maxlength="120"
                           autocomplete="name"
                           required>

                </div>

                <!-- Email Address -->

                <div style="margin-bottom: 20px;">

                    <label for="email">
                        Email Address
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control"
                           value="<?= e($email) ?>"
                           maxlength="190"
                           autocomplete="email"
                           required>

                </div>

                <!-- Current Password -->

                <div style="margin-bottom: 24px;">

                    <label for="current_password">
                        Current Password
                    </label>

                    <input type="password"
                           id="current_password"
                           name="current_password"
                           class="form-control"
                           placeholder="Enter your current password"
                           autocomplete="current-password">

                    <small class="text-muted">

                        Required only when changing your email address.

                    </small>

                </div>

                <!-- Form Actions -->

                <div style="display: flex;
                            flex-wrap: wrap;
                            gap: 12px;
                            padding-top: 20px;
                            border-top: 1px solid var(--border);">

                    <button type="submit"
                            class="btn btn-primary">

                        Save Changes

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

<?php require __DIR__ . '/../layouts/footer.php'; ?>

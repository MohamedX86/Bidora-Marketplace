<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="section">

    <div class="container">

        <div class="card"
             style="max-width: 520px; margin: 20px auto; padding: 32px;">

            <div style="text-align: center; margin-bottom: 28px;">

                <a href="index.php" class="brand">
                    bidora<span>.</span>
                </a>

                <h1 style="margin-top: 24px; margin-bottom: 8px;">
                    Welcome back
                </h1>

                <p class="text-muted">
                    Sign in to shop, sell, and bid on Bidora.
                </p>

            </div>

            <!-- Validation Errors -->

            <?php if (!empty($errors)): ?>

                <div role="alert"
                     style="background: var(--bad-soft);
                            color: var(--bad);
                            padding: 16px;
                            border-radius: 10px;
                            margin-bottom: 24px;">

                    <ul style="margin: 0; padding-left: 20px;">

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <!-- Login Form -->

            <form action="index.php?page=login"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $csrfToken,
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <!-- Email Address -->

                <div style="margin-bottom: 18px;">

                    <label for="email">Email Address</label>

                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control"
                           placeholder="Enter your email address"
                           value="<?= htmlspecialchars(
                               $email,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>"
                           maxlength="190"
                           autocomplete="email"
                           required>

                </div>

                <!-- Password -->

                <div style="margin-bottom: 24px;">

                    <label for="password">Password</label>

                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           placeholder="Enter your password"
                           autocomplete="current-password"
                           required>

                    <label style="display: flex;
                                  align-items: center;
                                  gap: 8px;
                                  margin-top: 12px;
                                  font-size: 13px;">

                        <input type="checkbox"
                               id="showPassword">

                        Show password

                    </label>

                </div>

                <!-- Submit Button -->

                <button type="submit"
                        class="btn btn-primary"
                        style="width: 100%; min-height: 48px;">

                    Sign In

                </button>

            </form>

            <!-- Register Link -->

            <div style="text-align: center;
                        margin-top: 24px;
                        padding-top: 20px;
                        border-top: 1px solid var(--border);">

                <span class="text-muted">
                    Don't have an account?
                </span>

                <a href="index.php?page=register">
                    <strong>Create Account</strong>
                </a>

            </div>

        </div>

    </div>

</main>

<script>
    document.getElementById('showPassword')
        .addEventListener('change', function () {

            document.getElementById('password').type =
                this.checked ? 'text' : 'password';

        });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

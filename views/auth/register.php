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
                    Create your account
                </h1>

                <p class="text-muted">
                    Join Bidora to shop, sell, and bid.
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

                    <strong>Please fix the following:</strong>

                    <ul style="margin-bottom: 0;">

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

            <!-- Registration Form -->

            <form action="index.php?page=register"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $csrfToken,
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <!-- Full Name -->

                <div style="margin-bottom: 18px;">

                    <label for="name">Full Name</label>

                    <input type="text"
                           id="name"
                           name="name"
                           class="form-control"
                           placeholder="Enter your full name"
                           value="<?= htmlspecialchars(
                               $name,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>"
                           minlength="3"
                           maxlength="120"
                           autocomplete="name"
                           required>

                </div>

                <!-- Email -->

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

                <div style="margin-bottom: 18px;">

                    <label for="password">Password</label>

                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           placeholder="Create a password"
                           minlength="8"
                           maxlength="72"
                           autocomplete="new-password"
                           required>

                    <small class="text-muted">
                        Use at least 8 characters.
                    </small>

                </div>

                <!-- Confirm Password -->

                <div style="margin-bottom: 24px;">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="Confirm your password"
                           minlength="8"
                           maxlength="72"
                           autocomplete="new-password"
                           required>

                </div>

                <!-- Submit -->

                <button type="submit"
                        class="btn btn-primary"
                        style="width: 100%; min-height: 48px;">

                    Create Account

                </button>

            </form>

            <div style="text-align: center;
                        margin-top: 24px;
                        padding-top: 20px;
                        border-top: 1px solid var(--border);">

                <span class="text-muted">
                    Already have an account?
                </span>

                <a href="index.php?page=login">
                    <strong>Sign In</strong>
                </a>

            </div>

        </div>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

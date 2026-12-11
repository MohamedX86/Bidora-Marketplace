<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Auth.php';

class AccountController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // Account dashboard
    public function index()
    {
        Auth::requireLogin();

        $user = $this->userModel->findById(Auth::id());

        if (!$user) {
            Auth::logout();
            header('Location: index.php?page=login');
            exit;
        }

        $pageTitle = "My Account - Bidora";

        $success = $_SESSION['account_success'] ?? '';

        unset($_SESSION['account_success']);

        require __DIR__ . '/../views/account/index.php';
    }

    // Edit profile
    public function edit()
    {
        Auth::requireLogin();

        $user = $this->userModel->findById(Auth::id());

        if (!$user) {
            Auth::logout();
            header('Location: index.php?page=login');
            exit;
        }

        $pageTitle = "Edit Profile - Bidora";

        $errors = [];
        $name = $user['name'];
        $email = $user['email'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $currentPassword = (string) ($_POST['current_password'] ?? '');

            if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors[] = "Invalid request. Please try again.";
            }

            if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
                $errors[] = "Name must be between 3 and 120 characters.";
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190
            ) {
                $errors[] = "Please enter a valid email address.";
            }

            if (empty($errors)) {

                if ($this->userModel->emailExistsForAnotherUser(
                    $email,
                    Auth::id()
                )) {
                    $errors[] = "This email is already used by another account.";
                }

                if (
                    $email !== $user['email']
                    && !$this->userModel->verifyPassword(
                        Auth::id(),
                        $currentPassword
                    )
                ) {
                    $errors[] = "Enter your correct current password to change your email.";
                }
            }

            if (empty($errors)) {

                try {

                    $this->userModel->updateProfile(
                        Auth::id(),
                        $name,
                        $email
                    );

                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;

                    $_SESSION['account_success'] =
                        "Profile updated successfully.";

                    header('Location: index.php?page=account');
                    exit;

                } catch (mysqli_sql_exception $exception) {

                    if ((int) $exception->getCode() === 1062) {
                        $errors[] = "This email is already registered.";
                    } else {
                        error_log($exception->getMessage());
                        $errors[] = "Unable to update profile.";
                    }
                }
            }
        }

        $csrfToken = Auth::csrfToken();

        require __DIR__ . '/../views/account/edit.php';
    }

    // Change password
    public function password()
    {
        Auth::requireLogin();

        $pageTitle = "Change Password - Bidora";

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $currentPassword =
                (string) ($_POST['current_password'] ?? '');

            $newPassword =
                (string) ($_POST['new_password'] ?? '');

            $confirmPassword =
                (string) ($_POST['confirm_password'] ?? '');

            if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors[] = "Invalid request. Please try again.";
            }

            if (empty($errors) &&
                !$this->userModel->verifyPassword(
                    Auth::id(),
                    $currentPassword
                )
            ) {
                $errors[] = "Current password is incorrect.";
            }

            if (
                strlen($newPassword) < 8
                || strlen($newPassword) > 72
            ) {
                $errors[] = "New password must be between 8 and 72 bytes.";
            }

            if (strpos($newPassword, "\0") !== false) {
                $errors[] = "Password contains an invalid character.";
            }

            if ($newPassword !== $confirmPassword) {
                $errors[] = "Passwords do not match.";
            }

            if ($newPassword === $currentPassword) {
                $errors[] = "New password must be different from the current password.";
            }

            if (empty($errors)) {

                try {

                    $this->userModel->updatePassword(
                        Auth::id(),
                        $newPassword
                    );

                    session_regenerate_id(true);

                    unset($_SESSION['csrf_token']);

                    $_SESSION['account_success'] =
                        "Password changed successfully.";

                    header('Location: index.php?page=account');
                    exit;

                } catch (mysqli_sql_exception $exception) {

                    error_log($exception->getMessage());

                    $errors[] = "Unable to change password.";
                }
            }
        }

        $csrfToken = Auth::csrfToken();

        require __DIR__ . '/../views/account/password.php';
    }
}

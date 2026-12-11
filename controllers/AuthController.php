<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Auth.php';

class AuthController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // Register a new account
    public function register()
    {
        if (Auth::check()) {
            header('Location: index.php');
            exit;
        }

        $pageTitle = "Create Account - Bidora";

        $errors = [];
        $name = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

            // CSRF validation
            if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors[] = "Invalid request. Please try again.";
            }

            // Name validation
            if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
                $errors[] = "Name must be between 3 and 120 characters.";
            }

            // Email validation
            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190
            ) {
                $errors[] = "Please enter a valid email address.";
            }

            // Password validation
            if (strlen($password) < 8 || strlen($password) > 72) {
                $errors[] = "Password must be between 8 and 72 bytes.";
            }

            if (strpos($password, "\0") !== false) {
                $errors[] = "Password contains an invalid character.";
            }

            // Confirm password
            if ($password !== $confirmPassword) {
                $errors[] = "Passwords do not match.";
            }

            // Check duplicate email
            if (empty($errors)) {

                if ($this->userModel->emailExists($email)) {
                    $errors[] = "This email address is already registered.";
                }
            }

            // Save user
            if (empty($errors)) {

                try {

                    $userId = $this->userModel->register(
                        $name,
                        $email,
                        $password
                    );

                    $user = $this->userModel->findById($userId);

                    Auth::login($user);

                    header('Location: index.php');
                    exit;

                } catch (mysqli_sql_exception $exception) {

                    if ((int) $exception->getCode() === 1062) {
                        $errors[] = "This email address is already registered.";
                    } else {
                        error_log($exception->getMessage());
                        $errors[] = "Registration failed. Please try again.";
                    }
                }
            }
        }

        $csrfToken = Auth::csrfToken();

        require __DIR__ . '/../views/auth/register.php';
    }

    // Login
    public function login()
    {
        if (Auth::check()) {
            header('Location: index.php');
            exit;
        }

        $pageTitle = "Sign In - Bidora";

        $errors = [];
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors[] = "Invalid request. Please try again.";
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190
            ) {
                $errors[] = "Please enter a valid email address.";
            }

            if ($password === '') {
                $errors[] = "Please enter your password.";
            }

            if (empty($errors)) {

                $user = $this->userModel->authenticate(
                    $email,
                    $password
                );

                if ($user) {

                    Auth::login($user);

                    header('Location: index.php');
                    exit;

                } else {

                    $errors[] = "Incorrect email or password.";
                }
            }
        }

        $csrfToken = Auth::csrfToken();

        require __DIR__ . '/../views/auth/login.php';
    }

    // Logout
    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {

            http_response_code(403);
            exit('Invalid security token.');
        }

        Auth::logout();

        header('Location: index.php');
        exit;
    }
}

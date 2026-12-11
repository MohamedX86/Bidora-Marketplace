<?php

class Auth
{
    // Check if the user is logged in
    public static function check()
    {
        return isset($_SESSION['user_id']);
    }

    // Get current user ID
    public static function id()
    {
        return isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;
    }

    // Get current user name
    public static function name()
    {
        return $_SESSION['user_name'] ?? '';
    }

    // Log in the user
    public static function login($user)
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];

        unset($_SESSION['csrf_token']);
    }

    // Log out the user
    public static function logout()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    // Protect pages that require login
    public static function requireLogin()
    {
        if (!self::check()) {

            header('Location: index.php?page=login');
            exit;
        }
    }

    // Generate CSRF security token
    public static function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // Validate CSRF security token
    public static function verifyCsrf($token)
    {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals(
                $_SESSION['csrf_token'],
                $token
            );
    }
}

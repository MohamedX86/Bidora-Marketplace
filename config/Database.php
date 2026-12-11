<?php

class Database
{
    private static $instance = null;
    private $connection;

    private function __construct()
    {
        $host = "localhost";
        $username = "root";
        $password = "";
        $database = "bidora";
        $port = 3306;

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->connection = new mysqli(
                $host,
                $username,
                $password,
                $database,
                $port
            );
        } catch (mysqli_sql_exception $e) {
            error_log('Bidora DB connection failed: ' . $e->getMessage());
            http_response_code(503);
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
               . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
               . '<title>Service Unavailable - Bidora</title></head>'
               . '<body style="font-family:Arial,sans-serif;background:#f5f6fa;display:flex;'
               . 'align-items:center;justify-content:center;min-height:100vh;margin:0;">'
               . '<div style="background:#fff;padding:40px;border-radius:16px;max-width:460px;'
               . 'text-align:center;box-shadow:0 10px 30px rgba(0,0,0,.06);">'
               . '<h1 style="color:#4f46e5;margin:0 0 12px;">bidora.</h1>'
               . '<h2 style="margin:0 0 12px;">We\'ll be right back</h2>'
               . '<p style="color:#64748b;line-height:1.6;">The database is not reachable right now. '
               . 'Please make sure MySQL is running in XAMPP and the <strong>bidora</strong> database '
               . 'has been imported, then refresh this page.</p></div></body></html>';
            exit;
        }

        $this->connection->set_charset("utf8mb4");
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }
}

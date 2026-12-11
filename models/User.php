<?php

require_once __DIR__ . '/../config/Database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Register a new user
    public function register($name, $email, $password)
    {
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "INSERT INTO users
                (name, email, password_hash)
                VALUES (?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "sss",
            $name,
            $email,
            $passwordHash
        );

        $stmt->execute();

        return (int) $this->db->insert_id;
    }

    // Find user by email
    public function findByEmail($email)
    {
        $sql = "SELECT * FROM users
                WHERE email = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("s", $email);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Find user by ID
    public function findById($id)
    {
        $sql = "SELECT id, name, email, created_at
                FROM users
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Check if email already exists
    public function emailExists($email)
    {
        return $this->findByEmail($email) !== null;
    }

    // Verify login credentials
    public function authenticate($email, $password)
    {
        $user = $this->findByEmail($email);

        if (!$user) {
            return false;
        }

        if (!password_verify(
            $password,
            $user['password_hash']
        )) {
            return false;
        }

        unset($user['password_hash']);

        return $user;
    }

    // Check if another user owns this email
    public function emailExistsForAnotherUser($email, $userId)
    {
        $sql = "SELECT id FROM users
                WHERE email = ?
                AND id != ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    // Update account information
    public function updateProfile($id, $name, $email)
    {
        $sql = "UPDATE users
                SET name = ?, email = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ssi",
            $name,
            $email,
            $id
        );

        return $stmt->execute();
    }

    // Verify current password
    public function verifyPassword($id, $password)
    {
        $sql = "SELECT password_hash
                FROM users
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            return false;
        }

        return password_verify(
            $password,
            $user['password_hash']
        );
    }

    // Change user password
    public function updatePassword($id, $newPassword)
    {
        $passwordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $sql = "UPDATE users
                SET password_hash = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "si",
            $passwordHash,
            $id
        );

        return $stmt->execute();
    }
}

<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function register($username, $email, $password, $fullName = '')
    {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        try {
            $stmt->execute([$username, $email, $hashedPassword, $fullName]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['error' => 'Username or email already exists'];
            }
            throw $e;
        }
    }

    public function login($email, $password)
    {
        $sql = "SELECT * FROM users WHERE email = ? AND is_active = TRUE";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $updateSql = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->execute([$user['id']]);

            unset($user['password']);
            return $user;
        }

        return false;
    }

    public function getById($id)
    {
        $sql = "SELECT id, username, email, full_name, profile_image, currency, created_at FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateProfile($id, $data)
    {
        $fields = [];
        $values = [];

        $allowedFields = ['full_name', 'currency', 'profile_image'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields))
            return false;

        $values[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($values);
    }

    public function changePassword($id, $currentPassword, $newPassword)
    {
        $sql = "SELECT password FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!password_verify($currentPassword, $user['password'])) {
            return ['error' => 'Current password is incorrect'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateSql = "UPDATE users SET password = ? WHERE id = ?";
        $updateStmt = $this->db->prepare($updateSql);

        return $updateStmt->execute([$hashedPassword, $id]);
    }

    public function getDashboardStats($userId)
    {
        $sql = "SELECT 
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense,
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) as balance
                FROM transactions 
                WHERE user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function getMonthlyStats($userId, $year = null, $month = null)
    {
        $year = $year ?? date('Y');
        $month = $month ?? date('m');

        $sql = "SELECT 
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as monthly_income,
                    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as monthly_expense,
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) as monthly_savings
                FROM transactions 
                WHERE user_id = ? 
                AND YEAR(transaction_date) = ? 
                AND MONTH(transaction_date) = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $year, $month]);
        return $stmt->fetch();
    }
}
?>
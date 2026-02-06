<?php
require_once __DIR__ . '/../config/database.php';

class Category
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function create($data)
    {
        $sql = "INSERT INTO categories (user_id, name, type, icon, color, is_default) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $data['user_id'],
            $data['name'],
            $data['type'],
            $data['icon'] ?? 'fa-tag',
            $data['color'] ?? '#6c757d',
            $data['is_default'] ?? false
        ]);

        return $this->db->lastInsertId();
    }

    public function update($id, $userId, $data)
    {
        $fields = [];
        $values = [];

        $allowedFields = ['name', 'icon', 'color'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields))
            return false;

        $values[] = $id;
        $values[] = $userId;

        $sql = "UPDATE categories SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($values);
    }

    public function delete($id, $userId)
    {
        // Check if category has transactions
        $checkSql = "SELECT COUNT(*) as count FROM transactions WHERE category_id = ?";
        $checkStmt = $this->db->prepare($checkSql);
        $checkStmt->execute([$id]);
        $result = $checkStmt->fetch();

        if ($result['count'] > 0) {
            return ['error' => 'Cannot delete category with existing transactions'];
        }

        $sql = "DELETE FROM categories WHERE id = ? AND user_id = ? AND is_default = FALSE";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $userId]);
    }

    public function getById($id)
    {
        $sql = "SELECT * FROM categories WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getAll($userId = null, $type = null)
    {
        $where = ["(user_id IS NULL OR user_id = ?)"];
        $params = [$userId];

        if ($type) {
            $where[] = "type = ?";
            $params[] = $type;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT * FROM categories WHERE $whereClause ORDER BY is_default DESC, name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getIncomeCategories($userId = null)
    {
        return $this->getAll($userId, 'income');
    }

    public function getExpenseCategories($userId = null)
    {
        return $this->getAll($userId, 'expense');
    }

    public function getCategoryStats($userId, $categoryId, $startDate = null, $endDate = null)
    {
        $where = "user_id = ? AND category_id = ?";
        $params = [$userId, $categoryId];

        if ($startDate) {
            $where .= " AND transaction_date >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $where .= " AND transaction_date <= ?";
            $params[] = $endDate;
        }

        $sql = "SELECT 
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(amount), 0) as total_amount,
                    COALESCE(AVG(amount), 0) as avg_amount,
                    COALESCE(MAX(amount), 0) as max_amount,
                    COALESCE(MIN(amount), 0) as min_amount
                FROM transactions 
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}
?>
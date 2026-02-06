<?php
require_once __DIR__ . '/../config/database.php';

class Budget
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function create($data)
    {
        $sql = "INSERT INTO budgets (user_id, category_id, budget_name, amount, period, start_date, end_date, alert_threshold, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $data['user_id'],
            $data['category_id'] ?? null,
            $data['budget_name'],
            $data['amount'],
            $data['period'] ?? 'monthly',
            $data['start_date'],
            $data['end_date'],
            $data['alert_threshold'] ?? 80.00,
            $data['is_active'] ?? true
        ]);

        return $this->db->lastInsertId();
    }

    public function update($id, $userId, $data)
    {
        $fields = [];
        $values = [];

        $allowedFields = ['category_id', 'budget_name', 'amount', 'period', 'start_date', 'end_date', 'alert_threshold', 'is_active'];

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

        $sql = "UPDATE budgets SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($values);
    }

    public function delete($id, $userId)
    {
        $sql = "DELETE FROM budgets WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $userId]);
    }

    public function getById($id, $userId)
    {
        $sql = "SELECT b.*, c.name as category_name 
                FROM budgets b 
                LEFT JOIN categories c ON b.category_id = c.id 
                WHERE b.id = ? AND b.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $userId]);
        return $stmt->fetch();
    }

    public function getAll($userId, $activeOnly = true)
    {
        $where = "b.user_id = ?";
        $params = [$userId];

        if ($activeOnly) {
            $where .= " AND b.is_active = TRUE";
        }

        $sql = "SELECT b.*, c.name as category_name, c.icon as category_icon, c.color as category_color
                FROM budgets b 
                LEFT JOIN categories c ON b.category_id = c.id 
                WHERE $where 
                ORDER BY b.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getBudgetWithSpending($id, $userId)
    {
        $budget = $this->getById($id, $userId);

        if (!$budget)
            return null;

        // Calculate spent amount
        $where = "user_id = ? AND type = 'expense' AND transaction_date BETWEEN ? AND ?";
        $params = [$userId, $budget['start_date'], $budget['end_date']];

        if ($budget['category_id']) {
            $where .= " AND category_id = ?";
            $params[] = $budget['category_id'];
        }

        $sql = "SELECT COALESCE(SUM(amount), 0) as spent FROM transactions WHERE $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        $budget['spent'] = $result['spent'];
        $budget['remaining'] = $budget['amount'] - $result['spent'];
        $budget['percentage'] = $budget['amount'] > 0 ? round(($result['spent'] / $budget['amount']) * 100, 2) : 0;
        $budget['status'] = $this->getBudgetStatus($budget['percentage'], $budget['alert_threshold']);

        return $budget;
    }

    public function getAllWithSpending($userId)
    {
        $budgets = $this->getAll($userId);

        foreach ($budgets as &$budget) {
            $where = "user_id = ? AND type = 'expense' AND transaction_date BETWEEN ? AND ?";
            $params = [$userId, $budget['start_date'], $budget['end_date']];

            if ($budget['category_id']) {
                $where .= " AND category_id = ?";
                $params[] = $budget['category_id'];
            }

            $sql = "SELECT COALESCE(SUM(amount), 0) as spent FROM transactions WHERE $where";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();

            $budget['spent'] = $result['spent'];
            $budget['remaining'] = $budget['amount'] - $result['spent'];
            $budget['percentage'] = $budget['amount'] > 0 ? round(($result['spent'] / $budget['amount']) * 100, 2) : 0;
            $budget['status'] = $this->getBudgetStatus($budget['percentage'], $budget['alert_threshold']);
        }

        return $budgets;
    }

    private function getBudgetStatus($percentage, $threshold)
    {
        if ($percentage >= 100)
            return 'exceeded';
        if ($percentage >= $threshold)
            return 'warning';
        return 'healthy';
    }

    public function getActiveBudgetsCount($userId)
    {
        $sql = "SELECT COUNT(*) as count FROM budgets WHERE user_id = ? AND is_active = TRUE";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result['count'];
    }

    public function getBudgetAlerts($userId)
    {
        $budgets = $this->getAllWithSpending($userId);
        $alerts = [];

        foreach ($budgets as $budget) {
            if ($budget['status'] !== 'healthy') {
                $alerts[] = $budget;
            }
        }

        return $alerts;
    }
}
?>
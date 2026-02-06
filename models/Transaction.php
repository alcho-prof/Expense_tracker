<?php
require_once __DIR__ . '/../config/database.php';

class Transaction
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function create($data)
    {
        $sql = "INSERT INTO transactions (user_id, category_id, type, amount, description, transaction_date, payment_method, reference_number, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $data['user_id'],
            $data['category_id'],
            $data['type'],
            $data['amount'],
            $data['description'] ?? '',
            $data['transaction_date'],
            $data['payment_method'] ?? 'cash',
            $data['reference_number'] ?? null,
            $data['notes'] ?? null
        ]);

        return $this->db->lastInsertId();
    }

    public function update($id, $userId, $data)
    {
        $fields = [];
        $values = [];

        $allowedFields = ['category_id', 'type', 'amount', 'description', 'transaction_date', 'payment_method', 'reference_number', 'notes'];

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

        $sql = "UPDATE transactions SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($values);
    }

    public function delete($id, $userId)
    {
        $sql = "DELETE FROM transactions WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id, $userId]);
    }

    public function getById($id, $userId)
    {
        $sql = "SELECT t.*, c.name as category_name, c.icon as category_icon, c.color as category_color 
                FROM transactions t 
                JOIN categories c ON t.category_id = c.id 
                WHERE t.id = ? AND t.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $userId]);
        return $stmt->fetch();
    }

    public function getAll($userId, $filters = [], $limit = 50, $offset = 0)
    {
        $where = ["t.user_id = ?"];
        $params = [$userId];

        if (!empty($filters['type'])) {
            $where[] = "t.type = ?";
            $params[] = $filters['type'];
        }

        if (!empty($filters['category_id'])) {
            $where[] = "t.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['start_date'])) {
            $where[] = "t.transaction_date >= ?";
            $params[] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = "t.transaction_date <= ?";
            $params[] = $filters['end_date'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(t.description LIKE ? OR t.notes LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT t.*, c.name as category_name, c.icon as category_icon, c.color as category_color 
                FROM transactions t 
                JOIN categories c ON t.category_id = c.id 
                WHERE $whereClause 
                ORDER BY t.transaction_date DESC, t.id DESC 
                LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRecentTransactions($userId, $limit = 5)
    {
        return $this->getAll($userId, [], $limit, 0);
    }

    public function getCategoryWiseExpenses($userId, $startDate = null, $endDate = null)
    {
        $where = "t.user_id = ? AND t.type = 'expense'";
        $params = [$userId];

        if ($startDate) {
            $where .= " AND t.transaction_date >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $where .= " AND t.transaction_date <= ?";
            $params[] = $endDate;
        }

        $sql = "SELECT c.name, c.color, c.icon, SUM(t.amount) as total,
                    ROUND(SUM(t.amount) * 100.0 / SUM(SUM(t.amount)) OVER(), 2) as percentage
                FROM transactions t 
                JOIN categories c ON t.category_id = c.id 
                WHERE $where
                GROUP BY c.id, c.name, c.color, c.icon
                ORDER BY total DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMonthlyTrends($userId, $months = 6)
    {
        $sql = "SELECT 
                    DATE_FORMAT(transaction_date, '%Y-%m') as month,
                    DATE_FORMAT(transaction_date, '%b %Y') as month_label,
                    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
                    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense,
                    SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as savings
                FROM transactions 
                WHERE user_id = ? 
                AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
                GROUP BY DATE_FORMAT(transaction_date, '%Y-%m'), DATE_FORMAT(transaction_date, '%b %Y')
                ORDER BY month ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $months]);
        return $stmt->fetchAll();
    }

    public function getDailyExpenses($userId, $days = 30)
    {
        $sql = "SELECT 
                    transaction_date as date,
                    SUM(amount) as total
                FROM transactions 
                WHERE user_id = ? 
                AND type = 'expense'
                AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                GROUP BY transaction_date
                ORDER BY transaction_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $days]);
        return $stmt->fetchAll();
    }

    public function getRunningBalance($userId, $limit = 30)
    {
        $sql = "SELECT 
                    id,
                    transaction_date,
                    description,
                    type,
                    amount,
                    SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) 
                        OVER (ORDER BY transaction_date, id) as running_balance
                FROM transactions 
                WHERE user_id = ?
                ORDER BY transaction_date DESC, id DESC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    public function getCount($userId, $filters = [])
    {
        $where = ["user_id = ?"];
        $params = [$userId];

        if (!empty($filters['type'])) {
            $where[] = "type = ?";
            $params[] = $filters['type'];
        }

        if (!empty($filters['start_date'])) {
            $where[] = "transaction_date >= ?";
            $params[] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = "transaction_date <= ?";
            $params[] = $filters['end_date'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT COUNT(*) as count FROM transactions WHERE $whereClause";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['count'];
    }
}
?>
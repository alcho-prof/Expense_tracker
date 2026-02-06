<?php
/**
 * Budget API - Personal Finance Tracker
 */

require_once '../includes/session.php';
require_once '../models/Budget.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$userId = getCurrentUserId();
$budgetModel = new Budget();

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'create':
        $data = [
            'user_id' => $userId,
            'category_id' => !empty($_POST['category_id']) ? intval($_POST['category_id']) : null,
            'budget_name' => trim($_POST['budget_name'] ?? ''),
            'amount' => floatval($_POST['amount'] ?? 0),
            'period' => $_POST['period'] ?? 'monthly',
            'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
            'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
            'alert_threshold' => floatval($_POST['alert_threshold'] ?? 80)
        ];

        if (empty($data['budget_name']) || $data['amount'] <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid budget data']);
            exit();
        }

        $id = $budgetModel->create($data);
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Budget created successfully']);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'category_id' => isset($_POST['category_id']) ? (empty($_POST['category_id']) ? null : intval($_POST['category_id'])) : null,
            'budget_name' => trim($_POST['budget_name'] ?? ''),
            'amount' => floatval($_POST['amount'] ?? 0),
            'period' => $_POST['period'] ?? null,
            'start_date' => $_POST['start_date'] ?? null,
            'end_date' => $_POST['end_date'] ?? null,
            'alert_threshold' => isset($_POST['alert_threshold']) ? floatval($_POST['alert_threshold']) : null,
            'is_active' => isset($_POST['is_active']) ? (bool) $_POST['is_active'] : null
        ];

        $result = $budgetModel->update($id, $userId, array_filter($data, fn($v) => $v !== null && $v !== ''));
        echo json_encode(['success' => $result, 'message' => $result ? 'Updated successfully' : 'Update failed']);
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        $result = $budgetModel->delete($id, $userId);
        echo json_encode(['success' => $result, 'message' => $result ? 'Deleted successfully' : 'Delete failed']);
        break;

    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $budget = $budgetModel->getBudgetWithSpending($id, $userId);
        echo json_encode(['success' => (bool) $budget, 'budget' => $budget]);
        break;

    case 'list':
    default:
        $budgets = $budgetModel->getAllWithSpending($userId);
        echo json_encode(['success' => true, 'budgets' => $budgets]);
        break;
}
?>
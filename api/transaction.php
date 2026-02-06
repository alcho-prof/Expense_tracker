<?php
/**
 * Transaction API - Personal Finance Tracker
 */

require_once '../includes/session.php';
require_once '../models/Transaction.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$userId = getCurrentUserId();
$transactionModel = new Transaction();

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'create':
        $data = [
            'user_id' => $userId,
            'category_id' => $_POST['category_id'] ?? null,
            'type' => $_POST['type'] ?? 'expense',
            'amount' => floatval($_POST['amount'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'transaction_date' => $_POST['transaction_date'] ?? date('Y-m-d'),
            'payment_method' => $_POST['payment_method'] ?? 'cash',
            'reference_number' => $_POST['reference_number'] ?? null,
            'notes' => trim($_POST['notes'] ?? '')
        ];

        if (empty($data['category_id']) || $data['amount'] <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid data provided']);
            exit();
        }

        $id = $transactionModel->create($data);
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Transaction created successfully']);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'category_id' => $_POST['category_id'] ?? null,
            'type' => $_POST['type'] ?? null,
            'amount' => floatval($_POST['amount'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'transaction_date' => $_POST['transaction_date'] ?? null,
            'payment_method' => $_POST['payment_method'] ?? null,
            'notes' => trim($_POST['notes'] ?? '')
        ];

        $result = $transactionModel->update($id, $userId, array_filter($data, fn($v) => $v !== null && $v !== ''));
        echo json_encode(['success' => $result, 'message' => $result ? 'Updated successfully' : 'Update failed']);
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        $result = $transactionModel->delete($id, $userId);
        echo json_encode(['success' => $result, 'message' => $result ? 'Deleted successfully' : 'Delete failed']);
        break;

    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $transaction = $transactionModel->getById($id, $userId);
        echo json_encode(['success' => (bool) $transaction, 'transaction' => $transaction]);
        break;

    case 'list':
        $filters = [
            'type' => $_GET['type'] ?? '',
            'category_id' => $_GET['category'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? ''
        ];
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);

        $transactions = $transactionModel->getAll($userId, $filters, $limit, $offset);
        $count = $transactionModel->getCount($userId, $filters);

        echo json_encode(['success' => true, 'transactions' => $transactions, 'total' => $count]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
?>
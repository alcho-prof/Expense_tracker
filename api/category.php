<?php
/**
 * Category API - Personal Finance Tracker
 */

require_once '../includes/session.php';
require_once '../models/Category.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$userId = getCurrentUserId();
$categoryModel = new Category();

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'create':
        $data = [
            'user_id' => $userId,
            'name' => trim($_POST['name'] ?? ''),
            'type' => $_POST['type'] ?? 'expense',
            'icon' => $_POST['icon'] ?? 'fa-tag',
            'color' => $_POST['color'] ?? '#6c757d'
        ];

        if (empty($data['name'])) {
            echo json_encode(['success' => false, 'error' => 'Category name is required']);
            exit();
        }

        $id = $categoryModel->create($data);
        echo json_encode(['success' => true, 'id' => $id]);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'icon' => $_POST['icon'] ?? null,
            'color' => $_POST['color'] ?? null
        ];

        $result = $categoryModel->update($id, $userId, array_filter($data));
        echo json_encode(['success' => $result]);
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        $result = $categoryModel->delete($id, $userId);

        if (is_array($result) && isset($result['error'])) {
            echo json_encode(['success' => false, 'error' => $result['error']]);
        } else {
            echo json_encode(['success' => $result]);
        }
        break;

    case 'list':
    default:
        $type = $_GET['type'] ?? null;
        $categories = $categoryModel->getAll($userId, $type);
        echo json_encode(['success' => true, 'categories' => $categories]);
        break;
}
?>
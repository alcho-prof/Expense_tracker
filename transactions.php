<?php
/**
 * Transactions Page - Personal Finance Tracker
 */

require_once 'includes/session.php';
require_once 'models/Transaction.php';
require_once 'models/Category.php';

requireLogin();

$userId = getCurrentUserId();
$currentUser = getCurrentUser();

$transactionModel = new Transaction();
$categoryModel = new Category();

// Filters
$filters = [
    'type' => $_GET['type'] ?? '',
    'category_id' => $_GET['category'] ?? '',
    'start_date' => $_GET['start_date'] ?? date('Y-m-01'),
    'end_date' => $_GET['end_date'] ?? date('Y-m-t'),
    'search' => $_GET['search'] ?? ''
];

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$transactions = $transactionModel->getAll($userId, $filters, $limit, $offset);
$totalCount = $transactionModel->getCount($userId, $filters);
$totalPages = ceil($totalCount / $limit);

$categories = $categoryModel->getAll($userId);

$pageTitle = 'Transactions';
$currentPage = 'transactions';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Transactions</h1>
        <p class="page-subtitle">Manage your income and expenses</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
        <i class="fas fa-plus me-1"></i> Add Transaction
    </button>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-2">
                <label class="form-label small">Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="income" <?= $filters['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                    <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">From Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= $filters['start_date'] ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">To Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= $filters['end_date'] ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search..."
                    value="<?= htmlspecialchars($filters['search']) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <a href="transactions.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Transactions Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($transactions)): ?>
            <div class="empty-state py-5">
                <i class="fas fa-receipt empty-state-icon"></i>
                <h5 class="empty-state-title">No transactions found</h5>
                <p class="empty-state-text">Try adjusting your filters or add a new transaction.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                    <i class="fas fa-plus me-1"></i> Add Transaction
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Payment</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                            <tr class="fade-in">
                                <td>
                                    <div class="fw-medium">
                                        <?= date('M d', strtotime($t['transaction_date'])) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= date('Y', strtotime($t['transaction_date'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="transaction-icon"
                                            style="width: 36px; height: 36px; background: <?= $t['category_color'] ?>20; color: <?= $t['category_color'] ?>">
                                            <i class="fas <?= $t['category_icon'] ?>"></i>
                                        </div>
                                        <div>
                                            <div class="fw-medium">
                                                <?= htmlspecialchars($t['description']) ?>
                                            </div>
                                            <?php if ($t['notes']): ?>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars(substr($t['notes'], 0, 50)) ?>...
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge"
                                        style="background: <?= $t['category_color'] ?>20; color: <?= $t['category_color'] ?>">
                                        <?= htmlspecialchars($t['category_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted small text-capitalize">
                                        <?= str_replace('_', ' ', $t['payment_method']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <span class="fw-semibold <?= $t['type'] === 'income' ? 'text-income' : 'text-expense' ?>">
                                        <?= $t['type'] === 'income' ? '+' : '-' ?>
                                        <?= formatCurrency($t['amount']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-secondary" onclick="editTransaction(<?= $t['id'] ?>)"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger"
                                            onclick="confirmDelete(<?= $t['id'] ?>, 'transaction')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Showing
                        <?= $offset + 1 ?>-
                        <?= min($offset + $limit, $totalCount) ?> of
                        <?= $totalCount ?> transactions
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
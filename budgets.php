<?php
/**
 * Budgets Page - Personal Finance Tracker
 */

require_once 'includes/session.php';
require_once 'models/Budget.php';
require_once 'models/Category.php';

requireLogin();

$userId = getCurrentUserId();
$currentUser = getCurrentUser();

$budgetModel = new Budget();
$categoryModel = new Category();

$budgets = $budgetModel->getAllWithSpending($userId);
$categories = $categoryModel->getExpenseCategories($userId);

$pageTitle = 'Budgets';
$currentPage = 'budgets';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Budgets</h1>
        <p class="page-subtitle">Set spending limits and track your progress</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
        <i class="fas fa-plus me-1"></i> Create Budget
    </button>
</div>

<!-- Budget Summary Cards -->
<div class="row g-4 mb-4">
    <?php
    $totalBudget = array_sum(array_column($budgets, 'amount'));
    $totalSpent = array_sum(array_column($budgets, 'spent'));
    $healthyCount = count(array_filter($budgets, fn($b) => $b['status'] === 'healthy'));
    $warningCount = count(array_filter($budgets, fn($b) => $b['status'] === 'warning'));
    $exceededCount = count(array_filter($budgets, fn($b) => $b['status'] === 'exceeded'));
    ?>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon budget"><i class="fas fa-wallet"></i></div>
            <div class="stat-value">
                <?= formatCurrency($totalBudget) ?>
            </div>
            <div class="stat-label">Total Budgeted</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card expense">
            <div class="stat-icon expense"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-value text-expense">
                <?= formatCurrency($totalSpent) ?>
            </div>
            <div class="stat-label">Total Spent</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card income">
            <div class="stat-icon income"><i class="fas fa-piggy-bank"></i></div>
            <div class="stat-value text-income">
                <?= formatCurrency($totalBudget - $totalSpent) ?>
            </div>
            <div class="stat-label">Remaining</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon balance"><i class="fas fa-chart-pie"></i></div>
            <div class="stat-value">
                <?= count($budgets) ?>
            </div>
            <div class="stat-label">Active Budgets</div>
            <div class="mt-2">
                <?php if ($healthyCount): ?><span class="badge bg-success me-1">
                        <?= $healthyCount ?> healthy
                    </span>
                <?php endif; ?>
                <?php if ($warningCount): ?><span class="badge bg-warning me-1">
                        <?= $warningCount ?> warning
                    </span>
                <?php endif; ?>
                <?php if ($exceededCount): ?><span class="badge bg-danger">
                        <?= $exceededCount ?> exceeded
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Budgets Grid -->
<?php if (empty($budgets)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state py-5">
                <i class="fas fa-piggy-bank empty-state-icon"></i>
                <h5 class="empty-state-title">No budgets yet</h5>
                <p class="empty-state-text">Create your first budget to start tracking your spending limits.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
                    <i class="fas fa-plus me-1"></i> Create Budget
                </button>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($budgets as $budget): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card budget-card h-100">
                    <div class="budget-header">
                        <div class="budget-category">
                            <div class="budget-category-icon"
                                style="background: <?= $budget['category_color'] ?? 'var(--primary)' ?>20; color: <?= $budget['category_color'] ?? 'var(--primary)' ?>">
                                <i class="fas <?= $budget['category_icon'] ?? 'fa-wallet' ?>"></i>
                            </div>
                            <div>
                                <div class="budget-name">
                                    <?= htmlspecialchars($budget['budget_name']) ?>
                                </div>
                                <div class="budget-period">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= ucfirst($budget['period']) ?>
                                    <?php if ($budget['category_name']): ?>
                                        <span class="ms-2"><i class="fas fa-tag me-1"></i>
                                            <?= htmlspecialchars($budget['category_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" onclick="editBudget(<?= $budget['id'] ?>)"><i
                                            class="fas fa-edit me-2"></i>Edit</a></li>
                                <li><a class="dropdown-item text-danger" href="#"
                                        onclick="confirmDelete(<?= $budget['id'] ?>, 'budget')"><i
                                            class="fas fa-trash me-2"></i>Delete</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="budget-amounts text-center my-3">
                        <div class="budget-spent" style="font-size: 1.75rem;">
                            <?= formatCurrency($budget['spent']) ?>
                        </div>
                        <div class="budget-limit">of
                            <?= formatCurrency($budget['amount']) ?> budgeted
                        </div>
                    </div>

                    <div class="budget-progress" style="height: 10px;">
                        <div class="budget-progress-bar <?= $budget['status'] ?>"
                            style="width: <?= min($budget['percentage'], 100) ?>%"></div>
                    </div>

                    <div class="budget-footer mt-3">
                        <div>
                            <i class="fas fa-calendar-alt me-1"></i>
                            <?= date('M d', strtotime($budget['start_date'])) ?> -
                            <?= date('M d', strtotime($budget['end_date'])) ?>
                        </div>
                        <span class="budget-status <?= $budget['status'] ?>">
                            <?php if ($budget['status'] === 'exceeded'): ?>
                                <i class="fas fa-exclamation-circle"></i> Over by
                                <?= formatCurrency(abs($budget['remaining'])) ?>
                            <?php elseif ($budget['status'] === 'warning'): ?>
                                <i class="fas fa-exclamation-triangle"></i>
                                <?= $budget['percentage'] ?>% used
                            <?php else: ?>
                                <i class="fas fa-check-circle"></i>
                                <?= formatCurrency($budget['remaining']) ?> left
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Add Budget Modal -->
<div class="modal fade" id="addBudgetModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Create Budget</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="api/budget.php" method="POST" id="addBudgetForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label class="form-label">Budget Name</label>
                        <input type="text" class="form-control" name="budget_name" placeholder="e.g., Monthly Groceries"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category (Optional)</label>
                        <select class="form-select" name="category_id">
                            <option value="">All Expenses</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave empty to track all expenses</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Budget Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" class="form-control" name="amount" step="0.01" min="1"
                                placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Period</label>
                        <select class="form-select" name="period" id="budgetPeriod">
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="<?= date('Y-m-01') ?>"
                                required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" value="<?= date('Y-m-t') ?>"
                                required>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label">Alert Threshold (%)</label>
                        <input type="number" class="form-control" name="alert_threshold" value="80" min="50" max="100">
                        <small class="text-muted">You'll be warned when spending reaches this percentage</small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Create
                        Budget</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('addBudgetForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        try {
            const response = await fetch('api/budget.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                showToast('Budget created successfully!', 'success');
                bootstrap.Modal.getInstance(document.getElementById('addBudgetModal')).hide();
                setTimeout(() => location.reload(), 500);
            } else {
                showToast(data.error || 'Failed to create budget', 'danger');
            }
        } catch (error) {
            showToast('An error occurred', 'danger');
        }
    });

    function editBudget(id) {
        // Implement edit functionality
        showToast('Edit feature coming soon!', 'info');
    }
</script>

<?php include 'includes/footer.php'; ?>
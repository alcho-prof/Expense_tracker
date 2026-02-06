<?php
/**
 * Dashboard - Personal Finance Tracker
 */

require_once 'includes/session.php';
require_once 'models/User.php';
require_once 'models/Transaction.php';
require_once 'models/Budget.php';
require_once 'models/Category.php';

requireLogin();

$userId = getCurrentUserId();
$currentUser = getCurrentUser();

$userModel = new User();
$transactionModel = new Transaction();
$budgetModel = new Budget();

// Get statistics
$totalStats = $userModel->getDashboardStats($userId);
$monthlyStats = $userModel->getMonthlyStats($userId);
$recentTransactions = $transactionModel->getRecentTransactions($userId, 5);
$categoryExpenses = $transactionModel->getCategoryWiseExpenses($userId, date('Y-m-01'), date('Y-m-t'));
$monthlyTrends = $transactionModel->getMonthlyTrends($userId, 6);
$budgetAlerts = $budgetModel->getBudgetAlerts($userId);
$budgets = $budgetModel->getAllWithSpending($userId);

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Welcome back,
            <?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?>!
        </p>
    </div>
    <div class="d-flex gap-2">
        <select class="form-select" id="dateRange" style="width: auto;">
            <option value="month">This Month</option>
            <option value="week">This Week</option>
            <option value="year">This Year</option>
        </select>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card balance">
            <div class="stat-icon balance">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-value">
                <?= formatCurrency($totalStats['balance']) ?>
            </div>
            <div class="stat-label">Total Balance</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card income">
            <div class="stat-icon income">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-value text-income">
                <?= formatCurrency($monthlyStats['monthly_income']) ?>
            </div>
            <div class="stat-label">Income (This Month)</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card expense">
            <div class="stat-icon expense">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-value text-expense">
                <?= formatCurrency($monthlyStats['monthly_expense']) ?>
            </div>
            <div class="stat-label">Expenses (This Month)</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card">
            <div class="stat-icon budget">
                <i class="fas fa-piggy-bank"></i>
            </div>
            <div class="stat-value"
                style="color: <?= $monthlyStats['monthly_savings'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                <?= formatCurrency($monthlyStats['monthly_savings']) ?>
            </div>
            <div class="stat-label">Savings (This Month)</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Monthly Trends Chart -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Income vs Expenses</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="trendsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Breakdown -->
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Expense Breakdown</h5>
            </div>
            <div class="card-body">
                <?php if (empty($categoryExpenses)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-pie empty-state-icon"></i>
                        <p class="empty-state-text">No expenses this month</p>
                    </div>
                <?php else: ?>
                    <div class="chart-container small">
                        <canvas id="categoryChart"></canvas>
                    </div>
                    <div class="mt-3">
                        <?php foreach (array_slice($categoryExpenses, 0, 5) as $cat): ?>
                            <div class="d-flex align-items-center justify-content-between py-2 border-bottom"
                                style="border-color: var(--border-light) !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-block"
                                        style="width: 10px; height: 10px; background: <?= $cat['color'] ?>"></span>
                                    <span class="small">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </span>
                                </div>
                                <span class="small fw-semibold">
                                    <?= number_format($cat['percentage'], 1) ?>%
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions & Budget Alerts -->
<div class="row g-4">
    <!-- Recent Transactions -->
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Transactions</h5>
                <a href="transactions.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentTransactions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-receipt empty-state-icon"></i>
                        <h6 class="empty-state-title">No transactions yet</h6>
                        <p class="empty-state-text">Start tracking your finances by adding your first transaction.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                            <i class="fas fa-plus me-1"></i> Add Transaction
                        </button>
                    </div>
                <?php else: ?>
                    <ul class="transaction-list">
                        <?php foreach ($recentTransactions as $t): ?>
                            <li class="transaction-item fade-in">
                                <div class="transaction-icon"
                                    style="background: <?= $t['category_color'] ?>20; color: <?= $t['category_color'] ?>">
                                    <i class="fas <?= $t['category_icon'] ?>"></i>
                                </div>
                                <div class="transaction-details">
                                    <div class="transaction-title">
                                        <?= htmlspecialchars($t['description']) ?>
                                    </div>
                                    <div class="transaction-meta">
                                        <span><i class="fas <?= $t['category_icon'] ?> me-1"></i>
                                            <?= htmlspecialchars($t['category_name']) ?>
                                        </span>
                                        <span><i class="fas fa-calendar me-1"></i>
                                            <?= date('M d, Y', strtotime($t['transaction_date'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="transaction-amount <?= $t['type'] ?>">
                                    <?= $t['type'] === 'income' ? '+' : '-' ?>
                                    <?= formatCurrency($t['amount']) ?>
                                </div>
                                <div class="transaction-actions">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="editTransaction(<?= $t['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete(<?= $t['id'] ?>, 'transaction')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Budget Overview -->
    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-bullseye me-2"></i>Budget Status</h5>
                <a href="budgets.php" class="btn btn-sm btn-outline-secondary">Manage</a>
            </div>
            <div class="card-body">
                <?php if (empty($budgets)): ?>
                    <div class="empty-state">
                        <i class="fas fa-piggy-bank empty-state-icon"></i>
                        <h6 class="empty-state-title">No budgets set</h6>
                        <p class="empty-state-text">Create budgets to track your spending limits.</p>
                        <a href="budgets.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-1"></i> Create Budget
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($budgets, 0, 4) as $budget): ?>
                        <div class="card budget-card glass-card">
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
                                            <?= ucfirst($budget['period']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="budget-amounts">
                                    <div class="budget-spent">
                                        <?= formatCurrency($budget['spent']) ?>
                                    </div>
                                    <div class="budget-limit">of
                                        <?= formatCurrency($budget['amount']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="budget-progress">
                                <div class="budget-progress-bar <?= $budget['status'] ?>"
                                    style="width: <?= min($budget['percentage'], 100) ?>%"></div>
                            </div>
                            <div class="budget-footer">
                                <span>
                                    <?= formatCurrency($budget['remaining']) ?> remaining
                                </span>
                                <span class="budget-status <?= $budget['status'] ?>">
                                    <?php if ($budget['status'] === 'exceeded'): ?>
                                        <i class="fas fa-exclamation-circle"></i> Exceeded
                                    <?php elseif ($budget['status'] === 'warning'): ?>
                                        <i class="fas fa-exclamation-triangle"></i> Warning
                                    <?php else: ?>
                                        <i class="fas fa-check-circle"></i> On Track
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Monthly Trends Chart
        const trendsData = <?= json_encode($monthlyTrends) ?>;

        if (trendsData.length > 0) {
            initChart('trendsChart', {
                type: 'line',
                data: {
                    labels: trendsData.map(d => d.month_label),
                    datasets: [
                        {
                            label: 'Income',
                            data: trendsData.map(d => d.income),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Expenses',
                            data: trendsData.map(d => d.expense),
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // Category Breakdown Chart
        const categoryData = <?= json_encode($categoryExpenses) ?>;

        if (categoryData.length > 0) {
            initChart('categoryChart', {
                type: 'doughnut',
                data: {
                    labels: categoryData.map(c => c.name),
                    datasets: [{
                        data: categoryData.map(c => c.total),
                        backgroundColor: categoryData.map(c => c.color),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
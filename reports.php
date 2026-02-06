<?php
/**
 * Reports Page - Personal Finance Tracker
 */

require_once 'includes/session.php';
require_once 'models/Transaction.php';
require_once 'models/Category.php';
require_once 'models/User.php';

requireLogin();

$userId = getCurrentUserId();
$currentUser = getCurrentUser();

$transactionModel = new Transaction();
$categoryModel = new Category();
$userModel = new User();

// Date range
$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get report data
$categoryExpenses = $transactionModel->getCategoryWiseExpenses($userId, $startDate, $endDate);
$monthlyTrends = $transactionModel->getMonthlyTrends($userId, 12);
$totalStats = $userModel->getDashboardStats($userId);

// Calculate totals for the period
$periodFilters = ['start_date' => $startDate, 'end_date' => $endDate];
$allTransactions = $transactionModel->getAll($userId, $periodFilters, 1000, 0);

$periodIncome = array_sum(array_map(fn($t) => $t['type'] === 'income' ? $t['amount'] : 0, $allTransactions));
$periodExpense = array_sum(array_map(fn($t) => $t['type'] === 'expense' ? $t['amount'] : 0, $allTransactions));

$pageTitle = 'Reports';
$currentPage = 'reports';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Financial Reports</h1>
        <p class="page-subtitle">Analyze your spending patterns and trends</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" onclick="printReport()">
            <i class="fas fa-print me-1"></i> Print
        </button>
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-download me-1"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item"
                        href="api/export.php?format=csv&start=<?= $startDate ?>&end=<?= $endDate ?>"><i
                            class="fas fa-file-csv me-2"></i>Export CSV</a></li>
                <li><a class="dropdown-item"
                        href="api/export.php?format=pdf&start=<?= $startDate ?>&end=<?= $endDate ?>"><i
                            class="fas fa-file-pdf me-2"></i>Export PDF</a></li>
                <li><a class="dropdown-item"
                        href="api/export.php?format=excel&start=<?= $startDate ?>&end=<?= $endDate ?>"><i
                            class="fas fa-file-excel me-2"></i>Export Excel</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">From Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small">To Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Quick Select</label>
                <select class="form-select" id="quickDateSelect">
                    <option value="">Custom</option>
                    <option value="this_month">This Month</option>
                    <option value="last_month">Last Month</option>
                    <option value="this_quarter">This Quarter</option>
                    <option value="this_year">This Year</option>
                    <option value="last_year">Last Year</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-sync-alt me-1"></i> Update Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Stats -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card income h-100">
            <div class="stat-icon income"><i class="fas fa-arrow-down"></i></div>
            <div class="stat-value text-income">
                <?= formatCurrency($periodIncome) ?>
            </div>
            <div class="stat-label">Total Income</div>
            <small class="text-muted mt-2">
                <?= date('M d', strtotime($startDate)) ?> -
                <?= date('M d, Y', strtotime($endDate)) ?>
            </small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card expense h-100">
            <div class="stat-icon expense"><i class="fas fa-arrow-up"></i></div>
            <div class="stat-value text-expense">
                <?= formatCurrency($periodExpense) ?>
            </div>
            <div class="stat-label">Total Expenses</div>
            <small class="text-muted mt-2">
                <?= count($allTransactions) ?> transactions
            </small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="stat-icon balance"><i class="fas fa-chart-line"></i></div>
            <div class="stat-value"
                style="color: <?= ($periodIncome - $periodExpense) >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                <?= formatCurrency($periodIncome - $periodExpense) ?>
            </div>
            <div class="stat-label">Net Savings</div>
            <small class="text-muted mt-2">
                <?php
                $savingsRate = $periodIncome > 0 ? (($periodIncome - $periodExpense) / $periodIncome) * 100 : 0;
                echo number_format($savingsRate, 1) . '% savings rate';
                ?>
            </small>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Monthly Income vs Expenses -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Monthly Income vs Expenses</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 350px;">
                    <canvas id="monthlyBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Distribution -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Expense Distribution</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 250px;">
                    <canvas id="categoryPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Category Breakdown Table -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Expense by Category</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($categoryExpenses)): ?>
                    <div class="empty-state py-4">
                        <i class="fas fa-chart-pie empty-state-icon" style="font-size: 2rem;"></i>
                        <p class="empty-state-text">No expense data for this period</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categoryExpenses as $cat): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="rounded-circle d-inline-block"
                                                    style="width: 12px; height: 12px; background: <?= $cat['color'] ?>"></span>
                                                <i class="fas <?= $cat['icon'] ?>" style="color: <?= $cat['color'] ?>"></i>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </div>
                                        </td>
                                        <td class="text-end fw-medium">
                                            <?= formatCurrency($cat['total']) ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                <div class="progress" style="width: 50px; height: 6px;">
                                                    <div class="progress-bar"
                                                        style="width: <?= $cat['percentage'] ?>%; background: <?= $cat['color'] ?>">
                                                    </div>
                                                </div>
                                                <span class="small">
                                                    <?= number_format($cat['percentage'], 1) ?>%
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Savings Trend -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-piggy-bank me-2"></i>Savings Trend</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <canvas id="savingsTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const monthlyData = <?= json_encode($monthlyTrends) ?>;
        const categoryData = <?= json_encode($categoryExpenses) ?>;

        // Monthly Bar Chart
        if (monthlyData.length > 0) {
            initChart('monthlyBarChart', {
                type: 'bar',
                data: {
                    labels: monthlyData.map(d => d.month_label),
                    datasets: [
                        {
                            label: 'Income',
                            data: monthlyData.map(d => d.income),
                            backgroundColor: 'rgba(16, 185, 129, 0.8)',
                            borderRadius: 4
                        },
                        {
                            label: 'Expenses',
                            data: monthlyData.map(d => d.expense),
                            backgroundColor: 'rgba(239, 68, 68, 0.8)',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top' } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // Category Pie Chart
        if (categoryData.length > 0) {
            initChart('categoryPieChart', {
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
                    cutout: '65%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } }
                }
            });
        }

        // Savings Trend Chart
        if (monthlyData.length > 0) {
            let cumulative = 0;
            const cumulativeSavings = monthlyData.map(d => {
                cumulative += d.savings;
                return cumulative;
            });

            initChart('savingsTrendChart', {
                type: 'line',
                data: {
                    labels: monthlyData.map(d => d.month_label),
                    datasets: [{
                        label: 'Cumulative Savings',
                        data: cumulativeSavings,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { grid: { color: 'rgba(255,255,255,0.05)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // Quick date select
        document.getElementById('quickDateSelect').addEventListener('change', function () {
            const today = new Date();
            let start, end;

            switch (this.value) {
                case 'this_month':
                    start = new Date(today.getFullYear(), today.getMonth(), 1);
                    end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                    break;
                case 'last_month':
                    start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    end = new Date(today.getFullYear(), today.getMonth(), 0);
                    break;
                case 'this_quarter':
                    const quarter = Math.floor(today.getMonth() / 3);
                    start = new Date(today.getFullYear(), quarter * 3, 1);
                    end = new Date(today.getFullYear(), quarter * 3 + 3, 0);
                    break;
                case 'this_year':
                    start = new Date(today.getFullYear(), 0, 1);
                    end = today;
                    break;
                case 'last_year':
                    start = new Date(today.getFullYear() - 1, 0, 1);
                    end = new Date(today.getFullYear() - 1, 11, 31);
                    break;
                default:
                    return;
            }

            document.querySelector('input[name="start_date"]').value = start.toISOString().split('T')[0];
            document.querySelector('input[name="end_date"]').value = end.toISOString().split('T')[0];
        });
    });

    function printReport() {
        window.print();
    }
</script>

<?php include 'includes/footer.php'; ?>
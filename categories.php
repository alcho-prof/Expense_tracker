<?php
/**
 * Categories Page - Personal Finance Tracker
 */

require_once 'includes/session.php';
require_once 'models/Category.php';

requireLogin();

$userId = getCurrentUserId();
$currentUser = getCurrentUser();

$categoryModel = new Category();
$categories = $categoryModel->getAll($userId);

$incomeCategories = array_filter($categories, fn($c) => $c['type'] === 'income');
$expenseCategories = array_filter($categories, fn($c) => $c['type'] === 'expense');

$pageTitle = 'Categories';
$currentPage = 'categories';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Organize your transactions with custom categories</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="fas fa-plus me-1"></i> Add Category
    </button>
</div>

<div class="row g-4">
    <!-- Income Categories -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <span class="badge bg-success me-2"><i class="fas fa-arrow-down"></i></span>
                <h5 class="mb-0">Income Categories</h5>
                <span class="badge bg-secondary ms-auto">
                    <?= count($incomeCategories) ?>
                </span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($incomeCategories)): ?>
                    <div class="empty-state py-4">
                        <p class="text-muted">No income categories</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($incomeCategories as $cat): ?>
                            <li class="list-group-item d-flex align-items-center" style="background: transparent;">
                                <div class="transaction-icon me-3"
                                    style="width: 40px; height: 40px; background: <?= $cat['color'] ?>20; color: <?= $cat['color'] ?>">
                                    <i class="fas <?= $cat['icon'] ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-medium">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= $cat['is_default'] ? 'Default' : 'Custom' ?>
                                    </small>
                                </div>
                                <?php if (!$cat['is_default'] && $cat['user_id']): ?>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-secondary"
                                            onclick="editCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name']) ?>', '<?= $cat['icon'] ?>', '<?= $cat['color'] ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger"
                                            onclick="confirmDelete(<?= $cat['id'] ?>, 'category')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Expense Categories -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <span class="badge bg-danger me-2"><i class="fas fa-arrow-up"></i></span>
                <h5 class="mb-0">Expense Categories</h5>
                <span class="badge bg-secondary ms-auto">
                    <?= count($expenseCategories) ?>
                </span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($expenseCategories)): ?>
                    <div class="empty-state py-4">
                        <p class="text-muted">No expense categories</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($expenseCategories as $cat): ?>
                            <li class="list-group-item d-flex align-items-center" style="background: transparent;">
                                <div class="transaction-icon me-3"
                                    style="width: 40px; height: 40px; background: <?= $cat['color'] ?>20; color: <?= $cat['color'] ?>">
                                    <i class="fas <?= $cat['icon'] ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-medium">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= $cat['is_default'] ? 'Default' : 'Custom' ?>
                                    </small>
                                </div>
                                <?php if (!$cat['is_default'] && $cat['user_id']): ?>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-secondary"
                                            onclick="editCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name']) ?>', '<?= $cat['icon'] ?>', '<?= $cat['color'] ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger"
                                            onclick="confirmDelete(<?= $cat['id'] ?>, 'category')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="api/category.php" method="POST" id="addCategoryForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" class="form-control" name="name" placeholder="e.g., Subscriptions" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select class="form-select" name="type" required>
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Icon</label>
                        <select class="form-select" name="icon">
                            <option value="fa-tag">🏷️ Tag</option>
                            <option value="fa-shopping-cart">🛒 Shopping</option>
                            <option value="fa-utensils">🍽️ Food</option>
                            <option value="fa-car">🚗 Car</option>
                            <option value="fa-home">🏠 Home</option>
                            <option value="fa-heartbeat">❤️ Health</option>
                            <option value="fa-graduation-cap">🎓 Education</option>
                            <option value="fa-film">🎬 Entertainment</option>
                            <option value="fa-plane">✈️ Travel</option>
                            <option value="fa-gift">🎁 Gift</option>
                            <option value="fa-briefcase">💼 Work</option>
                            <option value="fa-laptop">💻 Technology</option>
                            <option value="fa-dumbbell">🏋️ Fitness</option>
                            <option value="fa-paw">🐾 Pets</option>
                            <option value="fa-chart-line">📈 Investment</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Color</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php
                            $colors = ['#ef4444', '#f97316', '#f59e0b', '#84cc16', '#10b981', '#14b8a6', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6', '#a855f7', '#ec4899'];
                            foreach ($colors as $color):
                                ?>
                                <label class="color-option">
                                    <input type="radio" name="color" value="<?= $color ?>" <?= $color === '#6366f1' ? 'checked' : '' ?>>
                                    <span style="background: <?= $color ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save
                        Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .color-option {
        cursor: pointer;
    }

    .color-option input {
        display: none;
    }

    .color-option span {
        display: inline-block;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 3px solid transparent;
        transition: all 0.2s;
    }

    .color-option input:checked+span {
        border-color: var(--text-primary);
        transform: scale(1.1);
    }

    .list-group-item {
        border-color: var(--border-light) !important;
    }
</style>

<script>
    document.getElementById('addCategoryForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        try {
            const response = await fetch('api/category.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                showToast('Category created successfully!', 'success');
                bootstrap.Modal.getInstance(document.getElementById('addCategoryModal')).hide();
                setTimeout(() => location.reload(), 500);
            } else {
                showToast(data.error || 'Failed to create category', 'danger');
            }
        } catch (error) {
            showToast('An error occurred', 'danger');
        }
    });

    function editCategory(id, name, icon, color) {
        showToast('Edit feature coming soon!', 'info');
    }
</script>

<?php include 'includes/footer.php'; ?>
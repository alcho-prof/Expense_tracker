/**
 * Personal Finance Tracker - Main JavaScript
 */

// Global state
let categories = { income: [], expense: [] };

// DOM Ready
document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initThemeToggle();
    loadCategories();
    initForms();
    initSearch();
});

// Sidebar Toggle
function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');

    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('show');

            // Create/toggle overlay for mobile
            let overlay = document.querySelector('.sidebar-overlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                document.body.appendChild(overlay);
                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }
            overlay.classList.toggle('show', sidebar.classList.contains('show'));
        });
    }
}

// Theme Toggle
function initThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    const html = document.documentElement;

    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'dark';
    html.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    if (toggle) {
        toggle.addEventListener('click', () => {
            const current = html.getAttribute('data-bs-theme');
            const newTheme = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }
}

function updateThemeIcon(theme) {
    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.innerHTML = theme === 'dark'
            ? '<i class="fas fa-moon"></i>'
            : '<i class="fas fa-sun"></i>';
    }
}

// Load Categories
async function loadCategories() {
    try {
        const response = await fetch('api/category.php?action=list');
        const data = await response.json();

        if (data.success) {
            categories.income = data.categories.filter(c => c.type === 'income');
            categories.expense = data.categories.filter(c => c.type === 'expense');
            updateCategoryDropdowns();
        }
    } catch (error) {
        console.error('Failed to load categories:', error);
    }
}

function updateCategoryDropdowns() {
    const addSelect = document.getElementById('category_id');
    const editSelect = document.getElementById('edit_category_id');

    // Get current type
    const addType = document.querySelector('input[name="type"]:checked')?.value || 'expense';
    const editType = document.querySelector('#editTransactionForm input[name="type"]:checked')?.value || 'expense';

    if (addSelect) {
        populateCategorySelect(addSelect, categories[addType]);
    }

    if (editSelect) {
        populateCategorySelect(editSelect, categories[editType]);
    }
}

function populateCategorySelect(select, categoryList) {
    const currentValue = select.value;
    select.innerHTML = '<option value="">Select Category</option>';

    categoryList.forEach(cat => {
        const option = document.createElement('option');
        option.value = cat.id;
        option.textContent = cat.name;
        option.dataset.icon = cat.icon;
        option.dataset.color = cat.color;
        select.appendChild(option);
    });

    // Restore value if it exists in new list
    if (currentValue && categoryList.find(c => c.id == currentValue)) {
        select.value = currentValue;
    }
}

// Initialize Forms
function initForms() {
    // Transaction type toggle
    document.querySelectorAll('input[name="type"]').forEach(input => {
        input.addEventListener('change', updateCategoryDropdowns);
    });

    // Add transaction form
    const addForm = document.getElementById('addTransactionForm');
    if (addForm) {
        addForm.addEventListener('submit', handleAddTransaction);
    }

    // Edit transaction form
    const editForm = document.getElementById('editTransactionForm');
    if (editForm) {
        editForm.addEventListener('submit', handleEditTransaction);
    }

    // Delete form
    const deleteForm = document.getElementById('deleteForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', handleDelete);
    }
}

async function handleAddTransaction(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const response = await fetch('api/transaction.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showToast('Transaction added successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('addTransactionModal')).hide();
            form.reset();
            document.getElementById('transaction_date').value = new Date().toISOString().split('T')[0];

            // Reload page or update UI
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.error || 'Failed to add transaction', 'danger');
        }
    } catch (error) {
        showToast('An error occurred', 'danger');
        console.error(error);
    }
}

async function handleEditTransaction(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const response = await fetch('api/transaction.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showToast('Transaction updated successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('editTransactionModal')).hide();
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.error || 'Failed to update', 'danger');
        }
    } catch (error) {
        showToast('An error occurred', 'danger');
    }
}

async function handleDelete(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showToast('Deleted successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.error || 'Failed to delete', 'danger');
        }
    } catch (error) {
        showToast('An error occurred', 'danger');
    }
}

// Edit Transaction
function editTransaction(id) {
    fetch(`api/transaction.php?action=get&id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.transaction) {
                const t = data.transaction;
                document.getElementById('edit_id').value = t.id;
                document.getElementById('edit_amount').value = t.amount;
                document.getElementById('edit_description').value = t.description;
                document.getElementById('edit_transaction_date').value = t.transaction_date;
                document.getElementById('edit_payment_method').value = t.payment_method;
                document.getElementById('edit_notes').value = t.notes || '';

                // Set type
                if (t.type === 'income') {
                    document.getElementById('editTypeIncome').checked = true;
                } else {
                    document.getElementById('editTypeExpense').checked = true;
                }

                // Update categories and set value
                updateCategoryDropdowns();
                setTimeout(() => {
                    document.getElementById('edit_category_id').value = t.category_id;
                }, 100);

                new bootstrap.Modal(document.getElementById('editTransactionModal')).show();
            }
        });
}

// Delete Confirmation
function confirmDelete(id, type = 'transaction') {
    document.getElementById('delete_id').value = id;
    document.getElementById('deleteForm').action = `api/${type}.php`;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Search
function initSearch() {
    const searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const query = e.target.value.trim();
                if (query.length >= 2) {
                    window.location.href = `transactions.php?search=${encodeURIComponent(query)}`;
                }
            }, 500);
        });
    }
}

// Toast Notifications
function showToast(message, type = 'info') {
    const container = document.querySelector('.toast-container') || createToastContainer();

    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;

    container.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();

    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

function createToastContainer() {
    const container = document.createElement('div');
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

// Charts Helper
function initChart(canvasId, config) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const ctx = canvas.getContext('2d');

    // Apply dark theme defaults
    Chart.defaults.color = getComputedStyle(document.documentElement)
        .getPropertyValue('--text-secondary').trim() || '#94a3b8';
    Chart.defaults.borderColor = 'rgba(255,255,255,0.1)';

    return new Chart(ctx, config);
}

// Category Colors
const categoryColors = [
    '#6366f1', '#22d3ee', '#10b981', '#f59e0b', '#ef4444',
    '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#06b6d4'
];

// Format Currency
function formatCurrency(amount, symbol = '₹') {
    return symbol + parseFloat(amount).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Format Date
function formatDate(dateString) {
    const options = { day: 'numeric', month: 'short', year: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-IN', options);
}

// Export functions for global use
window.editTransaction = editTransaction;
window.confirmDelete = confirmDelete;
window.showToast = showToast;
window.initChart = initChart;
window.formatCurrency = formatCurrency;
window.categoryColors = categoryColors;

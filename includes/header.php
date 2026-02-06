<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Personal Finance & Expense Tracker - Manage your income, expenses, and budgets effectively">
    <title>
        <?= $pageTitle ?? 'Finance Tracker' ?> | Personal Finance Manager
    </title>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/components.css" rel="stylesheet">
</head>

<body>
    <!-- Sidebar Navigation -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-brand">
                <i class="fas fa-wallet"></i>
                <span>FinTrack</span>
            </a>
        </div>

        <ul class="sidebar-nav">
            <li class="sidebar-item <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <a href="index.php" class="sidebar-link">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item <?= ($currentPage ?? '') === 'transactions' ? 'active' : '' ?>">
                <a href="transactions.php" class="sidebar-link">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transactions</span>
                </a>
            </li>
            <li class="sidebar-item <?= ($currentPage ?? '') === 'budgets' ? 'active' : '' ?>">
                <a href="budgets.php" class="sidebar-link">
                    <i class="fas fa-piggy-bank"></i>
                    <span>Budgets</span>
                </a>
            </li>
            <li class="sidebar-item <?= ($currentPage ?? '') === 'categories' ? 'active' : '' ?>">
                <a href="categories.php" class="sidebar-link">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="sidebar-item <?= ($currentPage ?? '') === 'reports' ? 'active' : '' ?>">
                <a href="reports.php" class="sidebar-link">
                    <i class="fas fa-file-export"></i>
                    <span>Reports</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a href="profile.php" class="sidebar-link">
                <i class="fas fa-user-circle"></i>
                <span>Profile</span>
            </a>
            <a href="logout.php" class="sidebar-link text-danger">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Navigation -->
        <nav class="top-navbar">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>

            <div class="navbar-content">
                <div class="search-box d-none d-md-block">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search transactions..." id="globalSearch">
                </div>

                <div class="navbar-actions">
                    <button class="btn btn-primary btn-add-new" data-bs-toggle="modal"
                        data-bs-target="#addTransactionModal">
                        <i class="fas fa-plus"></i>
                        <span class="d-none d-md-inline">Add Transaction</span>
                    </button>

                    <div class="theme-toggle" id="themeToggle">
                        <i class="fas fa-moon"></i>
                    </div>

                    <div class="dropdown">
                        <button class="user-menu" data-bs-toggle="dropdown">
                            <img src="assets/images/default-avatar.svg" alt="User" class="user-avatar">
                            <span class="d-none d-md-inline">
                                <?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username'] ?? 'User') ?>
                            </span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a>
                            </li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i
                                        class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Flash Messages -->
        <?php if ($flash = getFlashMessage()): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show mx-4 mt-3" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Page Content -->
        <div class="page-content">
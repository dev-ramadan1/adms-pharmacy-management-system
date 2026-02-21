<!-- Sidebar -->
<aside class="sidebar" id="sidebar" style="z-index: 10000!important;">
    <nav class="sidebar-menu">
        <a href="dashboard.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="pos.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : ''; ?>">
            <i class="fas fa-cash-register"></i>
            <span>Point of Sale</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="manage_medicines.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'manage_medicines.php' ? 'active' : ''; ?>">
            <i class="fas fa-pills"></i>
            <span>Manage Medicines</span>
        </a>
        
        <a href="manage_staff.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'manage_staff.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Manage Staff</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="sales_history.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales_history.php' ? 'active' : ''; ?>">
            <i class="fas fa-history"></i>
            <span>Sales History</span>
        </a>
        
        <a href="reports.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>

        <a href="profits.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'profits.php' ? 'active' : ''; ?>">
            <i class="fas fa-money-bill-wave"></i>
            <span>Profits</span>
        </a>
        
        <a href="activity_log.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'activity_log.php' ? 'active' : ''; ?>">
            <i class="fas fa-clipboard-list"></i>
            <span>Activity Log</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="profile.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-cog"></i>
            <span>Profile Settings</span>
        </a>
    </nav>
</aside>

<!-- Main Content -->
<main class="main-content" id="mainContent">
    <div class="container">
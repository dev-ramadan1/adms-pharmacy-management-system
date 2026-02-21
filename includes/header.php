<?php
require_once '../config/database.php';
redirectIfNotLoggedIn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#1a472a">
    <title><?php echo isset($page_title) ? $page_title . ' - ADMS Pharmacy' : 'ADMS Pharmacy'; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a472a;
            --primary-light: #2d6a4f;
            --primary-dark: #0d2818;
            --accent-color: #fffef2;
            --secondary-color: #40916c;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --bg-light: #f9fafb;
            --bg-white: #ffffff;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 500ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.5;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Header Styles */
        .main-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: var(--accent-color);
            padding: 1rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            height: 70px;
            transition: all var(--transition-base);
            
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 100%;
            padding: 0 1.5rem;
            max-width: 100%;
        }

        /* Logo Styles */
        .logo {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all var(--transition-base);
            text-decoration: none;
            flex-shrink: 0;
        }

        .logo:hover {
            transform: translateY(-1px);
        }

        .logo-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.08) 100%);
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.2);
            overflow: hidden;
            transition: all var(--transition-base);
            border: 2px solid rgba(255, 255, 255, 0.25);
            flex-shrink: 0;
        }

        .logo-icon:hover {
            transform: rotate(-5deg) scale(1.05);
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }

        .logo-icon i {
            font-size: 32px;
            color: white;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            transition: all var(--transition-base);
        }

        .logo-icon img {
            width: 80%;
            height: 80%;
            object-fit: contain;
            filter: brightness(0) invert(1) drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
            transition: all var(--transition-base);
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
        }

        .logo-text h1 {
            margin: 0;
            font-size: 1.625rem;
            font-weight: 700;
            color: white;
            letter-spacing: -0.025em;
            line-height: 1.1;
            font-family: 'Poppins', sans-serif;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .logo-text p {
            margin: 0;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 400;
            letter-spacing: 0.5px;
            margin-top: 2px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
            letter-spacing: 0.05em;
            font-weight: 500;
            text-transform: uppercase;
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--radius-md);
            transition: all var(--transition-fast);
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mobile-menu-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.05);
        }

        .mobile-menu-btn:active {
            transform: scale(0.95);
        }

        /* User Info Section */
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-shrink: 0;
        }

        /* Notifications */
        .notifications {
            position: relative;
        }

        .notifications .btn {
            position: relative;
            padding: 0.5rem;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.5);
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* User Profile */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-xl);
            cursor: pointer;
            transition: all var(--transition-base);
            min-width: 180px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-profile:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-color) 0%, #e5e7eb 100%);
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.125rem;
            box-shadow: var(--shadow-md);
            border: 2px solid white;
            transition: all var(--transition-base);
        }

        .user-profile:hover .avatar {
            transform: scale(1.1) rotate(5deg);
        }

        .user-details {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .user-name {
            font-weight: 600;
            color: white;
            font-size: 0.875rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 120px;
        }

        .user-role {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            text-transform: capitalize;
            margin-top: 0.125rem;
        }

        /* Logout Button */
        .user-info .btn-danger {
            width: 44px;
            height: 44px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            border: none;
            border-radius: var(--radius-md);
            transition: all var(--transition-base);
        }

        .user-info .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3);
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        }

        .user-info .btn-danger:active {
            transform: translateY(0);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .header-content {
                padding: 0 1rem;
            }
            
            .user-profile {
                min-width: 160px;
            }
        }

        @media (max-width: 768px) {
            .main-header {
                height: 70px;
                padding: 0.5rem 0;
            }
            
            .header-content {
                padding: 0 1rem;
                gap: 0.8rem;
            }
            
            .logo {
                flex: 1;
                min-width: 0;
                gap: 0.6rem;
            }
            
            .logo-icon {
                width: 50px;
                height: 50px;
                border-radius: var(--radius-md);
                flex-shrink: 0;
            }

            .logo-icon i {
                font-size: 26px;
            }

            .logo-icon img {
                width: 85%;
                height: 85%;
            }
            
            .logo-text h1 {
                font-size: 1.3rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .logo-text p {
                font-size: 0.65rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .mobile-menu-btn {
                display: flex;
                order: 2;
            }
            
            .user-info {
                display: none;
            }
            
            /* Mobile user menu */
            .mobile-user-menu {
                display: none !important;
                align-items: center;
                gap: 0.5rem;
                order: 3;
            }
            
            .mobile-user-menu.active {
                display: flex !important;
            }
            
            .mobile-notifications-btn,
            .mobile-profile-btn {
                width: 40px;
                height: 40px;
                padding: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                border-radius: var(--radius-md);
                cursor: pointer;
                transition: all var(--transition-fast);
                position: relative;
            }

            .mobile-notifications-btn {
                position: relative;
            }

            .mobile-notification-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                background: var(--danger-color);
                color: white;
                font-size: 0.65rem;
                font-weight: 700;
                width: 18px;
                height: 18px;
                border-radius: 50%;
                display: none;
                align-items: center;
                justify-content: center;
                border: 2px solid white;
                box-shadow: 0 0 8px rgba(239, 68, 68, 0.6);
                animation: pulse 2s infinite;
            }

            .mobile-notification-badge:not(:empty) {
                display: flex;
            }
            
            
            .mobile-notifications-btn:hover,
            .mobile-profile-btn:hover {
                background: rgba(255, 255, 255, 0.15);
                transform: scale(1.05);
            }
            
            .mobile-profile-dropdown {
                display: none;
                position: absolute;
                top: 70px;
                right: 1rem;
                background: white;
                border-radius: var(--radius-lg);
                box-shadow: var(--shadow-xl);
                min-width: 200px;
                z-index: 999;
                overflow: hidden;
            }
            
            .mobile-profile-dropdown.active {
                display: block;
            }
            
            .mobile-profile-dropdown .dropdown-header {
                padding: 1rem;
                background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
                color: white;
                text-align: center;
            }
            
            .mobile-profile-dropdown .dropdown-header .user-name {
                font-weight: 600;
                margin-bottom: 0.25rem;
            }
            
            .mobile-profile-dropdown .dropdown-header .user-role {
                font-size: 0.875rem;
                opacity: 0.9;
            }
            
            .mobile-profile-dropdown .dropdown-divider {
                height: 1px;
                background: var(--border-color);
                margin: 0;
            }
            
            .mobile-profile-dropdown .dropdown-menu {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            
            .mobile-profile-dropdown .dropdown-menu li {
                margin: 0;
            }
            
            .mobile-profile-dropdown .dropdown-menu a {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.75rem 1rem;
                color: var(--text-dark);
                text-decoration: none;
                transition: all var(--transition-fast);
                border: none;
                background: transparent;
                width: 100%;
                cursor: pointer;
                font-size: 1rem;
            }
            
            .mobile-profile-dropdown .dropdown-menu a:hover {
                background: var(--bg-light);
                padding-left: 1.25rem;
            }
            
            .mobile-profile-dropdown .dropdown-menu a.logout {
                color: var(--danger-color);
            }
            
            .mobile-profile-dropdown .dropdown-menu a.logout:hover {
                background: rgba(239, 68, 68, 0.1);
            }
            
            .user-profile {
                min-width: auto;
                padding: 0.375rem 0.75rem;
                background: rgba(255, 255, 255, 0.05);
            }
            
            .user-details {
                display: none;
            }
            
            .avatar {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .notifications .btn,
            .user-info .btn-danger {
                width: 40px;
                height: 40px;
            }
        }

        @media (max-width: 640px) {
            .logo-text h1 {
                font-size: 1.125rem;
            }
            
            .logo-text p {
                display: none;
            }
            
            .user-profile {
                padding: 0.25rem;
                background: transparent;
                border: none;
            }
            
            .user-profile:hover {
                background: transparent;
            }
        }

        @media (max-width: 480px) {
            .main-header {
                height: 60px;
            }
            
            .header-content {
                padding: 0 0.75rem;
            }
            
            .logo-icon {
                width: 36px;
                height: 36px;
            }
            
            .logo-text h1 {
                font-size: 1rem;
            }
            
            .mobile-menu-btn {
                width: 36px;
                height: 36px;
                font-size: 1.25rem;
            }
            
            .notifications .btn,
            .user-info .btn-danger {
                width: 36px;
                height: 36px;
            }
            
            .avatar {
                width: 32px;
                height: 32px;
                font-size: 0.875rem;
            }
        }

        @media (max-width: 360px) {
            .logo-text h1 {
                display: none;
            }
            
            .logo-icon {
                margin-right: 0;
            }
        }

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            .main-header {
                background: linear-gradient(135deg, #0d2818 0%, #1a472a 100%);
            }
            
            .avatar {
                background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
                color: white;
            }
        }

        /* Print styles */
        @media print {
            .main-header {
                display: none !important;
            }
        }

        /* High contrast mode support */
        @media (prefers-contrast: high) {
            .logo-icon {
                border: 2px solid white;
            }
            
            .user-profile {
                border: 2px solid white;
            }
            
            .notification-count {
                border: 1px solid white;
            }
        }

        /* Reduced motion support */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
            
            .notification-count {
                animation: none;
            }
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .user-profile,
            .mobile-menu-btn,
            .notifications .btn,
            .user-info .btn-danger {
                min-height: 44px;
                min-width: 44px;
            }
            
            .logo {
                padding: 0.5rem 0;
            }
        }

        /* Landscape orientation */
        @media (max-height: 500px) and (orientation: landscape) {
            .main-header {
                height: 55px;
                padding: 0.5rem 0;
            }
            
            .logo-icon {
                width: 35px;
                height: 35px;
            }
            
            .avatar {
                width: 30px;
                height: 30px;
            }
        }
    </style>
    
    <!-- Site URL constant for JavaScript API calls -->
    <script>
        const SITE_URL = '<?php echo SITE_URL; ?>';
        
        // Helper function to get API endpoint URL
        function getApiUrl(endpoint) {
            return SITE_URL + 'api/' + endpoint.replace(/^\/api\//, '').replace(/^\//, '');
        }
    </script>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="container header-content">
            <a href="<?php echo isAdmin() ? 'dashboard.php' : 'dashboard.php'; ?>" class="logo">
                <div class="logo-icon">
                    <img src="../images/logo.png" alt="ADMS Pharmacy Logo">
                </div>
                <div class="logo-text">
                    <h1>ADMS Pharmacy</h1>
                    <p>Sales Management System</p>
                </div>
            </a>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu" aria-expanded="false">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Mobile User Menu (shown on small screens) -->
            <div class="mobile-user-menu" id="mobileUserMenu">
                <button class="mobile-notifications-btn" id="mobileNotificationsBtn" aria-label="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notification-count mobile-notification-badge">0</span>
                </button>
                <button class="mobile-profile-btn" id="mobileProfileBtn" aria-label="User profile menu">
                    <i class="fas fa-user"></i>
                </button>
            </div>
            
            <!-- Mobile Profile Dropdown Menu -->
            <div class="mobile-profile-dropdown" id="mobileProfileDropdown">
                <div class="dropdown-header">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                    <div class="user-role"><?php echo ucfirst($_SESSION['role']); ?></div>
                </div>
                <ul class="dropdown-menu">
                    <li><a href="<?php echo isAdmin() ? 'profile.php' : 'profile.php'; ?>"><i class="fas fa-user-cog"></i> Profile</a></li>
                    <li><a href="../auth/logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
            
            <div class="user-info">
                <div class="notifications">
                    <button class="btn btn-sm btn-outline" id="notificationsBtn" aria-label="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count">0</span>
                    </button>
                </div>
                
                <div class="user-profile" id="userProfile" role="button" tabindex="0" aria-label="User profile">
                    <div class="avatar" aria-hidden="true">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name" title="<?php echo htmlspecialchars($_SESSION['full_name']); ?>">
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </div>
                        <div class="user-role">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </div>
                    </div>
                </div>
                
                <a href="../auth/logout.php" class="btn btn-sm btn-danger" aria-label="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Notifications Dropdown (Hidden by default) -->
    <div class="notifications-dropdown" id="notificationsDropdown" style="display: none;">
        <div class="notifications-header">
            <h4>Notifications</h4>
            <button class="btn btn-sm btn-outline" id="clearNotifications">Clear All</button>
        </div>
        <div class="notifications-list" id="notificationsList">
            <!-- Notifications will be loaded here -->
        </div>
        <div class="notifications-footer">
            <a href="#" class="view-all">View All Notifications</a>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        
        if (mobileMenuBtn && sidebar) {
            mobileMenuBtn.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                this.setAttribute('aria-expanded', sidebar.classList.contains('active'));
                this.classList.toggle('active');
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 768 && 
                    sidebar && 
                    sidebar.classList.contains('active') &&
                    !sidebar.contains(event.target) && 
                    !mobileMenuBtn.contains(event.target)) {
                    sidebar.classList.remove('active');
                    mobileMenuBtn.setAttribute('aria-expanded', 'false');
                    mobileMenuBtn.classList.remove('active');
                }
            });
        }
        
        // Notifications dropdown
        const notificationsBtn = document.getElementById('notificationsBtn');
        const notificationsDropdown = document.getElementById('notificationsDropdown');
        
        if (notificationsBtn && notificationsDropdown) {
            notificationsBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationsDropdown.style.display = 
                    notificationsDropdown.style.display === 'none' ? 'block' : 'none';
                loadNotifications();
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(event) {
                if (!notificationsBtn.contains(event.target) && 
                    !notificationsDropdown.contains(event.target)) {
                    notificationsDropdown.style.display = 'none';
                }
            });
        }
        
        // User profile dropdown (optional enhancement)
        const userProfile = document.getElementById('userProfile');
        if (userProfile) {
            userProfile.addEventListener('click', function() {
                // Show profile menu or navigate to profile page
                window.location.href = '<?php echo isAdmin() ? "profile.php" : "profile.php"; ?>';
            });
            
            // Add keyboard support
            userProfile.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        }
        
        // Load notifications
        async function loadNotifications() {
            try {
                const response = await fetch(SITE_URL + 'api/get_notifications.php');
                const data = await response.json();
                
                // Get all notification count elements (both desktop and mobile)
                const allNotificationCounts = document.querySelectorAll('.notification-count');
                const notificationsList = document.getElementById('notificationsList');
                
                if (data.low_stock_count > 0) {
                    // Update all notification badges
                    allNotificationCounts.forEach(counter => {
                        counter.textContent = data.low_stock_count;
                        counter.style.display = 'flex';
                    });
                    
                    // Add notification items
                    if (notificationsList) {
                        notificationsList.innerHTML = `
                            <div class="notification-item">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                                <div class="notification-content">
                                    <p>${data.low_stock_count} medicines are low on stock</p>
                                    <span class="notification-time">Just now</span>
                                </div>
                            </div>
                        `;
                    }
                } else {
                    // Hide all notification badges
                    allNotificationCounts.forEach(counter => {
                        counter.style.display = 'none';
                        counter.textContent = '0';
                    });
                    
                    if (notificationsList) {
                        notificationsList.innerHTML = `
                            <div class="notification-item empty">
                                <i class="fas fa-bell-slash"></i>
                                <div class="notification-content">
                                    <p>No new notifications</p>
                                </div>
                            </div>
                        `;
                    }
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
            }
        }
        
        // Check notifications periodically (every 30 seconds)
        setInterval(loadNotifications, 30000);
        
        // Initial load
        loadNotifications();
        
        // Mobile profile dropdown
        const mobileProfileBtn = document.getElementById('mobileProfileBtn');
        const mobileProfileDropdown = document.getElementById('mobileProfileDropdown');
        const mobileNotificationsBtn = document.getElementById('mobileNotificationsBtn');
        
        if (mobileProfileBtn && mobileProfileDropdown) {
            mobileProfileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                mobileProfileDropdown.classList.toggle('active');
                // Close notifications if open
                if (notificationsDropdown && notificationsDropdown.style.display === 'block') {
                    notificationsDropdown.style.display = 'none';
                }
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(event) {
                if (!mobileProfileBtn.contains(event.target) && 
                    !mobileProfileDropdown.contains(event.target)) {
                    mobileProfileDropdown.classList.remove('active');
                }
            });
            
            // Close dropdown when a link is clicked
            mobileProfileDropdown.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    mobileProfileDropdown.classList.remove('active');
                });
            });
        }
        
        // Mobile notifications button
        if (mobileNotificationsBtn) {
            mobileNotificationsBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                // Close profile dropdown if open
                if (mobileProfileDropdown && mobileProfileDropdown.classList.contains('active')) {
                    mobileProfileDropdown.classList.remove('active');
                }
                // Toggle notifications
                if (notificationsDropdown) {
                    notificationsDropdown.style.display = 
                        notificationsDropdown.style.display === 'none' ? 'block' : 'none';
                    loadNotifications();
                }
            });
        }
        
        // Add styles for mobile user menu
        const mobileMenuStyles = document.createElement('style');
        mobileMenuStyles.textContent = `
            @media (max-width: 768px) {
                .mobile-user-menu {
                    display: flex !important;
                }
            }
            
            @media (min-width: 769px) {
                .mobile-user-menu {
                    display: none !important;
                }
                
                .mobile-profile-dropdown {
                    display: none !important;
                }
            }
        `;
        document.head.appendChild(mobileMenuStyles);
        
        // Add styles for notifications dropdown
        const style = document.createElement('style');
        style.textContent = `
            .notifications-dropdown {
                position: absolute;
                top: 70px;
                right: 20px;
                width: 350px;
                background: white;
                border-radius: 12px;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
                z-index: 1001;
                overflow: hidden;
                animation: slideDown 0.3s ease;
            }
            
            @keyframes slideDown {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .notifications-header {
                padding: 1rem;
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-bottom: 1px solid #e5e7eb;
                background: #f9fafb;
            }
            
            .notifications-header h4 {
                margin: 0;
                color: #1f2937;
                font-size: 1rem;
                font-weight: 600;
            }
            
            .notifications-list {
                max-height: 400px;
                overflow-y: auto;
            }
            
            .notification-item {
                padding: 1rem;
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                border-bottom: 1px solid #f3f4f6;
                transition: background-color 0.2s;
                cursor: pointer;
            }
            
            .notification-item:hover {
                background-color: #f9fafb;
            }
            
            .notification-item.empty {
                text-align: center;
                justify-content: center;
                color: #9ca3af;
                cursor: default;
            }
            
            .notification-item i {
                margin-top: 0.25rem;
                font-size: 1.125rem;
            }
            
            .notification-content {
                flex: 1;
            }
            
            .notification-content p {
                margin: 0 0 0.25rem 0;
                color: #374151;
                font-size: 0.875rem;
            }
            
            .notification-time {
                font-size: 0.75rem;
                color: #9ca3af;
            }
            
            .notifications-footer {
                padding: 0.75rem 1rem;
                text-align: center;
                border-top: 1px solid #e5e7eb;
                background: #f9fafb;
            }
            
            .view-all {
                color: #3b82f6;
                text-decoration: none;
                font-size: 0.875rem;
                font-weight: 500;
            }
            
            .view-all:hover {
                text-decoration: underline;
            }
            
            @media (max-width: 768px) {
                .notifications-dropdown {
                    width: 300px;
                    right: 10px;
                    top: 65px;
                }
            }
            
            @media (max-width: 480px) {
                .notifications-dropdown {
                    width: calc(100vw - 40px);
                    right: 20px;
                    left: 20px;
                    top: 60px;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                // Close dropdowns on resize
                if (notificationsDropdown) {
                    notificationsDropdown.style.display = 'none';
                }
                if (sidebar && sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                    if (mobileMenuBtn) {
                        mobileMenuBtn.setAttribute('aria-expanded', 'false');
                        mobileMenuBtn.classList.remove('active');
                    }
                }
            }, 250);
        });
        
        // Add focus styles for accessibility
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                document.body.classList.add('keyboard-navigation');
            }
        });
        
        document.addEventListener('mousedown', function() {
            document.body.classList.remove('keyboard-navigation');
        });
        
        // Add keyboard navigation styles
        const keyboardStyles = document.createElement('style');
        keyboardStyles.textContent = `
            .keyboard-navigation *:focus {
                outline: 2px solid #3b82f6;
                outline-offset: 2px;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            }
        `;
        document.head.appendChild(keyboardStyles);
    </script>
</body>
</html>
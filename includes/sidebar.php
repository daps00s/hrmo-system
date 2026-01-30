<?php
// File: includes/sidebar.php

// Determine the correct base path for navigation
$current_script = $_SERVER['SCRIPT_NAME'];
$nav_base_path = '';

if (strpos($current_script, '/modules/') !== false) {
    // We're in modules directory
    if (strpos($current_script, '/modules/employees/') !== false) {
        $nav_base_path = '../../';
    } elseif (strpos($current_script, '/modules/step_increment/') !== false) {
        $nav_base_path = '../../';
    } elseif (strpos($current_script, '/modules/loyalty_awards/') !== false) {
        $nav_base_path = '../../';
    } elseif (strpos($current_script, '/modules/retirement/') !== false) {
        $nav_base_path = '../../';
    } elseif (strpos($current_script, '/modules/reports/') !== false) {
        $nav_base_path = '../../';
    } elseif (strpos($current_script, '/modules/settings/') !== false) {
        $nav_base_path = '../../';
    } else {
        // modules root (dashboard.php)
        $nav_base_path = '../';
    }
} else {
    // We're in includes directory or root
    $nav_base_path = '../';
}

// Static logo path - always use the same path regardless of location
$logo_path = $nav_base_path . 'assets/images/logo.png';
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <img src="<?php echo $logo_path; ?>" alt="Logo" class="sidebar-logo"
                 onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSIyOCIgZmlsbD0id2hpdGUiLz48cGF0aCBkPSJNMjAgMjBMNDAgMjBNMzAgMjBMMzAgNDBNMzUgMzVMNDAgNDBNMzAgMzVMMzUgMzBNMjAgNDBMNDAgNDBNMzAgMTVWMjAiIHN0cm9rZT0iIzY2N2VlYSIgc3Ryb2tlLXdpZHRoPSIzIiBzdHJva2UtbGluZWNhcD0icm91bmQiLz48L3N2Zz4=';">
        </div>
        <h2>LGU Camiling</h2>
        <small>HRMO System</small>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/dashboard.php" 
               class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/employees/employee_directory.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'employees/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> <span>Employees</span>
            </a>
        </li>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/step_increment/pending_increments.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'step_increment/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> <span>Step Increments</span>
            </a>
        </li>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/loyalty_awards/award_schedule.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'loyalty_awards/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-award"></i> <span>Loyalty Awards</span>
            </a>
        </li>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/retirement/forecast.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'retirement/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-user-clock"></i> <span>Retirement</span>
            </a>
        </li>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/reports/employee_report.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'reports/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> <span>Reports</span>
            </a>
        </li>
        <?php if ($_SESSION['user_role'] == 'admin'): ?>
        <li>
            <a href="<?php echo $nav_base_path; ?>modules/settings/users.php" 
               class="<?php echo strpos($_SERVER['PHP_SELF'], 'settings/') !== false ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> <span>Settings</span>
            </a>
        </li>
        <?php endif; ?>
        <li>
            <a href="<?php echo $nav_base_path; ?>logout.php">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
        </li>
    </ul>
    
    <!-- User Info in Sidebar -->
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar-small">
                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
            </div>
        </div>
    </div>
</aside>

<style>
/* Logo Container */
.logo-container {
    width: 60px;
    height: 60px;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-logo {
    width: 100%;
    height: 100%;
    object-fit: contain;
    background: white;
    border-radius: 50%;
    padding: 5px;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

/* Sidebar Footer */
.sidebar-footer {
    position: absolute;
    bottom: 0;
    width: 100%;
    padding: 15px;
    border-top: 1px solid rgba(255,255,255,0.1);
    background: rgba(0, 0, 0, 0.1);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #b0b7c3;
}

.user-avatar-small {
    width: 35px;
    height: 35px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.9rem;
    flex-shrink: 0;
}

.user-details {
    flex: 1;
    overflow: hidden;
}

.user-name {
    font-size: 0.85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
}

.user-role {
    font-size: 0.75rem;
    color: #8a9bb2;
}

/* Responsive */
@media (max-width: 768px) {
    .logo-container {
        width: 50px;
        height: 50px;
    }
    
    .user-name, .user-role {
        display: none;
    }
    
    .user-avatar-small {
        width: 30px;
        height: 30px;
        font-size: 0.8rem;
    }
}
</style>
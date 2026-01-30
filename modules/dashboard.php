<?php
// File: modules/dashboard.php

// Use relative paths for includes
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$page_title = 'Dashboard';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// No need for base_path variable here since header handles it
?>

<div class="main-content">
    <div class="top-nav">
        <h1>Dashboard</h1>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
                <div style="font-size: 0.9rem; color: #666;"><?php echo ucfirst($_SESSION['user_role']); ?></div>
            </div>
        </div>
    </div>
    
    <?php
    // Get counts for widgets
    $total_employees = $conn->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'")->fetch_assoc()['count'];
    $pending_increments = $conn->query("SELECT COUNT(*) as count FROM step_increments WHERE status = 'pending'")->fetch_assoc()['count'];
    $pending_awards = $conn->query("SELECT COUNT(*) as count FROM loyalty_awards WHERE status = 'pending'")->fetch_assoc()['count'];
    $upcoming_retirements = $conn->query("SELECT COUNT(*) as count FROM retirement_forecast WHERE status = 'pending' AND projected_date <= DATE_ADD(CURDATE(), INTERVAL 6 MONTH)")->fetch_assoc()['count'];
    ?>
    
    <!-- Widgets -->
    <div class="widgets-container">
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Total Employees</div>
                <div class="widget-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($total_employees); ?></div>
            <div class="widget-footer">Active employees</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Pending Step Increments</div>
                <div class="widget-icon"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($pending_increments); ?></div>
            <div class="widget-footer">Awaiting processing</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Pending Loyalty Awards</div>
                <div class="widget-icon"><i class="fas fa-award"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($pending_awards); ?></div>
            <div class="widget-footer">Need attention</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Upcoming Retirements</div>
                <div class="widget-icon"><i class="fas fa-user-clock"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($upcoming_retirements); ?></div>
            <div class="widget-footer">Next 6 months</div>
        </div>
    </div>
    
    <!-- Recent Activities -->
    <div class="table-container">
        <h2 style="margin-bottom: 20px;">Recent Activities</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $activity_query = "
                    SELECT al.*, u.username, u.full_name 
                    FROM activity_logs al 
                    LEFT JOIN users u ON al.user_id = u.id 
                    ORDER BY al.created_at DESC 
                    LIMIT 10
                ";
                $result = $conn->query($activity_query);
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . date('M d, Y h:i A', strtotime($row['created_at'])) . '</td>';
                        echo '<td>' . htmlspecialchars($row['full_name'] ?: 'System') . '</td>';
                        echo '<td>' . htmlspecialchars($row['action']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['details'] ?: '-') . '</td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr><td colspan="4" style="text-align: center;">No recent activities</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
    
    <!-- Upcoming Events -->
    <div class="table-container" style="margin-top: 20px;">
        <h2 style="margin-bottom: 20px;">Upcoming Events (Next 30 Days)</h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Step Increments Due -->
            <div>
                <h3 style="color: #667eea; margin-bottom: 10px;"><i class="fas fa-chart-line"></i> Step Increments Due</h3>
                <?php
                $increments_query = "
                    SELECT e.first_name, e.last_name, e.position_title, si.effective_date 
                    FROM step_increments si 
                    JOIN employees e ON si.employee_id = e.id 
                    WHERE si.status = 'pending' 
                    AND si.effective_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    ORDER BY si.effective_date 
                    LIMIT 5
                ";
                $increments_result = $conn->query($increments_query);
                
                if ($increments_result->num_rows > 0) {
                    while ($row = $increments_result->fetch_assoc()) {
                        echo '<div style="background: #f8f9fa; padding: 10px; margin-bottom: 8px; border-radius: 5px; border-left: 4px solid #667eea;">';
                        echo '<strong>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</strong><br>';
                        echo '<small>' . htmlspecialchars($row['position_title']) . '</small><br>';
                        echo '<small style="color: #666;">Due: ' . date('M d, Y', strtotime($row['effective_date'])) . '</small>';
                        echo '</div>';
                    }
                } else {
                    echo '<p style="color: #666;">No step increments due in next 30 days</p>';
                }
                ?>
            </div>
            
            <!-- Loyalty Awards Due -->
            <div>
                <h3 style="color: #28a745; margin-bottom: 10px;"><i class="fas fa-award"></i> Loyalty Awards Due</h3>
                <?php
                // Calculate employees with upcoming service anniversaries
                $awards_query = "
                    SELECT e.*,
                           YEAR(CURDATE()) - YEAR(e.date_of_original_appointment) as current_years,
                           DATE_ADD(e.date_of_original_appointment, 
                                   INTERVAL (10 * CEILING((YEAR(CURDATE()) - YEAR(e.date_of_original_appointment) + 1) / 10)) YEAR) as next_award_date
                    FROM employees e 
                    WHERE e.status = 'active'
                    AND DATE_ADD(e.date_of_original_appointment, 
                                INTERVAL (10 * CEILING((YEAR(CURDATE()) - YEAR(e.date_of_original_appointment) + 1) / 10)) YEAR) 
                        BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    ORDER BY next_award_date 
                    LIMIT 5
                ";
                $awards_result = $conn->query($awards_query);
                
                if ($awards_result->num_rows > 0) {
                    while ($row = $awards_result->fetch_assoc()) {
                        $next_award_years = floor((strtotime($row['next_award_date']) - strtotime($row['date_of_original_appointment'])) / (365 * 24 * 60 * 60));
                        echo '<div style="background: #f8f9fa; padding: 10px; margin-bottom: 8px; border-radius: 5px; border-left: 4px solid #28a745;">';
                        echo '<strong>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</strong><br>';
                        echo '<small>' . htmlspecialchars($row['position_title']) . '</small><br>';
                        echo '<small style="color: #666;">' . $next_award_years . 'th Year - Due: ' . date('M d, Y', strtotime($row['next_award_date'])) . '</small>';
                        echo '</div>';
                    }
                } else {
                    echo '<p style="color: #666;">No loyalty awards due in next 30 days</p>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php 
// Include footer - it knows the correct path
require_once '../includes/footer.php'; 
?>
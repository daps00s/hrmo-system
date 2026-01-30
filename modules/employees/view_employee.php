<?php
// File: modules/employees/view_employee.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

$page_title = 'View Employee';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

// Check if employee ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: employee_directory.php?msg=' . urlencode('Invalid employee ID'));
    exit;
}

$employee_id = (int)$_GET['id'];

// Fetch employee data with years of service calculation
$query = "
    SELECT e.*,
           TIMESTAMPDIFF(YEAR, e.date_of_original_appointment, CURDATE()) as years_of_service,
           TIMESTAMPDIFF(YEAR, e.birthdate, CURDATE()) as current_age
    FROM employees e
    WHERE e.id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    header('Location: employee_directory.php?msg=' . urlencode('Employee not found'));
    exit;
}

// Get step increment history
$increments_query = "SELECT * FROM step_increments WHERE employee_id = ? ORDER BY increment_date DESC";
$increments_stmt = $conn->prepare($increments_query);
$increments_stmt->bind_param("i", $employee_id);
$increments_stmt->execute();
$increments_result = $increments_stmt->get_result();

// Get loyalty awards
$awards_query = "SELECT * FROM loyalty_awards WHERE employee_id = ? ORDER BY award_year DESC";
$awards_stmt = $conn->prepare($awards_query);
$awards_stmt->bind_param("i", $employee_id);
$awards_stmt->execute();
$awards_result = $awards_stmt->get_result();

// Get retirement forecast
$retirement_query = "SELECT * FROM retirement_forecast WHERE employee_id = ? ORDER BY projected_date";
$retirement_stmt = $conn->prepare($retirement_query);
$retirement_stmt->bind_param("i", $employee_id);
$retirement_stmt->execute();
$retirement_result = $retirement_stmt->get_result();

// Check for success message
if (isset($_GET['msg'])) {
    $success_msg = urldecode($_GET['msg']);
}
?>

<div class="main-content">
    <div class="top-nav">
        <h1>Employee Profile</h1>
        <div class="user-info">
            <a href="employee_directory.php" class="btn btn-sm">Back to Directory</a>
            <a href="edit_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-sm btn-warning">Edit</a>
        </div>
    </div>
    
    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    
    <div class="form-container">
        <!-- Employee Information Card -->
        <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
            <div style="display: flex; align-items: center; margin-bottom: 30px;">
                <div style="width: 100px; height: 100px; background: #667eea; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold; margin-right: 20px;">
                    <?php echo strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)); ?>
                </div>
                <div>
                    <h2 style="margin: 0; color: #2c3e50;"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h2>
                    <p style="margin: 5px 0; color: #666;"><?php echo htmlspecialchars($employee['position_title']); ?></p>
                    <p style="margin: 0; color: #666;">Item No: <?php echo htmlspecialchars($employee['item_number'] ?: 'N/A'); ?></p>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div>
                    <h4 style="color: #667eea; margin-bottom: 10px;">Basic Information</h4>
                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($employee['last_name'] . ', ' . $employee['first_name'] . ' ' . ($employee['middle_name'] ?: '')); ?></p>
                    <p><strong>Birthdate:</strong> <?php echo date('F d, Y', strtotime($employee['birthdate'])); ?> (Age: <?php echo $employee['current_age']; ?>)</p>
                    <p><strong>Status:</strong> 
                        <span class="status-badge status-<?php echo $employee['status']; ?>">
                            <?php echo ucfirst($employee['status']); ?>
                        </span>
                    </p>
                </div>
                
                <div>
                    <h4 style="color: #667eea; margin-bottom: 10px;">Employment Details</h4>
                    <p><strong>Original Appointment:</strong> <?php echo date('F d, Y', strtotime($employee['date_of_original_appointment'])); ?></p>
                    <p><strong>Years of Service:</strong> <?php echo $employee['years_of_service']; ?> years</p>
                    <p><strong>Last Promotion:</strong> 
                        <?php echo $employee['date_of_last_promotion'] ? date('F d, Y', strtotime($employee['date_of_last_promotion'])) . ' (' . htmlspecialchars($employee['promotion_position']) . ')' : 'N/A'; ?>
                    </p>
                </div>
                
                <div>
                    <h4 style="color: #667eea; margin-bottom: 10px;">Compensation</h4>
                    <p><strong>Salary Grade:</strong> <?php echo $employee['salary_grade'] ? 'SG-' . $employee['salary_grade'] : 'N/A'; ?></p>
                    <p><strong>Current Step:</strong> Step <?php echo $employee['current_step']; ?></p>
                    <p><strong>Annual Salary:</strong> 
                        <?php echo $employee['annual_salary'] ? '₱ ' . number_format($employee['annual_salary'], 2) : 'N/A'; ?>
                    </p>
                </div>
                
                <div>
                    <h4 style="color: #667eea; margin-bottom: 10px;">Other Information</h4>
                    <p><strong>Employee Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $employee['emp_type'])); ?></p>
                    <p><strong>Area:</strong> <?php echo htmlspecialchars($employee['area'] ?: 'N/A'); ?></p>
                    <p><strong>Employment Level:</strong> <?php echo htmlspecialchars($employee['emp_level'] ?: 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Tabs for Additional Information -->
        <div style="margin-bottom: 30px;">
            <div style="border-bottom: 2px solid #dee2e6; margin-bottom: 20px;">
                <button onclick="showTab('step-increments')" style="padding: 10px 20px; border: none; background: none; font-size: 16px; cursor: pointer; border-bottom: 2px solid #667eea; color: #667eea;">Step Increments</button>
                <button onclick="showTab('loyalty-awards')" style="padding: 10px 20px; border: none; background: none; font-size: 16px; cursor: pointer;">Loyalty Awards</button>
                <button onclick="showTab('retirement')" style="padding: 10px 20px; border: none; background: none; font-size: 16px; cursor: pointer;">Retirement</button>
            </div>
            
            <!-- Step Increments Tab -->
            <div id="step-increments-tab">
                <div class="table-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0;">Step Increment History</h3>
                        <a href="../step_increment/process_increment.php?employee_id=<?php echo $employee_id; ?>" class="btn btn-sm btn-success">Add New Increment</a>
                    </div>
                    
                    <?php if ($increments_result->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Increment Date</th>
                                    <th>From Step</th>
                                    <th>To Step</th>
                                    <th>Effective Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($increment = $increments_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($increment['increment_date'])); ?></td>
                                        <td>Step <?php echo $increment['from_step']; ?></td>
                                        <td>Step <?php echo $increment['to_step']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($increment['effective_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = '';
                                            switch($increment['status']) {
                                                case 'pending': $status_class = 'status-pending'; break;
                                                case 'approved': $status_class = 'status-active'; break;
                                                case 'processed': $status_class = 'status-active'; break;
                                                default: $status_class = 'status-retired';
                                            }
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($increment['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="../step_increment/process_increment.php?id=<?php echo $increment['id']; ?>&employee_id=<?php echo $employee_id; ?>" class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666; padding: 20px;">No step increment records found.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Loyalty Awards Tab -->
            <div id="loyalty-awards-tab" style="display: none;">
                <div class="table-container">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 style="margin: 0;">Loyalty Awards</h3>
                        <a href="../loyalty_awards/process_award.php?employee_id=<?php echo $employee_id; ?>" class="btn btn-sm btn-success">Process New Award</a>
                    </div>
                    
                    <?php if ($awards_result->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Award Year</th>
                                    <th>Award Type</th>
                                    <th>Amount</th>
                                    <th>Award Date</th>
                                    <th>Status</th>
                                    <th>Processed Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($award = $awards_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $award['award_year']; ?>th Year</td>
                                        <td><?php echo ucfirst($award['award_type']); ?> Year Award</td>
                                        <td>₱ <?php echo number_format($award['amount'], 2); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($award['award_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = $award['status'] == 'pending' ? 'status-pending' : ($award['status'] == 'paid' ? 'status-active' : 'status-retired');
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($award['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $award['processed_date'] ? date('M d, Y', strtotime($award['processed_date'])) : 'N/A'; ?></td>
                                        <td>
                                            <a href="../loyalty_awards/process_award.php?id=<?php echo $award['id']; ?>&employee_id=<?php echo $employee_id; ?>" class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666; padding: 20px;">No loyalty award records found.</p>
                    <?php endif; ?>
                    
                    <!-- Next Loyalty Awards -->
                    <h4 style="margin-top: 30px;">Upcoming Loyalty Awards</h4>
                    <?php
                    $next_award_years = [10, 15, 20, 25, 30, 35, 40];
                    echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 15px;">';
                    foreach ($next_award_years as $years) {
                        $award_date = date('Y-m-d', strtotime($employee['date_of_original_appointment'] . " + $years years"));
                        $has_award = false;
                        
                        // Check if award already exists
                        $check_stmt = $conn->prepare("SELECT id FROM loyalty_awards WHERE employee_id = ? AND award_type = ?");
                        $award_type = $years . 'th';
                        $check_stmt->bind_param("is", $employee_id, $award_type);
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();
                        $has_award = $check_result->num_rows > 0;
                        $check_stmt->close();
                        
                        $status_class = $has_award ? 'status-active' : ($years <= $employee['years_of_service'] ? 'status-pending' : '');
                        $status_text = $has_award ? 'Awarded' : ($years <= $employee['years_of_service'] ? 'Pending' : 'Future');
                        
                        echo '<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; text-align: center; border-left: 4px solid ' . ($has_award ? '#28a745' : ($years <= $employee['years_of_service'] ? '#ffc107' : '#6c757d')) . ';">';
                        echo '<strong>' . $years . 'th Year</strong><br>';
                        echo '<small>' . date('Y', strtotime($award_date)) . '</small><br>';
                        echo '<span class="status-badge ' . $status_class . '">' . $status_text . '</span>';
                        echo '</div>';
                    }
                    echo '</div>';
                    ?>
                </div>
            </div>
            
            <!-- Retirement Tab -->
            <div id="retirement-tab" style="display: none;">
                <div class="table-container">
                    <h3 style="margin-bottom: 20px;">Retirement Forecast</h3>
                    
                    <?php if ($retirement_result->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Retirement Type</th>
                                    <th>Projected Date</th>
                                    <th>Years Until</th>
                                    <th>Age at Retirement</th>
                                    <th>Service Years at Retirement</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($retirement = $retirement_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo ucfirst($retirement['retirement_type']); ?></td>
                                        <td><?php echo date('F d, Y', strtotime($retirement['projected_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $years_until = floor((strtotime($retirement['projected_date']) - time()) / (365 * 24 * 60 * 60));
                                            echo $years_until > 0 ? $years_until . ' years' : 'Past due';
                                            ?>
                                        </td>
                                        <td><?php echo $retirement['age_at_retirement'] ?: 'N/A'; ?></td>
                                        <td><?php echo $retirement['years_of_service_at_retirement'] ?: 'N/A'; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $retirement['status']; ?>">
                                                <?php echo ucfirst($retirement['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666; padding: 20px;">No retirement forecast found.</p>
                    <?php endif; ?>
                    
                    <!-- Retirement Information -->
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-top: 20px;">
                        <h4>Retirement Information</h4>
                        <?php
                        $retirement_age = get_config('retirement_age');
                        $optional_years = get_config('optional_retirement_years');
                        $optional_age = get_config('optional_retirement_age');
                        
                        echo "<p><strong>Compulsory Retirement Age:</strong> $retirement_age years</p>";
                        echo "<p><strong>Optional Retirement (Service):</strong> $optional_years years of service</p>";
                        echo "<p><strong>Optional Retirement (Age):</strong> $optional_age years old</p>";
                        
                        // Calculate next retirement
                        $next_retirement_query = "SELECT * FROM retirement_forecast WHERE employee_id = ? AND status = 'pending' ORDER BY projected_date LIMIT 1";
                        $next_retirement_stmt = $conn->prepare($next_retirement_query);
                        $next_retirement_stmt->bind_param("i", $employee_id);
                        $next_retirement_stmt->execute();
                        $next_retirement_result = $next_retirement_stmt->get_result();
                        
                        if ($next_retirement = $next_retirement_result->fetch_assoc()) {
                            $days_until = ceil((strtotime($next_retirement['projected_date']) - time()) / (60 * 60 * 24));
                            echo "<div style='background: " . ($days_until <= 365 ? '#fff3cd' : '#d4edda') . "; padding: 15px; border-radius: 5px; margin-top: 15px;'>";
                            echo "<strong>Next Retirement:</strong> " . ucfirst($next_retirement['retirement_type']) . " retirement on " . date('F d, Y', strtotime($next_retirement['projected_date']));
                            echo "<br><small>In approximately " . floor($days_until/30) . " months (" . $days_until . " days)</small>";
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all tabs
    document.getElementById('step-increments-tab').style.display = 'none';
    document.getElementById('loyalty-awards-tab').style.display = 'none';
    document.getElementById('retirement-tab').style.display = 'none';
    
    // Remove active class from all buttons
    const buttons = document.querySelectorAll('[onclick^="showTab"]');
    buttons.forEach(button => {
        button.style.borderBottom = 'none';
        button.style.color = '#495057';
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').style.display = 'block';
    
    // Add active class to clicked button
    event.currentTarget.style.borderBottom = '2px solid #667eea';
    event.currentTarget.style.color = '#667eea';
}

// Initialize with first tab active
document.addEventListener('DOMContentLoaded', function() {
    showTab('step-increments');
});
</script>

<?php require_once '../../includes/footer.php'; ?>
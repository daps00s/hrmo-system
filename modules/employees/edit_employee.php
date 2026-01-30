<?php
// File: modules/employees/edit_employee.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

$page_title = 'Edit Employee';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

// Check if employee ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: employee_directory.php?msg=' . urlencode('Invalid employee ID'));
    exit;
}

$employee_id = (int)$_GET['id'];

// Fetch employee data
$stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    header('Location: employee_directory.php?msg=' . urlencode('Employee not found'));
    exit;
}

$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Collect form data
    $item_number = trim($_POST['item_number']);
    $old_item_number = trim($_POST['old_item_number']);
    $position_title = trim($_POST['position_title']);
    $salary_grade = trim($_POST['salary_grade']);
    $annual_salary = trim($_POST['annual_salary']);
    $area = trim($_POST['area']);
    $step_level = trim($_POST['step_level']);
    $emp_type = trim($_POST['emp_type']);
    $emp_level = trim($_POST['emp_level']);
    
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    
    $birthdate = trim($_POST['birthdate']);
    $date_of_original_appointment = trim($_POST['date_of_original_appointment']);
    $date_of_last_promotion = trim($_POST['date_of_last_promotion']);
    $promotion_position = trim($_POST['promotion_position']);
    
    $current_step = trim($_POST['current_step']);
    $status = trim($_POST['status']);
    
    // Validate required fields
    if (empty($last_name) || empty($first_name) || empty($position_title) || empty($date_of_original_appointment)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Update employee record
        $stmt = $conn->prepare("
            UPDATE employees SET
                item_number = ?,
                old_item_number = ?,
                position_title = ?,
                salary_grade = ?,
                annual_salary = ?,
                area = ?,
                step_level = ?,
                emp_type = ?,
                emp_level = ?,
                last_name = ?,
                first_name = ?,
                middle_name = ?,
                birthdate = ?,
                date_of_original_appointment = ?,
                date_of_last_promotion = ?,
                promotion_position = ?,
                current_step = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->bind_param(
            "sssdssisssssssssisi",
            $item_number, $old_item_number, $position_title, $salary_grade, $annual_salary,
            $area, $step_level, $emp_type, $emp_level,
            $last_name, $first_name, $middle_name,
            $birthdate, $date_of_original_appointment,
            $date_of_last_promotion, $promotion_position,
            $current_step, $status,
            $employee_id
        );
        
        if ($stmt->execute()) {
            // Log activity
            log_activity('Update employee', 'employees', $employee_id, "Updated employee: $first_name $last_name");
            
            // Update retirement forecast if birthdate or appointment date changed
            if ($birthdate != $employee['birthdate'] || $date_of_original_appointment != $employee['date_of_original_appointment']) {
                // Delete old retirement forecasts
                $delete_stmt = $conn->prepare("DELETE FROM retirement_forecast WHERE employee_id = ? AND status = 'pending'");
                $delete_stmt->bind_param("i", $employee_id);
                $delete_stmt->execute();
                $delete_stmt->close();
                
                // Recalculate retirement forecast
                $retirement_age = (int)get_config('retirement_age');
                $optional_years = (int)get_config('optional_retirement_years');
                $optional_age = (int)get_config('optional_retirement_age');
                
                // Compulsory retirement
                $compulsory_date = date('Y-m-d', strtotime($birthdate . " + $retirement_age years"));
                $insert_stmt = $conn->prepare("INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, status) VALUES (?, 'compulsory', ?, 'pending')");
                $insert_stmt->bind_param("is", $employee_id, $compulsory_date);
                $insert_stmt->execute();
                $insert_stmt->close();
                
                // Optional retirement (based on service years)
                $optional_date_service = date('Y-m-d', strtotime($date_of_original_appointment . " + $optional_years years"));
                if ($optional_date_service < $compulsory_date) {
                    $insert_stmt = $conn->prepare("INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, status) VALUES (?, 'optional', ?, 'pending')");
                    $insert_stmt->bind_param("is", $employee_id, $optional_date_service);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                }
            }
            
            // Check loyalty award eligibility
            check_loyalty_award_eligibility($employee_id, $date_of_original_appointment);
            
            $success = 'Employee updated successfully!';
            header("Location: view_employee.php?id=$employee_id&msg=" . urlencode($success));
            exit;
        } else {
            $error = 'Error updating employee: ' . $stmt->error;
        }
        
        $stmt->close();
    }
    
    // Refresh employee data after update
    $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee = $result->fetch_assoc();
}

// Helper function to check loyalty award eligibility
function check_loyalty_award_eligibility($employee_id, $appointment_date) {
    global $conn;
    
    $years_of_service = floor((time() - strtotime($appointment_date)) / (365 * 24 * 60 * 60));
    
    $award_years = [10, 15, 20, 25, 30, 35, 40];
    
    foreach ($award_years as $years) {
        if ($years_of_service >= $years) {
            $award_type = $years . 'th';
            
            // Check if award already exists
            $check_stmt = $conn->prepare("SELECT id FROM loyalty_awards WHERE employee_id = ? AND award_type = ?");
            $check_stmt->bind_param("is", $employee_id, $award_type);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows == 0) {
                $award_amount = get_config("loyalty_award_{$years}th") ?: 0;
                $award_date = date('Y-m-d', strtotime($appointment_date . " + $years years"));
                
                $insert_stmt = $conn->prepare("
                    INSERT INTO loyalty_awards (employee_id, award_year, award_type, amount, award_date, status)
                    VALUES (?, ?, ?, ?, ?, 'pending')
                ");
                $insert_stmt->bind_param("iisds", $employee_id, $years, $award_type, $award_amount, $award_date);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            
            $check_stmt->close();
        }
    }
}
?>

<div class="main-content">
    <div class="top-nav">
        <h1>Edit Employee: <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h1>
        <div class="user-info">
            <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-sm">View</a>
            <a href="employee_directory.php" class="btn btn-sm">Back to Directory</a>
        </div>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="form-container">
        <form method="POST" action="">
            <h3 style="margin-bottom: 20px; color: #2c3e50;">Personal Information</h3>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="middle_name">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($employee['middle_name']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="birthdate">Birthdate *</label>
                        <input type="date" id="birthdate" name="birthdate" value="<?php echo htmlspecialchars($employee['birthdate']); ?>" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="date_of_original_appointment">Original Appointment Date *</label>
                        <input type="date" id="date_of_original_appointment" name="date_of_original_appointment" value="<?php echo htmlspecialchars($employee['date_of_original_appointment']); ?>" required>
                    </div>
                </div>
            </div>
            
            <h3 style="margin-top: 30px; margin-bottom: 20px; color: #2c3e50;">Employment Details</h3>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="item_number">Item Number</label>
                        <input type="text" id="item_number" name="item_number" value="<?php echo htmlspecialchars($employee['item_number']); ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="old_item_number">Old Item Number</label>
                        <input type="text" id="old_item_number" name="old_item_number" value="<?php echo htmlspecialchars($employee['old_item_number']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="position_title">Position Title *</label>
                        <input type="text" id="position_title" name="position_title" value="<?php echo htmlspecialchars($employee['position_title']); ?>" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="salary_grade">Salary Grade</label>
                        <input type="number" id="salary_grade" name="salary_grade" step="0.1" min="1" max="33" value="<?php echo htmlspecialchars($employee['salary_grade']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="annual_salary">Annual Salary</label>
                        <input type="number" id="annual_salary" name="annual_salary" step="0.01" value="<?php echo htmlspecialchars($employee['annual_salary']); ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="current_step">Current Step</label>
                        <select id="current_step" name="current_step">
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $employee['current_step'] == $i ? 'selected' : ''; ?>>
                                    Step <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="area">Area</label>
                        <input type="text" id="area" name="area" value="<?php echo htmlspecialchars($employee['area']); ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="step_level">Step Level</label>
                        <input type="text" id="step_level" name="step_level" value="<?php echo htmlspecialchars($employee['step_level']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="emp_type">Employment Type</label>
                        <select id="emp_type" name="emp_type">
                            <option value="permanent" <?php echo $employee['emp_type'] == 'permanent' ? 'selected' : ''; ?>>Permanent</option>
                            <option value="co_term" <?php echo $employee['emp_type'] == 'co_term' ? 'selected' : ''; ?>>Co-Term</option>
                            <option value="casual" <?php echo $employee['emp_type'] == 'casual' ? 'selected' : ''; ?>>Casual</option>
                            <option value="job_order" <?php echo $employee['emp_type'] == 'job_order' ? 'selected' : ''; ?>>Job Order</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="emp_level">Employment Level</label>
                        <input type="text" id="emp_level" name="emp_level" value="<?php echo htmlspecialchars($employee['emp_level']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="date_of_last_promotion">Date of Last Promotion</label>
                        <input type="date" id="date_of_last_promotion" name="date_of_last_promotion" value="<?php echo htmlspecialchars($employee['date_of_last_promotion']); ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="promotion_position">Promotion Position</label>
                        <input type="text" id="promotion_position" name="promotion_position" value="<?php echo htmlspecialchars($employee['promotion_position']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active" <?php echo $employee['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $employee['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="retired" <?php echo $employee['status'] == 'retired' ? 'selected' : ''; ?>>Retired</option>
                            <option value="resigned" <?php echo $employee['status'] == 'resigned' ? 'selected' : ''; ?>>Resigned</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-success">Update Employee</button>
                <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
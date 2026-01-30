<?php
// File: modules/employees/add_employee.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

$page_title = 'Add New Employee';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

$error = '';
$success = '';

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
        // Calculate year of original appointment
        $year_of_orig_appointment = date('Y', strtotime($date_of_original_appointment));
        
        // Prepare SQL statement
        $stmt = $conn->prepare("
            INSERT INTO employees (
                item_number, old_item_number, position_title, salary_grade, annual_salary,
                area, step_level, emp_type, emp_level,
                last_name, first_name, middle_name,
                birthdate, date_of_original_appointment, year_of_orig_appointment,
                date_of_last_promotion, promotion_position,
                current_step, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "sssddssisssssssssis",
            $item_number, $old_item_number, $position_title, $salary_grade, $annual_salary,
            $area, $step_level, $emp_type, $emp_level,
            $last_name, $first_name, $middle_name,
            $birthdate, $date_of_original_appointment, $year_of_orig_appointment,
            $date_of_last_promotion, $promotion_position,
            $current_step, $status
        );
        
        if ($stmt->execute()) {
            $employee_id = $stmt->insert_id;
            
            // Log activity
            log_activity('Add employee', 'employees', $employee_id, "Added new employee: $first_name $last_name");
            
            // Calculate and insert retirement forecast
            calculate_retirement_forecast($employee_id, $birthdate, $date_of_original_appointment);
            
            // Check for initial loyalty award eligibility
            check_loyalty_award_eligibility($employee_id, $date_of_original_appointment);
            
            $success = 'Employee added successfully!';
            
            // Redirect to view page
            header("Location: view_employee.php?id=$employee_id&msg=" . urlencode($success));
            exit;
        } else {
            $error = 'Error adding employee: ' . $stmt->error;
        }
        
        $stmt->close();
    }
}

// Helper function to calculate retirement forecast
function calculate_retirement_forecast($employee_id, $birthdate, $appointment_date) {
    global $conn;
    
    $retirement_age = (int)get_config('retirement_age');
    $optional_years = (int)get_config('optional_retirement_years');
    $optional_age = (int)get_config('optional_retirement_age');
    
    // Calculate compulsory retirement
    $compulsory_date = date('Y-m-d', strtotime($birthdate . " + $retirement_age years"));
    
    // Calculate optional retirement (based on years of service)
    $optional_date_service = date('Y-m-d', strtotime($appointment_date . " + $optional_years years"));
    
    // Calculate optional retirement (based on age)
    $optional_date_age = date('Y-m-d', strtotime($birthdate . " + $optional_age years"));
    
    // Use the earliest optional date
    $optional_date = $optional_date_service < $optional_date_age ? $optional_date_service : $optional_date_age;
    
    // Insert compulsory retirement forecast
    $stmt = $conn->prepare("
        INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, status)
        VALUES (?, 'compulsory', ?, 'pending')
    ");
    $stmt->bind_param("is", $employee_id, $compulsory_date);
    $stmt->execute();
    $stmt->close();
    
    // Insert optional retirement forecast if different from compulsory
    if ($optional_date < $compulsory_date) {
        $stmt = $conn->prepare("
            INSERT INTO retirement_forecast (employee_id, retirement_type, projected_date, status)
            VALUES (?, 'optional', ?, 'pending')
        ");
        $stmt->bind_param("is", $employee_id, $optional_date);
        $stmt->execute();
        $stmt->close();
    }
}

// Helper function to check loyalty award eligibility
function check_loyalty_award_eligibility($employee_id, $appointment_date) {
    global $conn;
    
    $years_of_service = floor((time() - strtotime($appointment_date)) / (365 * 24 * 60 * 60));
    
    // Check if employee is eligible for any loyalty award
    $award_years = [10, 15, 20, 25, 30, 35, 40];
    
    foreach ($award_years as $years) {
        if ($years_of_service >= $years) {
            // Check if award already exists
            $check_stmt = $conn->prepare("SELECT id FROM loyalty_awards WHERE employee_id = ? AND award_type = ?");
            $award_type = $years . 'th';
            $check_stmt->bind_param("is", $employee_id, $award_type);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows == 0) {
                // Insert pending award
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
        <h1>Add New Employee</h1>
        <div class="user-info">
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
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="middle_name">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="birthdate">Birthdate *</label>
                        <input type="date" id="birthdate" name="birthdate" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="date_of_original_appointment">Original Appointment Date *</label>
                        <input type="date" id="date_of_original_appointment" name="date_of_original_appointment" required>
                    </div>
                </div>
            </div>
            
            <h3 style="margin-top: 30px; margin-bottom: 20px; color: #2c3e50;">Employment Details</h3>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="item_number">Item Number</label>
                        <input type="text" id="item_number" name="item_number">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="old_item_number">Old Item Number</label>
                        <input type="text" id="old_item_number" name="old_item_number">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="position_title">Position Title *</label>
                        <input type="text" id="position_title" name="position_title" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="salary_grade">Salary Grade</label>
                        <input type="number" id="salary_grade" name="salary_grade" step="0.1" min="1" max="33">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="annual_salary">Annual Salary</label>
                        <input type="number" id="annual_salary" name="annual_salary" step="0.01">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="current_step">Current Step</label>
                        <input type="number" id="current_step" name="current_step" min="1" max="8" value="1">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="area">Area</label>
                        <input type="text" id="area" name="area">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="step_level">Step Level</label>
                        <input type="text" id="step_level" name="step_level">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="emp_type">Employment Type</label>
                        <select id="emp_type" name="emp_type">
                            <option value="permanent">Permanent</option>
                            <option value="co_term">Co-Term</option>
                            <option value="casual">Casual</option>
                            <option value="job_order">Job Order</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="emp_level">Employment Level</label>
                        <input type="text" id="emp_level" name="emp_level">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="date_of_last_promotion">Date of Last Promotion</label>
                        <input type="date" id="date_of_last_promotion" name="date_of_last_promotion">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="promotion_position">Promotion Position</label>
                        <input type="text" id="promotion_position" name="promotion_position">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-success">Save Employee</button>
                <a href="employee_directory.php" class="btn">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
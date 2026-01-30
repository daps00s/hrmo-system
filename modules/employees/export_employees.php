<?php
// File: modules/employees/export_employees.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Set headers for Excel file download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="employee_directory_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Fetch all active employees
$query = "
    SELECT 
        e.item_number,
        e.old_item_number,
        e.position_title,
        e.salary_grade,
        e.annual_salary,
        e.area,
        e.step_level,
        e.emp_type,
        e.emp_level,
        CONCAT(e.last_name, ', ', e.first_name, ' ', COALESCE(e.middle_name, '')) as full_name,
        e.birthdate,
        e.date_of_original_appointment,
        e.year_of_orig_appointment,
        e.date_of_last_promotion,
        e.promotion_position,
        e.current_step,
        TIMESTAMPDIFF(YEAR, e.date_of_original_appointment, CURDATE()) as years_of_service,
        e.status,
        e.created_at
    FROM employees e
    ORDER BY e.last_name, e.first_name
";

$result = $conn->query($query);

// Start output
echo '<table border="1">';
echo '<tr>';
echo '<th colspan="20" style="background-color: #2c3e50; color: white; font-size: 16px; padding: 10px;">';
echo 'Republic of the Philippines<br>';
echo 'Province of Tarlac<br>';
echo 'LOCAL GOVERNMENT UNIT OF CAMILING, TARLAC<br>';
echo 'EMPLOYEE DIRECTORY<br>';
echo 'As of ' . date('F d, Y');
echo '</th>';
echo '</tr>';

// Headers
echo '<tr style="background-color: #667eea; color: white; font-weight: bold;">';
echo '<th>Item No.</th>';
echo '<th>Old Item No.</th>';
echo '<th>Position Title</th>';
echo '<th>Salary Grade</th>';
echo '<th>Annual Salary</th>';
echo '<th>Area</th>';
echo '<th>Step Level</th>';
echo '<th>Emp Type</th>';
echo '<th>Emp Level</th>';
echo '<th>Full Name</th>';
echo '<th>Birthdate</th>';
echo '<th>Date of Original Appointment</th>';
echo '<th>Year of Orig. Appointment</th>';
echo '<th>Date of Last Promotion</th>';
echo '<th>Promotion Position</th>';
echo '<th>Current Step</th>';
echo '<th>Years of Service</th>';
echo '<th>Status</th>';
echo '<th>Created At</th>';
echo '</tr>';

// Data rows
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['item_number'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($row['old_item_number'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($row['position_title']) . '</td>';
        echo '<td>' . ($row['salary_grade'] ? 'SG-' . $row['salary_grade'] : '') . '</td>';
        echo '<td>' . ($row['annual_salary'] ? '₱ ' . number_format($row['annual_salary'], 2) : '') . '</td>';
        echo '<td>' . htmlspecialchars($row['area'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($row['step_level']) . '</td>';
        echo '<td>' . ucfirst(str_replace('_', ' ', $row['emp_type'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['emp_level'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($row['full_name']) . '</td>';
        echo '<td>' . date('m/d/Y', strtotime($row['birthdate'])) . '</td>';
        echo '<td>' . date('m/d/Y', strtotime($row['date_of_original_appointment'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['year_of_orig_appointment']) . '</td>';
        echo '<td>' . ($row['date_of_last_promotion'] ? date('m/d/Y', strtotime($row['date_of_last_promotion'])) : '') . '</td>';
        echo '<td>' . htmlspecialchars($row['promotion_position'] ?: '') . '</td>';
        echo '<td>Step ' . $row['current_step'] . '</td>';
        echo '<td>' . $row['years_of_service'] . ' years</td>';
        echo '<td>' . ucfirst($row['status']) . '</td>';
        echo '<td>' . date('m/d/Y', strtotime($row['created_at'])) . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="20" style="text-align: center;">No employees found</td></tr>';
}

echo '</table>';

// Log activity
log_activity('Export employees', 'employees', null, 'Exported employee directory to Excel');

exit;
?>
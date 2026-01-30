<?php
// File: modules/employees/delete_employee.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user has permission
if ($_SESSION['user_role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['id']) || !is_numeric($input['id'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'Invalid employee ID']);
    exit;
}

$employee_id = (int)$input['id'];

// Check if employee exists
$check_stmt = $conn->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
$check_stmt->bind_param("i", $employee_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    echo json_encode(['success' => false, 'message' => 'Employee not found']);
    exit;
}

$employee = $check_result->fetch_assoc();
$employee_name = $employee['first_name'] . ' ' . $employee['last_name'];

// Soft delete: update status to inactive instead of actually deleting
$delete_stmt = $conn->prepare("UPDATE employees SET status = 'inactive', updated_at = NOW() WHERE id = ?");
$delete_stmt->bind_param("i", $employee_id);

if ($delete_stmt->execute()) {
    // Log activity
    log_activity('Delete employee', 'employees', $employee_id, "Set employee as inactive: $employee_name");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Employee marked as inactive successfully'
    ]);
} else {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'success' => false, 
        'message' => 'Error deleting employee: ' . $conn->error
    ]);
}

$delete_stmt->close();
$check_stmt->close();
?>
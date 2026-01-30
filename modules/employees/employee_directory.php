<?php
// File: modules/employees/employee_directory.php

require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

$page_title = 'Employee Directory';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

// Handle search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'active';
$emp_type = isset($_GET['emp_type']) ? $_GET['emp_type'] : '';
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'last_name';
$sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'ASC';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Validate sort parameters
$allowed_sorts = ['last_name', 'first_name', 'position_title', 'salary_grade', 'date_of_original_appointment', 'status'];
$sort_by = in_array($sort_by, $allowed_sorts) ? $sort_by : 'last_name';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

// Build query
$query = "SELECT *, 
          TIMESTAMPDIFF(YEAR, date_of_original_appointment, CURDATE()) as years_of_service,
          TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) as current_age
          FROM employees WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (first_name LIKE ? OR last_name LIKE ? OR position_title LIKE ? OR item_number LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 5, $search_term);
    $types = "sssss";
}

if (!empty($status) && $status != 'all') {
    $query .= " AND status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($emp_type) && $emp_type != 'all') {
    $query .= " AND emp_type = ?";
    $params[] = $emp_type;
    $types .= "s";
}

// Add sorting
$query .= " ORDER BY $sort_by $sort_order, last_name, first_name LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

// Prepare and execute
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM employees WHERE 1=1";
$count_params = [];
$count_types = "";

if (!empty($search)) {
    $count_query .= " AND (first_name LIKE ? OR last_name LIKE ? OR position_title LIKE ? OR item_number LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ?)";
    $search_term = "%$search%";
    $count_params = array_fill(0, 5, $search_term);
    $count_types = "sssss";
}

if (!empty($status) && $status != 'all') {
    $count_query .= " AND status = ?";
    $count_params[] = $status;
    $count_types .= "s";
}

if (!empty($emp_type) && $emp_type != 'all') {
    $count_query .= " AND emp_type = ?";
    $count_params[] = $emp_type;
    $count_types .= "s";
}

if (!empty($count_params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($count_types, ...$count_params);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_records = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_records = $count_result->fetch_assoc()['total'];
}

$total_pages = ceil($total_records / $limit);

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
        SUM(CASE WHEN status = 'retired' THEN 1 ELSE 0 END) as retired,
        SUM(CASE WHEN status = 'resigned' THEN 1 ELSE 0 END) as resigned,
        AVG(TIMESTAMPDIFF(YEAR, date_of_original_appointment, CURDATE())) as avg_years_service
    FROM employees
";

if (!empty($search) || !empty($status) || !empty($emp_type)) {
    $stats_query = substr($query, 0, strpos($query, 'ORDER BY'));
    $stats_query = str_replace("SELECT *, TIMESTAMPDIFF(YEAR, date_of_original_appointment, CURDATE()) as years_of_service, TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) as current_age", "SELECT COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive, SUM(CASE WHEN status = 'retired' THEN 1 ELSE 0 END) as retired, SUM(CASE WHEN status = 'resigned' THEN 1 ELSE 0 END) as resigned, AVG(TIMESTAMPDIFF(YEAR, date_of_original_appointment, CURDATE())) as avg_years_service", $stats_query);
    $stats_stmt = $conn->prepare($stats_query);
    
    if (!empty($params)) {
        $stats_params = array_slice($params, 0, -2); // Remove LIMIT and OFFSET parameters
        $stats_types = substr($types, 0, -2);
        $stats_stmt->bind_param($stats_types, ...$stats_params);
    }
    
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
} else {
    $stats_result = $conn->query($stats_query);
}

$stats = $stats_result->fetch_assoc();
?>

<div class="main-content">
    <div class="top-nav">
        <h1>Employee Directory</h1>
        <div class="user-info">
            Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </div>
    </div>
    
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars(urldecode($_GET['msg'])); ?>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="widgets-container" style="margin-bottom: 20px;">
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Total Employees</div>
                <div class="widget-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($stats['total']); ?></div>
            <div class="widget-footer">Showing: <?php echo $total_records; ?> records</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Active Employees</div>
                <div class="widget-icon"><i class="fas fa-user-check"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($stats['active']); ?></div>
            <div class="widget-footer"><?php echo $stats['total'] > 0 ? round(($stats['active'] / $stats['total']) * 100, 1) : 0; ?>% of total</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Avg. Years of Service</div>
                <div class="widget-icon"><i class="fas fa-calendar-alt"></i></div>
            </div>
            <div class="widget-content"><?php echo number_format($stats['avg_years_service'], 1); ?></div>
            <div class="widget-footer">Average tenure</div>
        </div>
        
        <div class="widget">
            <div class="widget-header">
                <div class="widget-title">Quick Actions</div>
                <div class="widget-icon"><i class="fas fa-bolt"></i></div>
            </div>
            <div class="widget-content" style="font-size: 1rem; display: flex; flex-direction: column; gap: 5px;">
                <a href="add_employee.php" class="btn btn-sm btn-success" style="padding: 8px;">Add Employee</a>
                <a href="export_employees.php" class="btn btn-sm btn-primary" style="padding: 8px;">Export to Excel</a>
                <button onclick="printEmployeeDirectory()" class="btn btn-sm btn-warning" style="padding: 8px;">Print</button>
            </div>
        </div>
    </div>
    
    <!-- Search and Filter -->
    <div class="table-container" style="margin-bottom: 20px;">
        <form method="GET" action="" id="searchForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 10px;">
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Search</label>
                    <input type="text" name="search" placeholder="Search by name, position, or item no..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           style="width: 100%; padding: 10px;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Status</label>
                    <select name="status" style="width: 100%; padding: 10px;">
                        <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="retired" <?php echo $status == 'retired' ? 'selected' : ''; ?>>Retired</option>
                        <option value="resigned" <?php echo $status == 'resigned' ? 'selected' : ''; ?>>Resigned</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Employee Type</label>
                    <select name="emp_type" style="width: 100%; padding: 10px;">
                        <option value="all" <?php echo $emp_type == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="permanent" <?php echo $emp_type == 'permanent' ? 'selected' : ''; ?>>Permanent</option>
                        <option value="co_term" <?php echo $emp_type == 'co_term' ? 'selected' : ''; ?>>Co-Term</option>
                        <option value="casual" <?php echo $emp_type == 'casual' ? 'selected' : ''; ?>>Casual</option>
                        <option value="job_order" <?php echo $emp_type == 'job_order' ? 'selected' : ''; ?>>Job Order</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Sort By</label>
                    <select name="sort_by" style="width: 100%; padding: 10px;">
                        <option value="last_name" <?php echo $sort_by == 'last_name' ? 'selected' : ''; ?>>Last Name</option>
                        <option value="first_name" <?php echo $sort_by == 'first_name' ? 'selected' : ''; ?>>First Name</option>
                        <option value="position_title" <?php echo $sort_by == 'position_title' ? 'selected' : ''; ?>>Position</option>
                        <option value="salary_grade" <?php echo $sort_by == 'salary_grade' ? 'selected' : ''; ?>>Salary Grade</option>
                        <option value="date_of_original_appointment" <?php echo $sort_by == 'date_of_original_appointment' ? 'selected' : ''; ?>>Appointment Date</option>
                        <option value="status" <?php echo $sort_by == 'status' ? 'selected' : ''; ?>>Status</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Sort Order</label>
                    <select name="sort_order" style="width: 100%; padding: 10px;">
                        <option value="ASC" <?php echo $sort_order == 'ASC' ? 'selected' : ''; ?>>Ascending (A-Z)</option>
                        <option value="DESC" <?php echo $sort_order == 'DESC' ? 'selected' : ''; ?>>Descending (Z-A)</option>
                    </select>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; align-items: center; margin-top: 15px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="employee_directory.php" class="btn">
                    <i class="fas fa-redo"></i> Reset
                </a>
                <a href="add_employee.php" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> Add New Employee
                </a>
                <a href="export_employees.php" class="btn btn-warning">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </a>
                <button type="button" onclick="printEmployeeDirectory()" class="btn btn-info">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </form>
    </div>
    
    <!-- Employee Table -->
    <div class="table-container">
        <?php if ($result->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="table" id="employeeTable">
                    <thead>
                        <tr>
                            <th style="width: 80px;">
                                <a href="?<?php echo buildQueryString(['sort_by' => 'item_number', 'sort_order' => toggleSortOrder('item_number')]); ?>">
                                    Item No.
                                    <?php if ($sort_by == 'item_number'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?php echo buildQueryString(['sort_by' => 'last_name', 'sort_order' => toggleSortOrder('last_name')]); ?>">
                                    Name
                                    <?php if ($sort_by == 'last_name'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?php echo buildQueryString(['sort_by' => 'position_title', 'sort_order' => toggleSortOrder('position_title')]); ?>">
                                    Position
                                    <?php if ($sort_by == 'position_title'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th style="width: 100px;">
                                <a href="?<?php echo buildQueryString(['sort_by' => 'salary_grade', 'sort_order' => toggleSortOrder('salary_grade')]); ?>">
                                    Salary Grade
                                    <?php if ($sort_by == 'salary_grade'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th style="width: 80px;">Step</th>
                            <th style="width: 120px;">
                                <a href="?<?php echo buildQueryString(['sort_by' => 'date_of_original_appointment', 'sort_order' => toggleSortOrder('date_of_original_appointment')]); ?>">
                                    Appointment Date
                                    <?php if ($sort_by == 'date_of_original_appointment'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th style="width: 120px;">Years of Service</th>
                            <th style="width: 100px;">
                                <a href="?<?php echo buildQueryString(['sort_by' => 'status', 'sort_order' => toggleSortOrder('status')]); ?>">
                                    Status
                                    <?php if ($sort_by == 'status'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th style="width: 180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($employee = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($employee['item_number'] ?: '-'); ?></td>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <div style="width: 40px; height: 40px; background: #667eea; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 10px; flex-shrink: 0;">
                                            <?php echo strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($employee['last_name'] . ', ' . $employee['first_name']); ?></strong>
                                            <?php if ($employee['middle_name']): ?>
                                                <br><small><?php echo htmlspecialchars($employee['middle_name']); ?></small>
                                            <?php endif; ?>
                                            <br><small style="color: #666; font-size: 0.9rem;">Age: <?php echo $employee['current_age']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($employee['position_title']); ?></td>
                                <td>
                                    <?php if ($employee['salary_grade']): ?>
                                        <span style="background: #e3f2fd; color: #1976d2; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                                            SG-<?php echo $employee['salary_grade']; ?>
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="background: #f3e5f5; color: #7b1fa2; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                                        Step <?php echo $employee['current_step'] ?: '1'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($employee['date_of_original_appointment'])); ?>
                                    <br><small style="color: #666;"><?php echo $employee['year_of_orig_appointment']; ?></small>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <div style="width: 60px; height: 4px; background: #e0e0e0; border-radius: 2px; margin-right: 10px; overflow: hidden;">
                                            <?php 
                                            $years_progress = min($employee['years_of_service'], 40); // Cap at 40 years
                                            $progress_width = ($years_progress / 40) * 60;
                                            ?>
                                            <div style="width: <?php echo $progress_width; ?>px; height: 100%; background: #4caf50;"></div>
                                        </div>
                                        <span style="font-weight: bold; color: #2e7d32;">
                                            <?php echo $employee['years_of_service']; ?> yrs
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $status_class = '';
                                    $status_icon = '';
                                    switch($employee['status']) {
                                        case 'active':
                                            $status_class = 'status-active';
                                            $status_icon = 'fa-check-circle';
                                            break;
                                        case 'inactive':
                                            $status_class = 'status-inactive';
                                            $status_icon = 'fa-times-circle';
                                            break;
                                        case 'retired':
                                            $status_class = 'status-retired';
                                            $status_icon = 'fa-user-clock';
                                            break;
                                        case 'resigned':
                                            $status_class = 'status-retired';
                                            $status_icon = 'fa-sign-out-alt';
                                            break;
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <i class="fas <?php echo $status_icon; ?>" style="margin-right: 5px;"></i>
                                        <?php echo ucfirst($employee['status']); ?>
                                    </span>
                                    <br>
                                    <small style="color: #666; font-size: 0.8rem;">
                                        <?php echo ucfirst(str_replace('_', ' ', $employee['emp_type'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="view_employee.php?id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm btn-primary" 
                                           title="View Details"
                                           style="padding: 5px 8px;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_employee.php?id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm btn-warning" 
                                           title="Edit"
                                           style="padding: 5px 8px;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../step_increment/process_increment.php?employee_id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm btn-info" 
                                           title="Step Increment"
                                           style="padding: 5px 8px;">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                        <a href="../loyalty_awards/process_award.php?employee_id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm btn-success" 
                                           title="Loyalty Award"
                                           style="padding: 5px 8px;">
                                            <i class="fas fa-award"></i>
                                        </a>
                                        <?php if ($_SESSION['user_role'] == 'admin' && $employee['status'] == 'active'): ?>
                                            <button onclick="deleteEmployee(<?php echo $employee['id']; ?>, '<?php echo addslashes($employee['first_name'] . ' ' . $employee['last_name']); ?>')" 
                                                    class="btn btn-sm btn-danger" 
                                                    title="Delete"
                                                    style="padding: 5px 8px;">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div style="margin-top: 5px; display: flex; gap: 5px; flex-wrap: wrap;">
                                        <a href="../retirement/forecast.php?employee_id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm" 
                                           style="padding: 3px 6px; font-size: 0.8rem; background: #6c757d; color: white;">
                                            <i class="fas fa-user-clock"></i> Retirement
                                        </a>
                                        <a href="../reports/employee_report.php?employee_id=<?php echo $employee['id']; ?>" 
                                           class="btn btn-sm" 
                                           style="padding: 3px 6px; font-size: 0.8rem; background: #17a2b8; color: white;">
                                            <i class="fas fa-file-alt"></i> Report
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #dee2e6;">
                    <div style="color: #666;">
                        Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $limit, $total_records); ?> of <?php echo number_format($total_records); ?> entries
                    </div>
                    
                    <div style="display: flex; gap: 5px;">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo buildQueryString(['page' => 1]); ?>" class="btn btn-sm">
                                <i class="fas fa-angle-double-left"></i> First
                            </a>
                            <a href="?<?php echo buildQueryString(['page' => $page - 1]); ?>" class="btn btn-sm">
                                <i class="fas fa-angle-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        if ($start > 1): ?>
                            <span style="padding: 8px 12px;">...</span>
                        <?php endif;
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?<?php echo buildQueryString(['page' => $i]); ?>" 
                               class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor;
                        
                        if ($end < $total_pages): ?>
                            <span style="padding: 8px 12px;">...</span>
                        <?php endif; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo buildQueryString(['page' => $page + 1]); ?>" class="btn btn-sm">
                                Next <i class="fas fa-angle-right"></i>
                            </a>
                            <a href="?<?php echo buildQueryString(['page' => $total_pages]); ?>" class="btn btn-sm">
                                Last <i class="fas fa-angle-double-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div style="color: #666;">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div style="text-align: center; padding: 50px 20px; background: #f8f9fa; border-radius: 8px;">
                <i class="fas fa-users" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                <h3 style="color: #495057; margin-bottom: 10px;">No Employees Found</h3>
                <p style="color: #6c757d; margin-bottom: 20px;">
                    <?php if (!empty($search) || !empty($status) || !empty($emp_type)): ?>
                        No employees match your search criteria. Try adjusting your filters.
                    <?php else: ?>
                        No employees have been added yet. Add your first employee to get started.
                    <?php endif; ?>
                </p>
                <a href="add_employee.php" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> Add First Employee
                </a>
                <?php if (!empty($search) || !empty($status) || !empty($emp_type)): ?>
                    <a href="employee_directory.php" class="btn">
                        <i class="fas fa-redo"></i> Clear Filters
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function deleteEmployee(employeeId, employeeName) {
    if (confirm(`Are you sure you want to mark "${employeeName}" as inactive?\n\nThis will change their status to "inactive" but preserve their records.`)) {
        // Show loading
        const btn = event.target;
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        btn.disabled = true;
        
        // Send AJAX request
        fetch('delete_employee.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: employeeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message and reload
                alert(data.message);
                window.location.reload();
            } else {
                alert('Error: ' + data.message);
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Network error: ' + error);
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        });
    }
}

function printEmployeeDirectory() {
    // Create a print-friendly version
    const printWindow = window.open('', '_blank');
    const table = document.getElementById('employeeTable');
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Employee Directory - LGU Camiling</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h1 { color: #2c3e50; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th { background-color: #f8f9fa; text-align: left; padding: 10px; border: 1px solid #dee2e6; }
                td { padding: 8px; border: 1px solid #dee2e6; }
                .print-header { text-align: center; margin-bottom: 30px; }
                .print-footer { margin-top: 30px; text-align: center; font-size: 0.9em; color: #666; }
                @media print {
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h2>Republic of the Philippines</h2>
                <h3>Province of Tarlac</h3>
                <h3>LOCAL GOVERNMENT UNIT OF CAMILING, TARLAC</h3>
                <h2>EMPLOYEE DIRECTORY</h2>
                <p>As of ${new Date().toLocaleDateString()}</p>
                ${<?php echo !empty($search) || !empty($status) || !empty($emp_type) ? "`<p><strong>Filtered Results:</strong> Search: '${search}', Status: ${status}, Type: ${emp_type}</p>`" : "''"; ?>}
            </div>
            ${table.outerHTML}
            <div class="print-footer">
                <p>Generated on: ${new Date().toLocaleString()}</p>
                <p>Generated by: HRMO System</p>
            </div>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

// Quick search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="search"]');
    const searchForm = document.getElementById('searchForm');
    
    // Auto-submit on Enter key in search input
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchForm.submit();
        }
    });
    
    // Show/Hide filters on mobile
    const toggleFiltersBtn = document.createElement('button');
    toggleFiltersBtn.innerHTML = '<i class="fas fa-filter"></i> Filters';
    toggleFiltersBtn.className = 'btn btn-sm btn-secondary';
    toggleFiltersBtn.style.marginLeft = '10px';
    toggleFiltersBtn.addEventListener('click', function() {
        const filters = document.querySelector('.form-container');
        filters.style.display = filters.style.display === 'none' ? 'block' : 'none';
    });
    
    // Add toggle button for mobile
    if (window.innerWidth < 768) {
        const formActions = document.querySelector('.form-actions');
        if (formActions) {
            formActions.appendChild(toggleFiltersBtn);
        }
    }
});
</script>

<?php 
// Helper function to build query string
function buildQueryString($updates = []) {
    $params = $_GET;
    foreach ($updates as $key => $value) {
        $params[$key] = $value;
    }
    return http_build_query($params);
}

// Helper function to toggle sort order
function toggleSortOrder($column) {
    $current_sort_by = $_GET['sort_by'] ?? 'last_name';
    $current_sort_order = $_GET['sort_order'] ?? 'ASC';
    
    if ($current_sort_by === $column) {
        return $current_sort_order === 'ASC' ? 'DESC' : 'ASC';
    }
    return 'ASC';
}
?>

<?php require_once '../../includes/footer.php'; ?>
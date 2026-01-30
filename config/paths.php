<?php
// File: config/paths.php

// Get the document root and project folder
$document_root = $_SERVER['DOCUMENT_ROOT'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Calculate the project folder name from the script path
$project_folder = '';
if (strpos($script_name, '/GitHub/hrmo-system/') !== false) {
    $project_folder = '/GitHub/hrmo-system/';
} elseif (strpos($script_name, '/hrmo-system/') !== false) {
    $project_folder = '/hrmo-system/';
}

// Define base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
define('BASE_URL', $protocol . $host . $project_folder);

// Function to get relative path based on current file location
function getRelativePath($to = '') {
    $current_dir = dirname($_SERVER['SCRIPT_NAME']);
    $project_root = dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/';
    
    // Remove project folder from current directory if present
    $current_dir = str_replace('/GitHub/hrmo-system', '', $current_dir);
    $current_dir = str_replace('/hrmo-system', '', $current_dir);
    
    // Calculate depth
    $depth = substr_count($current_dir, '/');
    
    if ($depth <= 1) {
        return './' . $to;
    } else {
        return str_repeat('../', $depth - 1) . $to;
    }
}

// Get base path for current file
$GLOBALS['base_path'] = getRelativePath();
?>
<?php
// ============================================
// DriveEase Configuration
// CHANGE THESE SETTINGS BEFORE RUNNING
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '1234');            // Your MySQL password (blank for XAMPP default)
define('DB_NAME', 'car_rental');

define('SITE_URL', 'http://localhost/car-rental');  // No trailing slash
define('SITE_NAME', 'DriveEase');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', SITE_URL . '/assets/uploads/');

// Session
session_start();

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

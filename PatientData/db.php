<?php
// Database connection using mysqli with error handling
// Update credentials as needed for your local XAMPP MySQL

$DB_HOST = '127.0.0.1'; 
$DB_USER = 'root';// Default XAMPP MySQL user
$DB_PASS = ''; // Default XAMPP MySQL password is empty
$DB_NAME = 'patient_records';// Database name
$DB_PORT = 3306; // Default MySQL port

$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);// Suppress error output for security

if ($mysqli->connect_errno) {
	http_response_code(500);// Internal Server Error
	echo "Database connection failed: " . htmlspecialchars($mysqli->connect_error);// Display a sanitized error message
	exit; // Exit if connection fails
}

// Set charset
if (!$mysqli->set_charset('utf8mb4')) {
	http_response_code(500);// Internal Server Error
	echo "Error setting charset: " . htmlspecialchars($mysqli->error);// Display a sanitized error message
	exit; // Exit if setting charset fails
}

// Simple helper for CSRF token
if (session_status() === PHP_SESSION_NONE) {
	session_start();// Start session if not already started
}

function getCsrfToken() {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));// Generate a new CSRF token if not already set
	}
	return $_SESSION['csrf_token'];// Return the CSRF token from the session
}

function verifyCsrfToken($token) {
	return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? ''); //
}
?> 



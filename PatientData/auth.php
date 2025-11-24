<?php //open php scripting tag
require_once __DIR__ . '/db.php'; //this loads the database connection file so this script can talk to the  database

const REMEMBER_COOKIE_NAME = 'pd_remember'; // const is variable that cannot be changed. this says call the remember me cookie pd_remember.  
const REMEMBER_COOKIE_LIFETIME_DAYS = 30;
/**
 * keep users logged in for 30 days if they check the 'Remember Me' box".
 */

/**
 * Attempt auto-login from remember-me cookie if a user session is not yet active.
 */
function bootstrapAuth(): void //Automatically log users in if they have a valid "Remember Me" cookie.
{
	if (!empty($_SESSION['user_id'])) {
		return; //If the user is already logged in (we have their ID stored), skip everything and exit.


	}

	if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
		return; //If there's no "Remember Me" cookie, we can't auto-login, so exit.
	}

	$parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
	if (count($parts) !== 2) {
		clearRememberCookie();
		return; //The cookie contains two pieces separated by a colon (like 123:abc456). Split it into parts. If it doesn't have exactly 2 parts, the cookie is corrupted—delete it and exit
	}

	[$userIdPart, $token] = $parts;
	if ($token === '' || !ctype_digit($userIdPart)) {
		clearRememberCookie();
		return; //If the user ID part isn't all digits or the token is empty, the cookie is invalid—delete it and exit.
	}

	$userId = (int)$userIdPart;
	global $mysqli;
	$stmt = $mysqli->prepare("SELECT id, remember_token_hash, remember_token_expires FROM users WHERE id = ?");
	$stmt->bind_param('i', $userId);
	$stmt->execute();
	$user = $stmt->get_result()->fetch_assoc();
	$stmt->close(); //Look up the user in the database by ID. Fetch their stored token and expiration date.

	if (!$user) {
		clearRememberCookie();
		return; //If the user doesn't exist in the database, delete the cookie and exit.
	}

	if (empty($user['remember_token_hash']) || empty($user['remember_token_expires'])) {
		clearRememberCookie();
		return; //If the database doesn't have a stored token or expiration date, the remember-me is incomplete—delete the cookie and exit.
	}

	$expectedHash = $user['remember_token_hash'];
	$expiresAt = strtotime($user['remember_token_expires']);
	if ($expiresAt === false || $expiresAt < time()) {
		clearRememberCookie();
		return;// If the token has expired, delete the cookie and exit.
	}

	$tokenHash = hash('sha256', $token);
	if (!hash_equals($expectedHash, $tokenHash)) {
		clearRememberCookie();
		return; // If they don't match, someone tampered with it — delete the cookie and exit.
	}

	$_SESSION['user_id'] = $user['id']; //Everything checks out—log the user in by storing their ID in the session.
}

/**
 * Returns the currently authenticated user or null.
 */
function currentUser(): ?array
{
	static $cache = null;
	if ($cache !== null) {
		return $cache; // Return cached user if already fetched
	}

	if (empty($_SESSION['user_id'])) {
		return null; // No user is logged in
	}

	$userId = (int)$_SESSION['user_id'];
	global $mysqli;
	$stmt = $mysqli->prepare("SELECT id, name, email FROM users WHERE id = ?");
	$stmt->bind_param('i', $userId);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result->fetch_assoc() ?: null;
	$stmt->close(); // Fetch the user record from the database using the ID stored in the session.

	if (!$user) {
		logoutUser();
		return null; // If the user no longer exists, log them out and return null
	}

	$cache = $user;
	return $cache; // Cache and return the user record
}

/**
 * Require user authentication for the current page.
 */
function requireLogin(): void 
{
	if (currentUser()) {
		return; // If a user is logged in, simply return and allow access.
	}

	$redirectTo = $_SERVER['REQUEST_URI'] ?? '/';
	$_SESSION['flash_error'] = 'Please sign in to continue.';
	header('Location: login.php?redirect=' . urlencode($redirectTo));
	exit;
}

/**
 * Handles the result of a successful login, optionally persisting a remember-me cookie.
 */
function finishLogin(int $userId, bool $remember = false): void //this function finalizes the login process by storing the user ID in the session and setting a remember-me cookie if requested.
{
	$_SESSION['user_id'] = $userId; //store the user ID in the session to mark them as logged in.

	if ($remember) {
		$token = bin2hex(random_bytes(32));
		$tokenHash = hash('sha256', $token);
		$expiresAt = (new DateTimeImmutable('+' . REMEMBER_COOKIE_LIFETIME_DAYS . ' days'))->format('Y-m-d H:i:s'); // Store the hashed token and expiration in the database

		global $mysqli;
		$stmt = $mysqli->prepare("UPDATE users SET remember_token_hash = ?, remember_token_expires = ? WHERE id = ?");
		$stmt->bind_param('ssi', $tokenHash, $expiresAt, $userId);
		$stmt->execute();
		$stmt->close(); // Save the hashed token and its expiration date in the database for this user.

		setcookie(
			REMEMBER_COOKIE_NAME,
			$userId . ':' . $token,
			[
				'expires' => time() + (REMEMBER_COOKIE_LIFETIME_DAYS * 86400),
				'path' => '/',
				'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
				'httponly' => true,
				'samesite' => 'Lax',
			]
		); // Set the remember-me cookie in the user's browser with the user ID and token.
	} else {
		clearRememberCookie();
		clearRememberToken($userId);
	}
}

/**
 * Log the current user out and clear all auth state.
 */
function logoutUser(): void
{
	if (!empty($_SESSION['user_id'])) {
		clearRememberToken((int)$_SESSION['user_id']); // Remove the remember-me token from the database
	}
	clearRememberCookie(); // Clear the remember-me cookie from the browser
	$_SESSION = []; // Clear all session data
	if (ini_get("session.use_cookies")) {
		$params = session_get_cookie_params(); // Get current session cookie parameters
		setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]); // Delete the session cookie
	}
	session_destroy(); // Finally, destroy the session
	session_start(); // Start a new session	
}

/**
 * Remove the remember-me token stored in the database.
 */
function clearRememberToken(int $userId): void //This function removes the remember-me token from the database for a given user ID.
{
	global $mysqli; // Access the global database connection
	$stmt = $mysqli->prepare("UPDATE users SET remember_token_hash = NULL, remember_token_expires = NULL WHERE id = ?");
	$stmt->bind_param('i', $userId); // Bind the user ID to the query
	$stmt->execute();// Execute the query to clear the token and expiration
	$stmt->close();// Close the statement
}

/**
 * Clear the remember-me cookie from the browser.
 */
function clearRememberCookie(): void // This function clears the remember-me cookie from the user's browser.
{
	if (!isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
		return;// If the cookie isn't set, there's nothing to do.
	}
	setcookie( 
		REMEMBER_COOKIE_NAME,
		'',
		[
			'expires' => time() - 3600,
			'path' => '/',
			'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
			'httponly' => true,
			'samesite' => 'Lax',
		]
	); // Set the cookie with a past expiration date to delete it.
	unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

/**
 * Attempt automatic authentication as soon as this file loads.
 */
bootstrapAuth(); // Call the bootstrapAuth function to attempt auto-login from the remember-me cookie when this file is included.

?>



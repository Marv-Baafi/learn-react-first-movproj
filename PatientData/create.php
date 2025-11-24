<?php
require_once __DIR__ . '/auth.php'; //Load the authentication file (login system)
requireLogin();// Ensure user is logged in
$user = currentUser();// Get current logged-in user

$errors = []; // To collect validation errors
$values = [
	'name' => '',//Will store the form data (empty to start)
	'email' => '',
	'phone' => '',
	'gender' => '',
	'dob' => '',
	'address' => '',
];//Will store the form data (empty to start)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$token = $_POST['csrf_token'] ?? ''; // Get CSRF token from form submission
	if (!verifyCsrfToken($token)) {
		$errors[] = 'Invalid request token.';//Will store the form data (empty to start)
	} else {
		$values['name'] = trim($_POST['name'] ?? '');
		$values['email'] = trim($_POST['email'] ?? '');
		$values['phone'] = trim($_POST['phone'] ?? '');
		$values['gender'] = trim($_POST['gender'] ?? '');
		$values['dob'] = trim($_POST['dob'] ?? '');
		$values['address'] = trim($_POST['address'] ?? '');

		if ($values['name'] === '') $errors[] = 'Name is required.';// Basic validation
		if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is invalid.';
		if ($values['gender'] !== '' && !in_array($values['gender'], ['Male','Female','Other'], true)) $errors[] = 'Gender is invalid.';
		if ($values['dob'] !== '' && !preg_match('/^\d{2}-\d{2}-\d{4}$/', $values['dob'])) $errors[] = 'DOB must be in DD-MM-YYYY format.'; // Adjusted format check

		// Additional validation: prevent duplicate emails
		if (!$errors && $values['email'] !== '') {
			// First, check duplicates for the current user
			$dupStmt = $mysqli->prepare("SELECT id FROM patients WHERE user_id = ? AND email = ? LIMIT 1"); // Prepare statement
			$dupStmt->bind_param('is', $user['id'], $values['email']); // Bind parameters
			$dupStmt->execute(); // Execute the statement
			$dupStmt->store_result(); // Store the result to check num_rows
			if ($dupStmt->num_rows > 0) {
				$errors[] = 'A patient with this email already exists in your account.'; // Friendly error for current user
			}
			$dupStmt->close(); // Close the statement

			// If schema enforces global uniqueness, also check globally to give a friendly error
			if (!$errors) {
				$dupGlobal = $mysqli->prepare("SELECT id FROM patients WHERE email = ? LIMIT 1");// Prepare statement
				$dupGlobal->bind_param('s', $values['email']);
				$dupGlobal->execute();
				$dupGlobal->store_result();
				if ($dupGlobal->num_rows > 0) {
					$errors[] = 'A patient with this email already exists.';
				}
				$dupGlobal->close(); // Close the statement
			}
		}

		// If there are no validation errors, the INSERT will run below before rendering.
		if (!$errors) { /* handled below */ }
	}
}

// Perform create and redirect BEFORE any output is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
	// Use NULLIF(?, '') to store NULL when email is left blank
	$sql = "INSERT INTO patients (user_id, name, email, phone, gender, dob, address) VALUES (?, ?, NULLIF(?, ''), ?, ?, ?, ?)";
	$stmt = $mysqli->prepare($sql);
	$stmt->bind_param(
		'issssss',
		$user['id'],
		$values['name'],
		$values['email'],
		$values['phone'],
		$values['gender'],
		$values['dob'],
		$values['address']
	); 
	try {
		if ($stmt->execute()) {
			$_SESSION['flash_success'] = 'Patient created successfully.'; // Set success message
			header('Location: dashboard.php'); // Redirect to dashboard
			exit; // Stop further execution
		}
	} catch (mysqli_sql_exception $e) {
		// Duplicate key error code: 1062
		if ($e->getCode() === 1062) {
			$errors[] = 'A patient with this email already exists.'; // Friendly error message
		} else {
			$errors[] = 'Failed to create patient. Please try again.'; // Generic error message
		}
	}
} // End of POST handling
?>
<?php include __DIR__ . '/header.php';  ?>

<div class="card">
	<div class="card-header fw-semibold">Add Patient</div>
	<div class="card-body">
		<?php if ($errors): ?>
			<div class="alert alert-danger">
				<ul class="mb-0">
					<?php foreach ($errors as $e): ?>
						<li><?php echo htmlspecialchars($e); ?></li>
					<?php endforeach; // End error loop ?>
				</ul>
			</div>
		<?php endif; ?>
		<form method="post" novalidate>
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCsrfToken()); ?>">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Name <span class="text-danger"></span></label>
					<input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($values['name']); ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Email </label>
					<input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($values['email']); ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Phone</label>
					<input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($values['phone']); ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Gender</label>
					<select class="form-select" name="gender">
						<option value="">-- Select --</option>
						<?php
						$genders = ['Male','Female','Other'];
						foreach ($genders as $g):
						?>
							<option value="<?php echo $g; ?>" <?php echo $values['gender']===$g?'selected':''; ?>><?php echo $g; ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-6">
					<label class="form-label">Date of Birth</label>
					<input type="date" class="form-control" name="dob" value="<?php echo htmlspecialchars($values['dob']); ?>">
				</div>
				<div class="col-12">
					<label class="form-label">Address</label>
					<textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($values['address']); ?></textarea>
				</div>
			</div>
			<div class="d-flex gap-2 mt-4">
				<button class="btn btn-primary-soft" type="submit">Save</button>
				<a class="btn btn-outline-secondary" href="dashboard.php">Cancel</a>
			</div>
		</form>
	</div>
</div>

<?php include __DIR__ . '/footer.php'; ?>




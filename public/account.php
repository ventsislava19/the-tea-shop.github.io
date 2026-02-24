<?php

// Start a sesson if it hasn’t been started yet.
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Require authentication (redirects if not logged in).
require_once '../includes/auth.php';
require_once '../config/db.php';

// Order status progrssion helper (keeps order statuses updated over time).
require_once '../includes/order_status.php';
// Advance order statuses whenever account page is visited, also syncs DB status changes with what the user sees in order history.
advanceOrderStatuses($pdo);

// Get the currently logged-in user's ID from the session.
$userId = $_SESSION['user_id'] ?? null;
// If user is not logged in, sed them to login page.
if (!$userId) {
	header('Location: login.php');
	exit;
}

// Load the user's profile data from the DB.
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// If the user record no longer exists, log out for safety.
if (!$user) {
	header('Location: logout.php');
	exit;
}

// Read one-time success/error messages from session.
$success = $_SESSION['profile_success'] ?? null;
$error   = $_SESSION['profile_error'] ?? null;
// Clear flash messages so they don’t show repeatedly on refresh.
unset($_SESSION['profile_success'], $_SESSION['profile_error']);

// Load the user's orders for the order history table.
$stmt = $pdo->prepare("SELECT id, total, status FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

?>

<?php
	$activePage = 'account';
	$bodyClass = 'background';
	require_once __DIR__ . '/../includes/header.php';
?>


<main class="account-layout">

	<?php if ($success): ?>
		<p class="account-flash success ff-serif"><?php echo htmlspecialchars($success); ?></p>
	<?php endif; ?>

	<?php if ($error): ?>
	<p class="account-flash error ff-serif"><?php echo htmlspecialchars($error); ?></p>
	<?php endif; ?>

	<section class="account-section">

		<h2 class="ff-serif text-green fs-700 uppercase letter-spacing-1 account-title">Your account</h2>

		<form id="accountForm" class="account-form" method="POST" action="profile_update.php">
			<input type="hidden" name="action" value="update_all">

			<div class="account-field">
				<label class="ff-serif">Name:</label>
				<input class="ff-serif" type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
			</div>

			<div class="account-field">
				<label class="ff-serif">E-mail:</label>
				<input class="ff-serif" type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
			</div>

			<div class="account-field" id="passwordBoxWrap">
				<label class="ff-serif" id="passwordLabel">Password:</label>
				<input class="ff-serif" type="password" name="password_placeholder" value="********" readonly id="passwordBox" autocomplete="off">
			</div>

			<div class="account-password" id="passwordFields" hidden>
				<div class="account-field">
					<label class="ff-serif">New password:</label>
					<input class="ff-serif" type="password" name="new_password" id="newPassword" minlength="8" autocomplete="new-password">
				</div>

				<div class="account-field">
					<label class="ff-serif">Confirm new password:</label>
					<input class="ff-serif" type="password" name="confirm_password" id="confirmPassword" minlength="8" autocomplete="new-password">
				</div>
			</div>

			<div class="account-actions">
				<button type="button" class="account-link ff-serif uppercase" id="editBtn">Edit credentials</button>

				<div id="editActions" hidden>
					<button type="submit" class="account-link ff-serif uppercase">Save</button>
					<button type="button" class="account-link ff-serif uppercase" id="cancelBtn" style="margin-left:1rem;">Cancel</button>
				</div>

				<p style="text-align:center;"><a class="ff-serif text-green golden uppercase" href="logout.php">Logout</a></p>
			</div>
		</form>

		<hr class="account-divider">

		<h2 class="ff-serif text-green fs-700 uppercase letter-spacing-1 account-title">Order history</h2>

		<?php if (empty($orders)): ?>
			<p class="ff-serif text-brown" style="text-align:center;">You have not placed any orders yet.</p>

		<?php else: ?>

			<!-- Orders table. -->
			<div class="account-orders-wrap">
				<table class="account-orders">
					<thead>
						<tr>
							<th class="ff-serif">Products</th>
							<th class="ff-serif" style="white-space: nowrap;">Total (€)</th>
							<th class="ff-serif">Status</th>
						</tr>
					</thead>

					<tbody>
						<?php foreach ($orders as $order): ?>
							<?php
								// Load items belonging to this order.
								$itemStmt = $pdo->prepare(
									"SELECT p.name, oi.quantity
									FROM order_items oi
									JOIN products p ON oi.product_id = p.id
									WHERE oi.order_id = ?"
								);
								$itemStmt->execute([$order['id']]);
								$items = $itemStmt->fetchAll();

								// Convrt each item into a string.
								$itemList = array_map(
									fn($i) => (int)$i['quantity'] . 'x ' . $i['name'],
									$items
								);
							?>

							<tr>
								<!-- Show comma-separated list of items. -->
								<td class="ff-serif"><?php echo htmlspecialchars(implode(', ', $itemList)); ?></td>
								<td class="ff-serif"><?php echo number_format((float)$order['total'], 2); ?></td>
								<td class="ff-serif"><?php echo htmlspecialchars($order['status']); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
	// Cache key UI elements so we can toggle edit mode without re-querying repeatedly.
	const editBtn = document.getElementById('editBtn');
	const cancelBtn = document.getElementById('cancelBtn');
	const editActions = document.getElementById('editActions');

	const form = document.getElementById('accountForm');
	
	// Inputs that are editabl in edit mode.
	const nameInput = form.querySelector('input[name="name"]');
	const emailInput = form.querySelector('input[name="email"]');

	// The visible password input that starts as a placeholder (********).
	const passwordBox = document.getElementById('passwordBox');

	// Label text changes depending on whether user is changing password.
	const passwordLabel = document.getElementById('passwordLabel');

	// Hidden passwrd fields that appear only when password change is activated.
	const passwordFields = document.getElementById('passwordFields');
	const newPassword = document.getElementById('newPassword');
	const confirmPassword = document.getElementById('confirmPassword');

	/* Stores original values so Cancel can restore them. */
	const originalName = nameInput.value;
	const originalEmail = emailInput.value;

	// Tracks whether user is currently editing profile info.
	let editMode = false;

	// Tracks whether user has activated password change flow.
	let passwordMode = false;

	/* Enters edit mode. */
	editBtn.addEventListener('click', () => {
		editMode = true;

		nameInput.readOnly = false;
		emailInput.readOnly = false;

		// Make password box ready to be clicked, but it's still dummy until focused.
		passwordBox.readOnly = false;
		passwordBox.value = '';
		passwordBox.placeholder = 'Click to change password (optional)';

		// Keeps it as placeholder name until user actually changes password.
		passwordBox.name = 'password_placeholder';
		passwordLabel.textContent = 'Password:';
		passwordMode = false;

		// Swap buttons: hide Edit, show Save/Cancel.
		editBtn.hidden = true;
		editActions.hidden = false;

		nameInput.focus();
	});

	/* For when user intends to change password. */
	passwordBox.addEventListener('focus', () => {
		if (!editMode) return;
		if (passwordMode) return;

		passwordMode = true;

		// Transforms the SAME field into "Old password".
		passwordLabel.textContent = 'Old password:';
		passwordBox.name = 'current_password';
		passwordBox.value = '';
		passwordBox.placeholder = '';
		passwordBox.autocomplete = 'current-password';

		// Show the other two fields (new + confirm).
		passwordFields.hidden = false;

		// Make password fields required only when user actually wants to change password.
		passwordBox.required = true;
		newPassword.required = true;
		confirmPassword.required = true;
	});

	/* Cancels edit mode. */
	cancelBtn.addEventListener('click', () => {
		editMode = false;
		passwordMode = false;

		/* Restores original values. */
		nameInput.value = originalName;
		emailInput.value = originalEmail;

		/* Resets readonly state. */
		nameInput.readOnly = true;
		emailInput.readOnly = true;

		/* Resets password UI back to placeholder state.. */
		passwordLabel.textContent = 'Password:';
		passwordBox.readOnly = true;
		passwordBox.name = 'password_placeholder';
		passwordBox.value = '********';
		passwordBox.placeholder = '';
		passwordBox.required = false;
		passwordBox.autocomplete = 'off';

		// Hide and reset new password fields.
		passwordFields.hidden = true;
		newPassword.value = '';
		confirmPassword.value = '';
		newPassword.required = false;
		confirmPassword.required = false;

		// Swap buttons: hide Save/Cancel, show Edit.
		editActions.hidden = true;
		editBtn.hidden = false;
	});

	/* User-side password validation. */
	form.addEventListener('submit', (e) => {
		// If user didn't enter password mode, do not validate password change.
		if (!passwordMode) return;

		if (newPassword.value.length < 8) {
			e.preventDefault();
			alert('New password must be at least 8 characters.');
			return;
		}

		if (newPassword.value !== confirmPassword.value) {
			e.preventDefault();
			alert('New passwords do not match.');
		}
	});
</script>

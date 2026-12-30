<?php
/**
 * Public registration page. Creates a Teacher or Student account that
 * starts "Not Active" until an Admin approves it in the Users module.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

attempt_remember_login($conn);

if (is_logged_in()) {
    redirect(BASE_URL . 'dashboard/index.php');
}

$errors = [];
// Keep whatever the visitor typed, except the passwords.
$values = ['first_name' => '', 'last_name' => '', 'sex' => '', 'username' => '', 'phone' => '', 'email' => '', 'user_type' => 'Student'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['form'] = 'Your form session expired. Please try again.';
    } else {
        $values = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'sex' => $_POST['sex'] ?? '',
            'username' => trim($_POST['username'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'user_type' => $_POST['user_type'] ?? '',
            // The status shown on the form is locked to "Not Active": the
            // server forces this value no matter what the form sends.
            'user_status' => 'Not Active',
        ];

        $errors = validate_user_fields($conn, $values, ['Teacher', 'Student'], null, true);

        $upload = handle_profile_picture_upload($_FILES['profile_picture'] ?? null);
        if (!$upload['ok']) {
            $errors['profile_picture'] = $upload['error'];
        }

        if (empty($errors)) {
            $password_hash = password_hash($values['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, user_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssss',
                $values['first_name'],
                $values['last_name'],
                $values['sex'],
                $values['username'],
                $password_hash,
                $values['phone'],
                $values['email'],
                $upload['filename'],
                $values['user_type'],
                $values['user_status']
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            set_flash('success', 'Registration successful! Your account is waiting for Admin approval before you can log in.');
            redirect(BASE_URL . 'login.php');
        }
    }
}

$next_id = get_next_auto_id($conn, 'users');
$csrf_token = generate_csrf_token();
$page_title = 'Register';
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="content">
    <div class="card" style="max-width:640px;margin:0 auto;">
        <h2>Create an Account</h2>
        <p style="color:var(--muted);">Sign up as a Teacher or Student. An Admin must activate your account before you can log in.</p>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><?php echo e($errors['form']); ?></div>
        <?php endif; ?>

        <form method="post" action="register.php" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

            <div class="form-group">
                <label for="auto_id">User ID (auto)</label>
                <input type="text" id="auto_id" value="<?php echo e($next_id); ?>" readonly>
                <p class="hint">This is the expected next ID. The real ID is assigned when you submit.</p>
            </div>

            <div class="form-grid">
                <div class="form-group <?php echo isset($errors['first_name']) ? 'has-error' : ''; ?>">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required minlength="2" maxlength="50" pattern="[A-Za-z' -]+" value="<?php echo e($values['first_name']); ?>">
                    <?php if (isset($errors['first_name'])): ?><p class="field-error"><?php echo e($errors['first_name']); ?></p><?php endif; ?>
                </div>
                <div class="form-group <?php echo isset($errors['last_name']) ? 'has-error' : ''; ?>">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required minlength="2" maxlength="50" pattern="[A-Za-z' -]+" value="<?php echo e($values['last_name']); ?>">
                    <?php if (isset($errors['last_name'])): ?><p class="field-error"><?php echo e($errors['last_name']); ?></p><?php endif; ?>
                </div>
            </div>

            <div class="form-group <?php echo isset($errors['sex']) ? 'has-error' : ''; ?>">
                <label for="sex">Sex</label>
                <select id="sex" name="sex" required>
                    <option value="">-- Select --</option>
                    <option value="Male" <?php echo $values['sex'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo $values['sex'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                </select>
                <?php if (isset($errors['sex'])): ?><p class="field-error"><?php echo e($errors['sex']); ?></p><?php endif; ?>
            </div>

            <div class="form-group <?php echo isset($errors['username']) ? 'has-error' : ''; ?>">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required minlength="4" maxlength="20" pattern="[A-Za-z0-9_]+" value="<?php echo e($values['username']); ?>">
                <p class="hint">4-20 letters, numbers or underscores.</p>
                <?php if (isset($errors['username'])): ?><p class="field-error"><?php echo e($errors['username']); ?></p><?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="form-group <?php echo isset($errors['password']) ? 'has-error' : ''; ?>">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="8">
                    <p class="hint">At least 8 characters, with uppercase, lowercase and a number.</p>
                    <?php if (isset($errors['password'])): ?><p class="field-error"><?php echo e($errors['password']); ?></p><?php endif; ?>
                </div>
                <div class="form-group <?php echo isset($errors['confirm_password']) ? 'has-error' : ''; ?>">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                    <?php if (isset($errors['confirm_password'])): ?><p class="field-error"><?php echo e($errors['confirm_password']); ?></p><?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group <?php echo isset($errors['phone']) ? 'has-error' : ''; ?>">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" required pattern="\+?[0-9]{7,15}" value="<?php echo e($values['phone']); ?>">
                    <?php if (isset($errors['phone'])): ?><p class="field-error"><?php echo e($errors['phone']); ?></p><?php endif; ?>
                </div>
                <div class="form-group <?php echo isset($errors['email']) ? 'has-error' : ''; ?>">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo e($values['email']); ?>">
                    <?php if (isset($errors['email'])): ?><p class="field-error"><?php echo e($errors['email']); ?></p><?php endif; ?>
                </div>
            </div>

            <div class="form-group <?php echo isset($errors['profile_picture']) ? 'has-error' : ''; ?>">
                <label for="profile_picture">Profile Picture (optional)</label>
                <input type="file" id="profile_picture" name="profile_picture" accept=".jpg,.jpeg,.png,.webp">
                <p class="hint">JPG, PNG or WEBP, maximum 2 MB.</p>
                <?php if (isset($errors['profile_picture'])): ?><p class="field-error"><?php echo e($errors['profile_picture']); ?></p><?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="form-group <?php echo isset($errors['user_type']) ? 'has-error' : ''; ?>">
                    <label for="user_type">User Type</label>
                    <select id="user_type" name="user_type" required>
                        <option value="Teacher" <?php echo $values['user_type'] === 'Teacher' ? 'selected' : ''; ?>>Teacher</option>
                        <option value="Student" <?php echo $values['user_type'] === 'Student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                    <?php if (isset($errors['user_type'])): ?><p class="field-error"><?php echo e($errors['user_type']); ?></p><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="user_status">User Status</label>
                    <input type="text" id="user_status" value="Not Active" readonly>
                    <p class="hint">An Admin must activate your account after you sign up.</p>
                </div>
            </div>

            <div class="btn-row">
                <button type="reset" class="btn btn-secondary">Reset</button>
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>

        <p class="auth-links">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

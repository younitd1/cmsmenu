<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Handle form submission
if ($_POST) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $role = $_POST['role'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $bio = trim($_POST['bio']);
    $phone = trim($_POST['phone']);
    
    // Validation
    if (empty($username)) {
        $error = "Username is required.";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters long.";
    } elseif (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (empty($password)) {
        $error = "Password is required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "Username already exists.";
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already exists.";
            }
        }
    }
    
    if (!isset($error)) {
        // Handle avatar upload
        $avatar_path = '';
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                    $avatar_path = $new_filename;
                } else {
                    $error = "Error uploading avatar.";
                }
            } else {
                $error = "Invalid avatar format. Please use JPG, PNG, or GIF.";
            }
        }
        
        if (!isset($error)) {
            // Create user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, first_name, last_name, role, is_active, bio, phone, avatar, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            if ($stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $role, $is_active, $bio, $phone, $avatar_path])) {
                if (isset($_POST['save_and_close'])) {
                    header('Location: index.php?success=User created successfully');
                    exit;
                } else {
                    $success = "User created successfully!";
                    // Clear form for new entry
                    $_POST = array();
                }
            } else {
                $error = "Error creating user. Please try again.";
            }
        }
    }
}
?>

<div class="admin-content">
    <h1 class="page-title">Add New User</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-sections">
            <!-- Basic Information -->
            <div class="form-section">
                <h3>Basic Information</h3>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                        <small>At least 3 characters, letters and numbers only</small>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required>
                        <small>At least 6 characters</small>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
            </div>
            
            <!-- Personal Information -->
            <div class="form-section">
                <h3>Personal Information</h3>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="bio">Biography</label>
                    <textarea id="bio" name="bio" rows="4" placeholder="Tell us about this user..."><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="avatar">Profile Avatar</label>
                    <input type="file" id="avatar" name="avatar" accept="image/*">
                    <small>Recommended: Square image, max 2MB</small>
                </div>
            </div>
            
            <!-- Account Settings -->
            <div class="form-section">
                <h3>Account Settings</h3>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="role">User Role *</label>
                        <select id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="user" <?php echo (isset($_POST['role']) && $_POST['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                            <option value="editor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'editor') ? 'selected' : ''; ?>>Editor</option>
                            <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <small>
                            <strong>User:</strong> Basic access<br>
                            <strong>Editor:</strong> Can manage content<br>
                            <strong>Admin:</strong> Full system access
                        </small>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" <?php echo (isset($_POST['is_active']) || !isset($_POST['username'])) ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            Active Account
                        </label>
                        <small>Active users can log in and access the system</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Password Strength Indicator -->
        <div class="password-strength" id="password-strength" style="display: none;">
            <div class="strength-meter">
                <div class="strength-bar" id="strength-bar"></div>
            </div>
            <div class="strength-text" id="strength-text">Password strength</div>
        </div>
        
        <div class="form-actions">
            <button type="submit" name="save" class="btn btn-blue">Save</button>
            <button type="submit" name="save_and_close" class="btn btn-green">Save and Close</button>
            <a href="index.php" class="btn btn-red">Cancel</a>
        </div>
    </form>
</div>

<style>
.admin-content {
    padding: 20px;
    max-width: 900px;
}

.page-title {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
    padding-bottom: 10px;
}

.alert {
    padding: 12px 16px;
    margin-bottom: 20px;
    border-radius: 4px;
    border: 1px solid;
}

.alert-error {
    background-color: #ffeaea;
    color: #d63031;
    border-color: #d63031;
}

.alert-success {
    background-color: #eafaf1;
    color: #00b894;
    border-color: #00b894;
}

.admin-form {
    background: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.form-sections {
    margin-bottom: 30px;
}

.form-section {
    margin-bottom: 40px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 6px;
    border-left: 4px solid #007bff;
}

.form-section h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.2rem;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 25px;
    flex: 1;
}

.col-md-6 { flex: 0 0 calc(50% - 10px); }

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"],
.form-group input[type="tel"],
.form-group input[type="file"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #007bff;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
    line-height: 1.4;
}

.checkbox-label {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-weight: normal;
    margin-bottom: 10px;
}

.checkbox-label input[type="checkbox"] {
    margin-right: 10px;
    transform: scale(1.2);
}

.password-strength {
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
}

.strength-meter {
    width: 100%;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 8px;
}

.strength-bar {
    height: 100%;
    width: 0%;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.strength-text {
    font-size: 12px;
    font-weight: 600;
}

.strength-weak { background-color: #dc3545; }
.strength-fair { background-color: #ffc107; }
.strength-good { background-color: #17a2b8; }
.strength-strong { background-color: #28a745; }

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    text-align: center;
}

.btn-green {
    background-color: #00b894;
    color: white;
}

.btn-green:hover {
    background-color: #00a085;
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
}

.btn-red {
    background-color: #d63031;
    color: white;
}

.btn-red:hover {
    background-color: #b71c1c;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .admin-form {
        padding: 20px;
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .form-section {
        padding: 15px;
    }
}

@media (max-width: 480px) {
    .admin-content {
        padding: 10px;
    }
    
    .page-title {
        font-size: 1.3rem;
    }
    
    .admin-form {
        padding: 15px;
    }
    
    .form-section {
        padding: 10px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    const strengthIndicator = document.getElementById('password-strength');
    const strengthBar = document.getElementById('strength-bar');
    const strengthText = document.getElementById('strength-text');
    
    // Password strength checker
    passwordField.addEventListener('input', function() {
        const password = this.value;
        const strength = checkPasswordStrength(password);
        
        if (password.length > 0) {
            strengthIndicator.style.display = 'block';
            updateStrengthIndicator(strength);
        } else {
            strengthIndicator.style.display = 'none';
        }
    });
    
    // Password match checker
    function checkPasswordMatch() {
        const password = passwordField.value;
        const confirmPassword = confirmPasswordField.value;
        
        if (confirmPassword.length > 0) {
            if (password === confirmPassword) {
                confirmPasswordField.style.borderColor = '#28a745';
            } else {
                confirmPasswordField.style.borderColor = '#dc3545';
            }
        } else {
            confirmPasswordField.style.borderColor = '#e0e0e0';
        }
    }
    
    confirmPasswordField.addEventListener('input', checkPasswordMatch);
    passwordField.addEventListener('input', checkPasswordMatch);
    
    function checkPasswordStrength(password) {
        let score = 0;
        
        // Length check
        if (password.length >= 6) score += 1;
        if (password.length >= 8) score += 1;
        
        // Character variety checks
        if (/[a-z]/.test(password)) score += 1;
        if (/[A-Z]/.test(password)) score += 1;
        if (/[0-9]/.test(password)) score += 1;
        if (/[^a-zA-Z0-9]/.test(password)) score += 1;
        
        return Math.min(score, 4);
    }
    
    function updateStrengthIndicator(strength) {
        const colors = ['#dc3545', '#ffc107', '#17a2b8', '#28a745'];
        const texts = ['Weak', 'Fair', 'Good', 'Strong'];
        const widths = [25, 50, 75, 100];
        
        strengthBar.style.width = widths[strength - 1] + '%';
        strengthBar.style.backgroundColor = colors[strength - 1];
        strengthText.textContent = `Password strength: ${texts[strength - 1]}`;
        strengthText.style.color = colors[strength - 1];
    }
    
    // Username validation
    const usernameField = document.getElementById('username');
    usernameField.addEventListener('input', function() {
        const username = this.value;
        const isValid = /^[a-zA-Z0-9_]+$/.test(username) && username.length >= 3;
        
        if (username.length > 0) {
            this.style.borderColor = isValid ? '#28a745' : '#dc3545';
        } else {
            this.style.borderColor = '#e0e0e0';
        }
    });
    
    // Email validation
    const emailField = document.getElementById('email');
    emailField.addEventListener('input', function() {
        const email = this.value;
        const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        
        if (email.length > 0) {
            this.style.borderColor = isValid ? '#28a745' : '#dc3545';
        } else {
            this.style.borderColor = '#e0e0e0';
        }
    });
    
    // Form submission validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const password = passwordField.value;
        const confirmPassword = confirmPasswordField.value;
        const username = usernameField.value;
        const email = emailField.value;
        
        let hasErrors = false;
        let errorMessage = '';
        
        if (username.length < 3) {
            errorMessage += 'Username must be at least 3 characters long.\n';
            hasErrors = true;
        }
        
        if (!username.match(/^[a-zA-Z0-9_]+$/)) {
            errorMessage += 'Username can only contain letters, numbers, and underscores.\n';
            hasErrors = true;
        }
        
        if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
            errorMessage += 'Please enter a valid email address.\n';
            hasErrors = true;
        }
        
        if (password.length < 6) {
            errorMessage += 'Password must be at least 6 characters long.\n';
            hasErrors = true;
        }
        
        if (password !== confirmPassword) {
            errorMessage += 'Passwords do not match.\n';
            hasErrors = true;
        }
        
        if (hasErrors) {
            e.preventDefault();
            alert(errorMessage);
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
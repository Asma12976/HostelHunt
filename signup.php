<?php
session_start();
require_once 'db_connection.php';

// ✅ CSRF Token
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ CSRF check
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        die("Invalid request");
    }

    $full_name        = htmlspecialchars(trim($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email            = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone            = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $role             = htmlspecialchars(trim($_POST['role'] ?? ''), ENT_QUOTES, 'UTF-8');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // ── Validation ──────────────────────────────────────────
    if (empty($full_name) || empty($email) || empty($phone) || empty($role) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!preg_match('/^[^\s@]+@gmail\.com$/', $email)) {
        $error = 'Email must be in format: name@gmail.com';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($phone) > 13) {
        $error = 'Phone number cannot exceed 13 digits.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {

        // ✅ Role validation
        $allowed_roles = ['student', 'owner'];
        if (!in_array($role, $allowed_roles)) {
            $error = 'Invalid role selected.';
        }

        // ✅ Extra validation
        if ($role === 'student' && empty($_POST['university_name'])) {
            $error = 'University name is required.';
        }

        if ($role === 'owner') {
            if (empty($_POST['cnic']) || empty($_POST['hostel_name'])) {
                $error = 'All owner fields are required.';
            }
        }

        if (empty($error)) {

            // ── Insert into users table ──────────────────────────
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, phone, password, role)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssss", $full_name, $email, $phone, $hashed_password, $role);

            try {
                $stmt->execute();
                $user_id = $conn->insert_id;

                if ($role === 'student') {
                    $university_name = htmlspecialchars(trim($_POST['university_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $stmt2 = $conn->prepare("INSERT INTO student_details (user_id, university_name) VALUES (?, ?)");
                    $stmt2->bind_param("is", $user_id, $university_name);
                    $stmt2->execute();
                    $stmt2->close();

                } elseif ($role === 'owner') {
                    $cnic        = htmlspecialchars(trim($_POST['cnic'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $hostel_name = htmlspecialchars(trim($_POST['hostel_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $stmt2 = $conn->prepare("INSERT INTO owner_details (user_id, cnic, hostel_name) VALUES (?, ?, ?)");
                    $stmt2->bind_param("iss", $user_id, $cnic, $hostel_name);
                    $stmt2->execute();
                    $stmt2->close();
                }

                $stmt->close();

                // ✅ XSS safe message
                $success = 'Account created successfully!';

            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {
                    $error = 'This email is already registered. Please use a different email.';
                } else {
                    $error = 'Registration failed. Please try again later.';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="stylesheet" href="responsive.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign Up | HostelHunt</title>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Teko:wght@600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="signup.css">
  <style>
    .alert {
      grid-column: 1 / -1;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 0.74rem;
      font-weight: 600;
      margin-bottom: 6px;
    }
    .alert-error   { background: #fdecea; color: #c62828; border: 1px solid #f5c6cb; }
    .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .alert-success a { color: #1b5e20; font-weight: 700; }
  </style>
</head>

<body>

<div class="card">
  <div class="left">
    <div class="left-content">
      <h1>Welcome</h1>
      <p class="subtitle">Create Your Account</p>
      <p>Join our platform — whether you're a student looking for accommodation or an owner listing your hostel.</p>
    </div>
    <div class="wave">
      <svg viewBox="0 0 80 560" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M80,0 Q20,140 60,280 Q100,420 20,560 L80,560 Z" fill="#ffffff"/>
      </svg>
    </div>
    <div class="corner-shape"></div>
  </div>

  <div class="right">
    <a href="index.php" class="back-home">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
      Back to Home
    </a>

    <h2>Sign Up</h2>
    <p class="desc">Fill in the details below to create your account</p>

    <!-- ── FORM START ── -->
    <form method="POST" action="signup.php">
      <input type="hidden" name="token" value="<?php echo $_SESSION['token']; ?>">
    <div class="form-grid">

      <!-- Server-side messages -->
      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>

      <div class="input-group">
        <label>Full Name</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg></span>
          <input type="text" name="full_name" placeholder="Enter your full name"
                 value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" />
        </div>
      </div>

      <div class="input-group">
        <label>Email Address</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg></span>
          <input type="email" id="emailInput" name="email" placeholder="name@gmail.com"
                 value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" />
        </div>
        <span class="error-message" id="emailError"></span>
      </div>

      <div class="input-group">
        <label>Phone Number</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1-9.4 0-17-7.6-17-17 0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg></span>
          <input type="text" id="phoneInput" name="phone" placeholder="Enter phone number"
                 value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" />
        </div>
        <span class="error-message" id="phoneError"></span>
      </div>

      <div class="input-group">
        <label>Role</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/></svg></span>
          <select id="roleSelect" name="role" onchange="handleRoleChange(this.value)">
            <option value="" disabled <?php echo empty($_POST['role']) ? 'selected' : ''; ?>>Select your role</option>
            <option value="student" <?php echo (($_POST['role'] ?? '') === 'student') ? 'selected' : ''; ?>> Student</option>
            <option value="owner"   <?php echo (($_POST['role'] ?? '') === 'owner')   ? 'selected' : ''; ?>> Owner</option>
          </select>
          <span class="select-arrow"><svg viewBox="0 0 24 24"><path d="M7 10l5 5 5-5z"/></svg></span>
        </div>
      </div>

      <div class="input-group">
        <label>Password</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6A5 5 0 0 0 7 6v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0v2z"/></svg></span>
          <input type="password" placeholder="Min. 8 characters" id="pwd1" name="password"/>
          <span class="show-btn" onclick="togglePwd('pwd1', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </span>
        </div>
      </div>

      <div class="input-group">
        <label>Confirm Password</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6A5 5 0 0 0 7 6v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0v2z"/></svg></span>
          <input type="password" id="pwd2" name="confirm_password" placeholder="Re-enter password" />
          <span class="show-btn" onclick="togglePwd('pwd2', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </span>
        </div>
        <span class="error-message" id="pwd2Error"></span>
      </div>

      <!-- Student Fields -->
      <div class="dynamic-fields <?php echo (($_POST['role'] ?? '') === 'student') ? 'show' : ''; ?>" id="studentFields">
        <div class="section-label"> Student Details</div>
        <div class="input-group">
          <label>University Name</label>
          <div class="input-wrap">
            <input type="text" name="university_name" placeholder="e.g. COMSATS"
                   value="<?php echo htmlspecialchars($_POST['university_name'] ?? ''); ?>" />
          </div>
        </div>
      </div>

      <!-- Owner Fields -->
      <div class="dynamic-fields <?php echo (($_POST['role'] ?? '') === 'owner') ? 'show' : ''; ?>" id="ownerFields">
        <div class="section-label"> Owner Details</div>
        <div class="input-group">
          <label>CNIC</label>
          <div class="input-wrap">
            <input type="text" name="cnic" placeholder="35201-XXXXXXX-X"
                   value="<?php echo htmlspecialchars($_POST['cnic'] ?? ''); ?>" />
          </div>
        </div>
        <div class="input-group">
          <label>Hostel Name</label>
          <div class="input-wrap">
            <input type="text" name="hostel_name" placeholder="Hostel Name"
                   value="<?php echo htmlspecialchars($_POST['hostel_name'] ?? ''); ?>" />
          </div>
        </div>
      </div>

    </div>

    <button type="submit" class="btn-signup">Create Account</button>
    </form>
    <!-- ── FORM END ── -->

    <div class="already-account">Already have an account? <a href="login.php">Login now</a></div>
  </div>
</div>

<script>
  // Email validation
  document.getElementById('emailInput').addEventListener('blur', function() {
    validateEmail(this.value);
  });

  function validateEmail(email) {
    const emailError = document.getElementById('emailError');
    const gmailRegex = /^[^\s@]+@gmail\.com$/;
    if (email === '') {
      emailError.textContent = '';
    } else if (!gmailRegex.test(email)) {
      emailError.textContent = 'Email must be in format: name@gmail.com';
      emailError.style.display = 'block';
    } else {
      emailError.textContent = '';
      emailError.style.display = 'none';
    }
  }

  // Phone validation
  document.getElementById('phoneInput').addEventListener('input', function() {
    const value = this.value;
    const digitsOnly = value.replace(/\D/g, '');
    this.value = digitsOnly;
    validatePhone(digitsOnly);
  });

  function validatePhone(phone) {
    const phoneError = document.getElementById('phoneError');
    if (phone === '') {
      phoneError.textContent = '';
    } else if (phone.length > 13) {
      phoneError.textContent = 'Phone number cannot exceed 13 digits';
      phoneError.style.display = 'block';
    } else {
      phoneError.textContent = '';
      phoneError.style.display = 'none';
    }
  }

  // Password match validation
  document.getElementById('pwd2').addEventListener('blur', function() {
    validatePasswordMatch();
  });

  document.getElementById('pwd1').addEventListener('input', function() {
    if (document.getElementById('pwd2').value !== '') {
      validatePasswordMatch();
    }
  });

  function validatePasswordMatch() {
    const pwd1 = document.getElementById('pwd1').value;
    const pwd2 = document.getElementById('pwd2').value;
    const pwd2Error = document.getElementById('pwd2Error');
    if (pwd2 === '') {
      pwd2Error.textContent = '';
    } else if (pwd1 !== pwd2) {
      pwd2Error.textContent = 'Passwords do not match';
      pwd2Error.style.display = 'block';
    } else {
      pwd2Error.textContent = '';
      pwd2Error.style.display = 'none';
    }
  }

  function handleRoleChange(val) {
    const sf = document.getElementById('studentFields');
    const of = document.getElementById('ownerFields');
    sf.classList.remove('show'); of.classList.remove('show');
    if (val === 'student') sf.classList.add('show');
    if (val === 'owner') of.classList.add('show');
  }

  function togglePwd(id, btn) {
    const inp = document.getElementById(id);
    const openEye = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
    const closedEye = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
    if (inp.type === 'password') {
      inp.type = 'text';
      btn.innerHTML = closedEye;
    } else {
      inp.type = 'password';
      btn.innerHTML = openEye;
    }
  }

  // Auto-restore dynamic fields on page reload (after POST error)
  window.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('roleSelect');
    if (roleSelect.value) {
      handleRoleChange(roleSelect.value);
    }
  });
</script>
</body>
</html>
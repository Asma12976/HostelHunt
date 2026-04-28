<?php
// ══════════════════════════════════════════════════════════
//  HostelHunt — Admin Dashboard
//  admin_dashboard.php  (FIXED VERSION)
// ══════════════════════════════════════════════════════════

session_start();

$host   = 'localhost';
$dbname = 'hostel_hunt_db';
$user   = 'root';
$pass   = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('<div style="font-family:monospace;padding:20px;background:#fef2f2;color:#dc2626;">DB Error: ' . $e->getMessage() . '</div>');
}

// ─── AUTH CHECK ───────────────────────────────────────────
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?msg=Admin+access+required');
    exit;
}

$admin_id = $_SESSION['user_id'];

$astmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
$astmt->execute([$admin_id]);
$admin = $astmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header('Location: login.php?msg=Invalid+Admin+Session');
    exit;
}

// ══════════════════════════════════════════════════════════
//  POST HANDLERS
// ══════════════════════════════════════════════════════════

$msg = ''; $msg_type = '';

if (isset($_POST['verify_hostel'])) {
    $hid    = intval($_POST['hostel_id']);
    $action = $_POST['action'];
    if ($action === 'approve') {
        $pdo->prepare("UPDATE hostels SET is_verified=1 WHERE id=?")->execute([$hid]);
        $msg = 'Hostel approved successfully!'; $msg_type = 'success';
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE hostels SET is_verified=0 WHERE id=?")->execute([$hid]);
        $msg = 'Hostel rejected.'; $msg_type = 'error';
    }
}

if (isset($_POST['delete_hostel'])) {
    $hid = intval($_POST['hostel_id']);
    $pdo->prepare("DELETE FROM hostels WHERE id=?")->execute([$hid]);
    $msg = 'Hostel deleted.'; $msg_type = 'success';
}

if (isset($_POST['add_hostel'])) {
    $name      = trim($_POST['h_name']);
    $area      = trim($_POST['h_area']);
    $area_slug = strtolower(str_replace(' ', '-', $area));
    $min_price = intval($_POST['h_price']);
    $gender    = $_POST['h_gender'];
    $lat       = floatval($_POST['h_lat'] ?? 0);
    $lng       = floatval($_POST['h_lng'] ?? 0);
    $pdo->prepare("INSERT INTO hostels (name, area, area_slug, min_price, gender_allowed, latitude, longitude, is_verified, rating, reviews_count) VALUES (?,?,?,?,?,?,?,0,0,0)")
        ->execute([$name, $area, $area_slug, $min_price, $gender, $lat, $lng]);
    $msg = 'Hostel added successfully!'; $msg_type = 'success';
}

if (isset($_POST['update_hostel'])) {
    $hid  = intval($_POST['hostel_id']);
    $name = trim($_POST['h_name']);
    $area = trim($_POST['h_area']);
    $price= intval($_POST['h_price']);
    $lat  = floatval($_POST['h_lat'] ?? 0);
    $lng  = floatval($_POST['h_lng'] ?? 0);
    $pdo->prepare("UPDATE hostels SET name=?, area=?, min_price=?, latitude=?, longitude=? WHERE id=?")
        ->execute([$name, $area, $price, $lat, $lng, $hid]);
    $msg = 'Hostel updated.'; $msg_type = 'success';
}

if (isset($_POST['update_coords'])) {
    $hid = intval($_POST['hostel_id']);
    $lat = floatval($_POST['h_lat'] ?? 0);
    $lng = floatval($_POST['h_lng'] ?? 0);
    $pdo->prepare("UPDATE hostels SET latitude=?, longitude=? WHERE id=?")->execute([$lat, $lng, $hid]);
    $msg = 'Coordinates updated successfully!'; $msg_type = 'success';
}

// ── USER: toggle / delete / add / EDIT ─────────────
if (isset($_POST['toggle_user'])) {
    $uid    = intval($_POST['user_id']);
    $status = intval($_POST['current_status']);
    try {
        $new = $status ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$new, $uid]);
        $msg = 'User status updated.'; $msg_type = 'success';
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT DEFAULT 1");
        $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([1, $uid]);
        $msg = 'User status updated.'; $msg_type = 'success';
    }
}

if (isset($_POST['delete_user'])) {
    $uid = intval($_POST['user_id']);
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
    $msg = 'User deleted.'; $msg_type = 'success';
}

if (isset($_POST['add_user'])) {
    $fname = trim($_POST['u_name']);
    $email = trim($_POST['u_email']);
    $phone = trim($_POST['u_phone']);
    $role  = $_POST['u_role'];
    $pass_hash = password_hash(trim($_POST['u_pass']), PASSWORD_DEFAULT);
    try {
        $pdo->prepare("INSERT INTO users (full_name, email, phone, role, password, is_active) VALUES (?,?,?,?,?,1)")
            ->execute([$fname, $email, $phone, $role, $pass_hash]);
        $msg = 'User added successfully!'; $msg_type = 'success';
    } catch (Exception $e) {
        $msg = 'Error: Email may already exist.'; $msg_type = 'error';
    }
}

// ── Edit User (name, email, phone, ROLE) ──────────────────
if (isset($_POST['edit_user'])) {
    $uid   = intval($_POST['user_id']);
    $fname = trim($_POST['u_name']);
    $email = trim($_POST['u_email']);
    $phone = trim($_POST['u_phone']);
    // ── CHANGE 1: role ko bhi update karo ──
    $role  = in_array($_POST['u_role'] ?? '', ['student', 'owner']) ? $_POST['u_role'] : 'student';
    try {
        $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=? WHERE id=?")
            ->execute([$fname, $email, $phone, $role, $uid]);
        $msg = 'User updated successfully.'; $msg_type = 'success';
    } catch (Exception $e) {
        $msg = 'Error updating user: ' . $e->getMessage(); $msg_type = 'error';
    }
}

if (isset($_POST['delete_review'])) {
    $rid = intval($_POST['review_id']);
    $pdo->prepare("DELETE FROM reviews WHERE id=?")->execute([$rid]);
    $msg = 'Review removed.'; $msg_type = 'success';
}

if (isset($_POST['update_review'])) {
    $rid     = intval($_POST['review_id']);
    $comment = trim($_POST['review_comment']);
    $rating  = intval($_POST['review_rating']);
    $pdo->prepare("UPDATE reviews SET comment=?, rating=? WHERE id=?")->execute([$comment, $rating, $rid]);
    $msg = 'Review updated.'; $msg_type = 'success';
}

if (isset($_POST['update_complaint'])) {
    $cid = intval($_POST['complaint_id']);
    $st  = $_POST['complaint_status'];
    $pdo->prepare("UPDATE complaints SET status=? WHERE id=?")->execute([$st, $cid]);
    $msg = 'Complaint status updated.'; $msg_type = 'success';
}

if (isset($_POST['delete_complaint'])) {
    $cid = intval($_POST['complaint_id']);
    $pdo->prepare("DELETE FROM complaints WHERE id=?")->execute([$cid]);
    $msg = 'Complaint deleted.'; $msg_type = 'success';
}

if (isset($_POST['add_complaint'])) {
    $sid     = intval($_POST['c_student_id']);
    $hid     = intval($_POST['c_hostel_id']);
    $subject = trim($_POST['c_subject']);
    $desc    = trim($_POST['c_desc']);
    $pdo->prepare("INSERT INTO complaints (student_id, hostel_id, subject, description, status) VALUES (?,?,?,?,'open')")
        ->execute([$sid, $hid, $subject, $desc]);
    $msg = 'Complaint added.'; $msg_type = 'success';
}

if (isset($_POST['verify_payment'])) {
    $pid    = intval($_POST['payment_id']);
    $action = $_POST['pay_action'];
    $st     = $action === 'approve' ? 'success' : 'failed';
    $pdo->prepare("UPDATE payments SET status=? WHERE id=?")->execute([$st, $pid]);
    $msg = 'Payment ' . ($action === 'approve' ? 'verified' : 'rejected') . '.'; $msg_type = 'success';
}

if (isset($_POST['delete_payment'])) {
    $pid = intval($_POST['payment_id']);
    $pdo->prepare("DELETE FROM payments WHERE id=?")->execute([$pid]);
    $msg = 'Payment record deleted.'; $msg_type = 'success';
}

if (isset($_POST['cancel_booking'])) {
    $bid = intval($_POST['booking_id']);
    $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$bid]);
    $msg = 'Booking cancelled.'; $msg_type = 'success';
}

if (isset($_POST['delete_booking'])) {
    $bid = intval($_POST['booking_id']);
    $pdo->prepare("DELETE FROM bookings WHERE id=?")->execute([$bid]);
    $msg = 'Booking deleted.'; $msg_type = 'success';
}

// ── Safety score: save (insert/update) ───────────────────
if (isset($_POST['save_safety'])) {
    $area   = trim($_POST['area_name']);
    $score  = floatval($_POST['safety_score']);
    $crime  = $_POST['crime_rate_level'];
    $light  = intval($_POST['lighting_score']);
    $female = intval($_POST['female_friendly_score']);
    $sid    = intval($_POST['safety_id'] ?? 0);
    if ($sid > 0) {
        $pdo->prepare("UPDATE area_safety SET area_name=?, safety_score=?, crime_rate_level=?, lighting_score=?, female_friendly_score=? WHERE id=?")
            ->execute([$area, $score, $crime, $light, $female, $sid]);
        $msg = 'Safety score updated!'; $msg_type = 'success';
    } else {
        $pdo->prepare("INSERT INTO area_safety (area_name, safety_score, crime_rate_level, lighting_score, female_friendly_score) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE safety_score=VALUES(safety_score), crime_rate_level=VALUES(crime_rate_level), lighting_score=VALUES(lighting_score), female_friendly_score=VALUES(female_friendly_score)")
            ->execute([$area, $score, $crime, $light, $female]);
        $msg = 'Safety score saved!'; $msg_type = 'success';
    }
}

if (isset($_POST['delete_safety'])) {
    $sid = intval($_POST['safety_id']);
    $pdo->prepare("DELETE FROM area_safety WHERE id=?")->execute([$sid]);
    $msg = 'Safety record deleted.'; $msg_type = 'success';
}

if (isset($_POST['send_announcement'])) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT, action VARCHAR(255), detail TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS student_notifications (id INT AUTO_INCREMENT PRIMARY KEY, student_id INT, message TEXT, is_read TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS owner_notifications (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, message TEXT, is_read TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");

        $detail = trim($_POST['announcement_text']);
        $target = $_POST['notif_target'] ?? 'all';

        $pdo->prepare("INSERT INTO admin_logs (admin_id, action, detail) VALUES (?,?,?)")
            ->execute([$admin_id, 'announcement', $detail]);

        if ($target === 'students' || $target === 'all') {
            $sids = $pdo->query("SELECT id FROM users WHERE role='student'")->fetchAll(PDO::FETCH_COLUMN);
            $ins = $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)");
            foreach ($sids as $sid) { $ins->execute([$sid, $detail]); }
        }

        if ($target === 'owners' || $target === 'all') {
            $oids = $pdo->query("SELECT id FROM users WHERE role='owner'")->fetchAll(PDO::FETCH_COLUMN);
            $ins = $pdo->prepare("INSERT INTO owner_notifications (owner_id, message) VALUES (?,?)");
            foreach ($oids as $oid) { $ins->execute([$oid, $detail]); }
        }

        $msg = 'Announcement sent successfully!'; $msg_type = 'success';
    } catch(Exception $e) { $msg = 'Error: '.$e->getMessage(); $msg_type = 'error'; }
}

if (isset($_POST['delete_announcement'])) {
    $lid = intval($_POST['log_id']);
    $pdo->prepare("DELETE FROM admin_logs WHERE id=? AND action='announcement'")->execute([$lid]);
    $msg = 'Announcement deleted.'; $msg_type = 'success';
}


// ══════════════════════════════════════════════════════════
//  ADMIN PROFILE MANAGEMENT (NEW)
// ══════════════════════════════════════════════════════════

// Update Admin Profile Info (Name & Email)
if (isset($_POST['update_admin_info'])) {
    $new_name = trim($_POST['admin_full_name']);
    $new_email = trim($_POST['admin_email']);
    
    // Validation
    if (empty($new_name) || empty($new_email)) {
        $msg = 'Name and email cannot be empty.'; 
        $msg_type = 'error';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Please enter a valid email address.'; 
        $msg_type = 'error';
    } else {
        try {
            // Check if email already exists for another admin
            $check = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
            $check->execute([$new_email, $admin_id]);
            if ($check->fetch()) {
                $msg = 'Email already exists for another admin.'; 
                $msg_type = 'error';
            } else {
                // Update admin info in admins table
                $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ? WHERE id = ?");
                $stmt->execute([$new_name, $new_email, $admin_id]);
                
                // Update session data
                $_SESSION['user_id'] = $admin_id;
                $_SESSION['full_name'] = $new_name;
                $_SESSION['email'] = $new_email;
                
                // Refresh admin data in current page
                $astmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
                $astmt->execute([$admin_id]);
                $admin = $astmt->fetch(PDO::FETCH_ASSOC);
                
                $msg = '✅ Profile information updated successfully!'; 
                $msg_type = 'success';
            }
        } catch (Exception $e) {
            $msg = 'Error updating profile: ' . $e->getMessage(); 
            $msg_type = 'error';
        }
    }
}

// Change Admin Password
if (isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    
    // Validation
    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $msg = 'All password fields are required.'; 
        $msg_type = 'error';
    } elseif ($new_pass !== $confirm_pass) {
        $msg = 'New passwords do not match.'; 
        $msg_type = 'error';
    } elseif (strlen($new_pass) < 8) {
        $msg = 'Password must be at least 8 characters long.'; 
        $msg_type = 'error';
    } elseif (!password_verify($current_pass, $admin['password'])) {
        $msg = 'Current password is incorrect.'; 
        $msg_type = 'error';
    } else {
        try {
            // Hash new password and update
            $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $admin_id]);
            
            $msg = '🔐 Password changed successfully!'; 
            $msg_type = 'success';
            
            // Optional: Redirect to login page after 2 seconds
            // echo '<meta http-equiv="refresh" content="2;url=logout.php">';
            
        } catch (Exception $e) {
            $msg = 'Error changing password: ' . $e->getMessage(); 
            $msg_type = 'error';
        }
    }
}



if (isset($_POST['blacklist_owner'])) {
    $uid = intval($_POST['owner_id']);
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_blacklisted TINYINT DEFAULT 0");
        $pdo->prepare("UPDATE users SET is_blacklisted=1 WHERE id=?")->execute([$uid]);
        $msg = 'Owner blacklisted.'; $msg_type = 'success';
    } catch(Exception $e) { $msg = 'Done.'; $msg_type = 'success'; }
}

if (isset($_POST['verify_owner'])) {
    $owner_id = intval($_POST['owner_id']);
    $action   = $_POST['verify_owner'];
    $comment  = trim($_POST['admin_comment'] ?? '');
    if ($action === 'approve') {
        $pdo->prepare("UPDATE owner_details SET verification_status='approved', verification_message=?, verified_at=NOW() WHERE user_id=?")->execute([$comment, $owner_id]);
        $pdo->prepare("UPDATE users SET is_verified_owner=1 WHERE id=?")->execute([$owner_id]);
        $pdo->prepare("UPDATE owner_verification_requests SET status='approved', admin_comment=?, reviewed_at=NOW() WHERE owner_id=? AND status='pending'")->execute([$comment, $owner_id]);
        $msg = 'Owner approved successfully!'; $msg_type = 'success';
        try { $pdo->prepare("INSERT INTO owner_notifications (owner_id, message) VALUES (?,?)")->execute([$owner_id, 'Congratulations! Your account has been verified. You can now add hostels.']); } catch(Exception $e){}
    } else {
        $rejectMsg = $comment ?: 'Your documents were rejected. Please submit valid documents.';
        $pdo->prepare("UPDATE owner_details SET verification_status='rejected', verification_message=? WHERE user_id=?")->execute([$rejectMsg, $owner_id]);
        $pdo->prepare("UPDATE users SET is_verified_owner=0 WHERE id=?")->execute([$owner_id]);
        $pdo->prepare("UPDATE owner_verification_requests SET status='rejected', admin_comment=?, reviewed_at=NOW() WHERE owner_id=? AND status='pending'")->execute([$comment, $owner_id]);
        $msg = 'Owner rejected.'; $msg_type = 'success';
        try { $pdo->prepare("INSERT INTO owner_notifications (owner_id, message) VALUES (?,?)")->execute([$owner_id, 'Your verification was rejected. Reason: ' . $rejectMsg]); } catch(Exception $e){}
    }
}

// ══════════════════════════════════════════════════════════
//  ENSURE COLUMNS & TABLES
// ══════════════════════════════════════════════════════════
try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT DEFAULT 1"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_blacklisted TINYINT DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT, action VARCHAR(255), detail TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS platform_settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(100) UNIQUE, setting_value TEXT, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_verified_owner TINYINT DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS cnic_image VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS hostel_proof_image VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS business_license VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verification_status ENUM('pending','approved','rejected') DEFAULT 'pending'"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verification_message TEXT DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS owner_notifications (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, message TEXT, is_read TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS owner_verification_requests (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, cnic_image VARCHAR(255), hostel_proof_image VARCHAR(255), business_license VARCHAR(255), status ENUM('pending','approved','rejected') DEFAULT 'pending', admin_comment TEXT, requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at TIMESTAMP NULL)"); } catch(Exception $e){}

// ══════════════════════════════════════════════════════════
//  FETCH ALL DATA
// ══════════════════════════════════════════════════════════

$total_students  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_owners    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn();
$total_hostels   = $pdo->query("SELECT COUNT(*) FROM hostels")->fetchColumn();
$pending_hostels = $pdo->query("SELECT COUNT(*) FROM hostels WHERE is_verified=0")->fetchColumn();
$verified_hostels= $pdo->query("SELECT COUNT(*) FROM hostels WHERE is_verified=1")->fetchColumn();
$total_complaints= $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='open'")->fetchColumn();
$total_payments  = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();
$total_bookings  = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$total_reviews   = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$verified_amount = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn();
$total_revenue_all = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();

// ── Owner Verifications ───────────────────────────────────
$pending_verifications = $pdo->query("
    SELECT od.*, u.full_name, u.email, u.phone, u.created_at
    FROM owner_details od
    JOIN users u ON u.id = od.user_id
    WHERE od.verification_status = 'pending'
    ORDER BY od.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
$pending_verif_count = count($pending_verifications);

$verified_owners = $pdo->query("
    SELECT od.*, u.full_name, u.email, u.phone
    FROM owner_details od
    JOIN users u ON u.id = od.user_id
    WHERE od.verification_status = 'approved'
    ORDER BY od.verified_at DESC LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

// ── Main data ─────────────────────────────────────────────
$hostels = $pdo->query("
    SELECT h.*,
           hi.image_url,
           u.id as owner_user_id,
           u.full_name as owner_name,
           u.email as owner_email,
           u.phone as owner_phone,
           u.created_at as owner_joined,
           COALESCE(u.is_verified_owner, 0) as owner_is_verified,
           od.cnic as owner_cnic,
           od.hostel_name as owner_hostel_name,
           od.verification_status as owner_verif_status,
           od.cnic_image as owner_cnic_image,
           od.hostel_proof_image as owner_hostel_proof
    FROM hostels h
    LEFT JOIN hostel_images hi ON hi.hostel_id=h.id AND hi.is_main=1
    LEFT JOIN users u ON u.id = h.owner_id
    LEFT JOIN owner_details od ON od.user_id = h.owner_id
    ORDER BY h.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$pending_list = $pdo->query("
    SELECT h.*,
           hi.image_url,
           u.id as owner_user_id,
           u.full_name as owner_name,
           u.email as owner_email,
           u.phone as owner_phone,
           u.created_at as owner_joined,
           COALESCE(u.is_verified_owner, 0) as owner_is_verified,
           od.cnic as owner_cnic,
           od.verification_status as owner_verif_status
    FROM hostels h
    LEFT JOIN hostel_images hi ON hi.hostel_id=h.id AND hi.is_main=1
    LEFT JOIN users u ON u.id = h.owner_id
    LEFT JOIN owner_details od ON od.user_id = h.owner_id
    WHERE h.is_verified=0
    ORDER BY h.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$students = $pdo->query("SELECT u.*, sd.university_name, COALESCE(u.is_active,1) as is_active FROM users u LEFT JOIN student_details sd ON sd.user_id=u.id WHERE u.role='student' ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$owners   = $pdo->query("SELECT u.*, od.cnic, od.hostel_name as owner_hostel, COALESCE(u.is_active,1) as is_active, COALESCE(u.is_blacklisted,0) as is_blacklisted FROM users u LEFT JOIN owner_details od ON od.user_id=u.id WHERE u.role='owner' ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$reviews = $pdo->query("SELECT r.*, u.full_name, h.name as hostel_name FROM reviews r LEFT JOIN users u ON u.id=r.student_id LEFT JOIN hostels h ON h.id=r.hostel_id ORDER BY r.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$complaints = $pdo->query("SELECT c.*, u.full_name as student_name, h.name as hostel_name FROM complaints c LEFT JOIN users u ON u.id=c.student_id LEFT JOIN hostels h ON h.id=c.hostel_id ORDER BY c.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$payments = $pdo->query("SELECT p.*, u.full_name as student_name, h.name as hostel_name FROM payments p LEFT JOIN users u ON u.id=p.student_id LEFT JOIN bookings b ON b.id=p.booking_id LEFT JOIN hostels h ON h.id=b.hostel_id ORDER BY p.paid_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$bookings = $pdo->query("SELECT b.*, u.full_name as student_name, h.name as hostel_name FROM bookings b LEFT JOIN users u ON u.id=b.student_id LEFT JOIN hostels h ON h.id=b.hostel_id ORDER BY b.id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$safety = $pdo->query("SELECT * FROM area_safety ORDER BY safety_score DESC")->fetchAll(PDO::FETCH_ASSOC);

// ── Analytics Data ────────────────────────────────────────
$area_stats   = $pdo->query("SELECT area, COUNT(*) as count FROM hostels GROUP BY area ORDER BY count DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
$price_stats  = $pdo->query("SELECT area, AVG(min_price) as avg_price FROM hostels GROUP BY area ORDER BY avg_price DESC")->fetchAll(PDO::FETCH_ASSOC);
$monthly_pay  = $pdo->query("SELECT DATE_FORMAT(paid_at,'%b') as month, SUM(amount) as total FROM payments WHERE status='success' GROUP BY DATE_FORMAT(paid_at,'%Y-%m') ORDER BY paid_at ASC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
$booking_status_data = $pdo->query("SELECT status, COUNT(*) as cnt FROM bookings GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$rating_dist = $pdo->query("SELECT rating, COUNT(*) as cnt FROM reviews GROUP BY rating ORDER BY rating ASC")->fetchAll(PDO::FETCH_ASSOC);
$complaint_status_data = $pdo->query("SELECT status, COUNT(*) as cnt FROM complaints GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$payment_methods = $pdo->query("SELECT payment_method, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM payments GROUP BY payment_method")->fetchAll(PDO::FETCH_ASSOC);
$payment_status_data = $pdo->query("SELECT status, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM payments GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$top_hostels = $pdo->query("SELECT name, rating, reviews_count, area, min_price FROM hostels WHERE rating > 0 ORDER BY rating DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$monthly_bookings = $pdo->query("SELECT DATE_FORMAT(created_at,'%b') as month, COUNT(*) as total FROM bookings GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY created_at ASC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
try { $monthly_users = $pdo->query("SELECT DATE_FORMAT(created_at,'%b') as month, role, COUNT(*) as total FROM users GROUP BY DATE_FORMAT(created_at,'%Y-%m'), role ORDER BY created_at ASC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){ $monthly_users = []; }
try { $gender_hostels = $pdo->query("SELECT COALESCE(gender_allowed,'both') as gender_allowed, COUNT(*) as cnt FROM hostels GROUP BY gender_allowed")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){ $gender_hostels = []; }
try { $room_types = $pdo->query("SELECT room_type, category, COUNT(*) as cnt, AVG(price_night) as avg_price FROM rooms GROUP BY room_type, category")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){ $room_types = []; }
$avg_rating = $pdo->query("SELECT COALESCE(AVG(rating),0) FROM hostels WHERE rating > 0")->fetchColumn();
$most_booked = $pdo->query("SELECT h.name, h.area, COUNT(b.id) as bookings, h.rating FROM bookings b JOIN hostels h ON h.id=b.hostel_id GROUP BY b.hostel_id ORDER BY bookings DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$safety_avg = $pdo->query("SELECT COALESCE(AVG(safety_score),0) as avg_score, COUNT(*) as total_areas FROM area_safety")->fetch(PDO::FETCH_ASSOC);
try { $facility_popular = $pdo->query("SELECT facility_name, COUNT(*) as cnt FROM hostel_facilities GROUP BY facility_name ORDER BY cnt DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e){ $facility_popular = []; }

// ── Admin logs & Settings ─────────────────────────────────
$logs = $pdo->query("SELECT * FROM admin_logs ORDER BY created_at DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
$settings_rows = $pdo->query("SELECT setting_key, setting_value FROM platform_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$plat_name   = $settings_rows['platform_name']  ?? 'HostelHunt';
$plat_curr   = $settings_rows['currency']        ?? 'PKR (Rs.)';
$plat_email  = $settings_rows['contact_email']   ?? $admin['email'];
$plat_pp     = $settings_rows['per_page']         ?? '20';

// ── Map hostels ───────────────────────────────────────────
$map_hostels = $pdo->query("SELECT id, name, area, min_price, is_verified, rating, latitude, longitude FROM hostels WHERE latitude != 0 AND longitude != 0 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
if (empty($map_hostels)) {
    $map_hostels = $pdo->query("SELECT id, name, area, min_price, is_verified, rating, COALESCE(latitude,0) as latitude, COALESCE(longitude,0) as longitude FROM hostels ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
}

function sc($s) {
    return match($s) {
        'confirmed','success','resolved','active' => '#22c55e',
        'pending','open'                          => '#f59e0b',
        'cancelled','failed','rejected'           => '#ef4444',
        'in-progress'                             => '#8b5cf6',
        default                                   => '#94a3b8',
    };
}

$ratingMap = [];
for($i=1;$i<=5;$i++) $ratingMap[$i] = 0;
foreach($rating_dist as $rd) $ratingMap[$rd['rating']] = $rd['cnt'];
$totalRatingCount = array_sum($ratingMap) ?: 1;

$bsMap = ['pending'=>0,'confirmed'=>0,'cancelled'=>0,'completed'=>0];
foreach($booking_status_data as $bs) $bsMap[$bs['status']] = $bs['cnt'];
$totalBookings2 = array_sum($bsMap) ?: 1;

$csMap = ['open'=>0,'in-progress'=>0,'resolved'=>0];
foreach($complaint_status_data as $cs) $csMap[$cs['status']] = $cs['cnt'];
$totalComplaints2 = array_sum($csMap) ?: 1;

$psMap = ['success'=>0,'pending'=>0,'failed'=>0];
$psAmtMap = ['success'=>0,'pending'=>0,'failed'=>0];
foreach($payment_status_data as $ps) { $psMap[$ps['status']] = $ps['cnt']; $psAmtMap[$ps['status']] = $ps['total']; }
$totalPay2 = array_sum($psMap) ?: 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="responsive.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HostelHunt — Admin Control Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
:root {
    --sidebar-bg:#0f1535;--sidebar-w:230px;
    --accent-cyan:#00c2e0;--accent-blue:#4e8bff;--accent-green:#22c55e;
    --accent-amber:#f59e0b;--accent-purple:#8b5cf6;--accent-coral:#f87171;
    --accent-red:#ef4444;--accent-orange:#fb923c;
    --bg-page:#f5f6fa;--bg-card:#ffffff;
    --ink:#1a1f36;--ink-60:#6b7694;--ink-30:#b0b8d3;
    --border:#e8ebf5;--nav-text:rgba(255,255,255,0.45);
    --nav-active:#ffffff;--nav-hover:rgba(255,255,255,0.08);
    --nav-active-bg:rgba(78,139,255,0.18);
    --radius:14px;--radius-sm:9px;
    --font:'DM Sans',sans-serif;--font-serif:'DM Serif Display',serif;
    --shadow-card:0 1px 3px rgba(26,31,54,0.06),0 4px 16px rgba(26,31,54,0.04);
    --shadow-lg:0 8px 32px rgba(26,31,54,0.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:var(--font);background:var(--bg-page);color:var(--ink);min-height:100vh;overflow-x:hidden;}
a{color:inherit;text-decoration:none;}

/* SIDEBAR */
.sidebar{width:var(--sidebar-w);background:var(--sidebar-bg);position:fixed;top:0;left:0;height:100vh;z-index:200;overflow-y:auto;overflow-x:hidden;display:flex;flex-direction:column;border-right:1px solid rgba(255,255,255,0.05);transition:transform .3s;}
.sidebar::-webkit-scrollbar{width:0;}
.sidebar-logo{padding:18px 16px;border-bottom:1px solid rgba(255,255,255,0.06);display:flex;align-items:center;gap:10px;}
.logo-icon{width:36px;height:36px;border-radius:9px;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:700;color:#fff;font-family:var(--font-serif);flex-shrink:0;}
.logo-text{font-size:14px;font-weight:700;color:#fff;line-height:1.2;}
.logo-sub{font-size:10px;color:var(--accent-cyan);font-weight:500;letter-spacing:.5px;}
.nav-section{padding:10px 10px 0;}
.nav-label{font-size:9.5px;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,0.2);padding:10px 8px 5px;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:all .18s;margin-bottom:1px;font-size:12.5px;color:var(--nav-text);font-weight:500;border:none;background:none;width:100%;text-align:left;font-family:var(--font);position:relative;}
.nav-item:hover{background:var(--nav-hover);color:rgba(255,255,255,0.75);}
.nav-item.active{background:var(--nav-active-bg);color:var(--nav-active);}
.nav-item.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--accent-cyan);border-radius:0 3px 3px 0;}
.nav-icon-wrap{width:26px;height:26px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0;background:rgba(255,255,255,0.06);color:rgba(255,255,255,0.5);line-height:1;}
.nav-item.active .nav-icon-wrap{background:rgba(78,139,255,0.28);color:#fff;}
.nav-item:hover .nav-icon-wrap{background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.8);}
.nav-badge{margin-left:auto;background:var(--accent-red);color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:10px;min-width:16px;text-align:center;}
.nav-badge.amber{background:var(--accent-amber);}
.sidebar-footer{margin-top:auto;padding:14px 10px;border-top:1px solid rgba(255,255,255,0.05);}
.admin-row{display:flex;align-items:center;gap:9px;padding:8px 10px;background:rgba(255,255,255,0.04);border-radius:8px;margin-bottom:10px;}
.admin-av{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:13px;color:#fff;font-family:var(--font-serif);flex-shrink:0;}
.admin-name{font-size:12px;font-weight:600;color:#fff;}
.admin-role{font-size:10px;color:var(--accent-amber);font-weight:500;}
.logout-btn{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:8px;background:rgba(239,68,68,0.08);color:#f87171;border:1px solid rgba(239,68,68,0.15);cursor:pointer;font-size:12.5px;font-weight:600;width:100%;font-family:var(--font);}
.logout-btn:hover{background:rgba(239,68,68,0.16);}

/* LAYOUT */
.layout{display:flex;min-height:100vh;}
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;}
.topbar{padding:13px 26px;background:#fff;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.page-title{font-family:var(--font-serif);font-size:19px;color:var(--ink);}
.page-sub{font-size:11.5px;color:var(--ink-60);margin-top:1px;}
.topbar-right{display:flex;align-items:center;gap:12px;}
.topbar-pill{font-size:11.5px;color:var(--ink-60);background:var(--bg-page);padding:5px 11px;border-radius:6px;border:1px solid var(--border);}
.content{padding:22px 26px;flex:1;}
.panel{display:none;}
.panel.active{display:block;animation:fadeUp .25s ease;}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}

/* STATS */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stats-row-2{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stat-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px;box-shadow:var(--shadow-card);transition:transform .2s;}
.stat-card:hover{transform:translateY(-2px);}
.stat-label{font-size:11.5px;color:var(--ink-60);font-weight:500;margin-bottom:5px;}
.stat-num{font-size:24px;font-weight:700;color:var(--ink);font-family:var(--font-serif);line-height:1;}
.stat-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.stat-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:16px;}
.si-blue{background:#eff6ff;}.si-green{background:#dcfce7;}.si-amber{background:#fef9c3;}.si-red{background:#fee2e2;}.si-purple{background:#f3e8ff;}.si-cyan{background:#cffafe;}.si-orange{background:#fff7ed;}.si-pink{background:#fdf2f8;}

/* CARDS */
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px 22px;box-shadow:var(--shadow-card);margin-bottom:18px;}
.card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.card-title{font-family:var(--font-serif);font-size:15px;color:var(--ink);display:flex;align-items:center;gap:7px;}
.card-icon{width:28px;height:28px;border-radius:7px;background:var(--bg-page);display:flex;align-items:center;justify-content:center;font-size:13px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;}
.grid-4{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;}

/* TABLE */
.data-table{width:100%;border-collapse:collapse;font-size:12.5px;}
.data-table th{background:var(--bg-page);color:var(--ink-60);font-size:10px;text-transform:uppercase;letter-spacing:1px;padding:9px 13px;text-align:left;font-weight:600;border-bottom:1px solid var(--border);}
.data-table td{padding:11px 13px;border-bottom:1px solid var(--border);color:var(--ink);vertical-align:middle;}
.data-table tr:last-child td{border-bottom:none;}
.data-table tr:hover td{background:#fafbff;}
.badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:10.5px;font-weight:600;text-transform:capitalize;}

/* FORMS */
.form-group{display:flex;flex-direction:column;gap:5px;margin-bottom:13px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.form-label{font-size:10.5px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.7px;}
.form-control{background:var(--bg-page);border:1.5px solid var(--border);border-radius:var(--radius-sm);color:var(--ink);padding:8px 12px;font-size:13px;font-family:var(--font);outline:none;transition:border-color .18s;width:100%;}
.form-control:focus{border-color:var(--accent-blue);background:#fff;}
textarea.form-control{min-height:80px;resize:vertical;}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:var(--radius-sm);font-family:var(--font);font-size:12.5px;font-weight:600;cursor:pointer;border:none;transition:all .18s;}
.btn-primary{background:var(--accent-blue);color:#fff;}
.btn-primary:hover{background:#3a7ef5;}
.btn-success{background:var(--accent-green);color:#fff;}
.btn-success:hover{background:#16a34a;}
.btn-danger{background:var(--accent-red);color:#fff;}
.btn-danger:hover{background:#dc2626;}
.btn-amber{background:var(--accent-amber);color:#fff;}
.btn-amber:hover{background:#d97706;}
.btn-outline{background:transparent;border:1.5px solid var(--border);color:var(--ink-60);}
.btn-outline:hover{border-color:var(--accent-blue);color:var(--accent-blue);}
.btn-sm{padding:5px 12px;font-size:11.5px;}
.btn-xs{padding:3px 9px;font-size:11px;}
.btn-full{width:100%;justify-content:center;}

/* ALERTS */
.alert{padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:12.5px;display:flex;align-items:center;gap:8px;font-weight:500;}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#16a34a;}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;}
.alert-info{background:#eff6ff;border:1px solid #dbeafe;color:#1d4ed8;}
.alert-warning{background:#fffbeb;border:1px solid #fef3c7;color:#92400e;}

/* EMPTY */
.empty-state{text-align:center;padding:40px 20px;}
.empty-icon{font-size:40px;margin-bottom:10px;opacity:.4;}
.empty-text{font-size:13px;color:var(--ink-60);}

/* HOSTEL CARDS */
.hostel-grid-admin{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;}

/* VERIFY CARD */
.verify-card{background:var(--bg-card);border:2px solid var(--accent-amber);border-radius:var(--radius);padding:16px;margin-bottom:14px;box-shadow:var(--shadow-card);cursor:pointer;transition:all .2s;}
.verify-card:hover{transform:translateY(-3px);box-shadow:0 8px 28px rgba(245,158,11,.18);border-color:#f59e0b;}

/* Owner info badge on cards */
.owner-mini-badge{display:flex;align-items:center;gap:8px;padding:8px 10px;background:#f5f6fa;border-radius:8px;border:1px solid var(--border);margin-top:10px;margin-bottom:10px;}
.owner-mini-av{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;font-weight:700;flex-shrink:0;}
.owner-mini-name{font-size:12px;font-weight:600;color:var(--ink);}
.owner-mini-sub{font-size:10.5px;color:var(--ink-60);}
.click-hint{display:flex;align-items:center;gap:5px;font-size:10.5px;color:var(--accent-blue);font-weight:600;margin-bottom:10px;opacity:.7;}

/* SAFETY CARDS */
.safety-card-a{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:16px;box-shadow:var(--shadow-card);}
.safety-bar{height:5px;background:var(--border);border-radius:3px;overflow:hidden;margin-bottom:10px;}
.safety-fill{height:100%;border-radius:3px;}
.s-green{background:var(--accent-green);}.s-blue{background:var(--accent-blue);}.s-amber{background:var(--accent-amber);}

/* CHART BARS */
.bar-wrap{display:flex;align-items:flex-end;gap:8px;height:140px;padding-bottom:24px;position:relative;border-bottom:1px solid var(--border);}
.bar-col{display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;}
.bar-inner{width:100%;border-radius:6px 6px 0 0;transition:height .6s ease;min-width:24px;}

/* HOSTEL DETAIL MODAL */
.hd-overlay{display:none;position:fixed;inset:0;background:rgba(15,21,53,.65);z-index:400;backdrop-filter:blur(4px);}
.hd-overlay.open{display:flex;align-items:flex-start;justify-content:center;padding:20px;overflow-y:auto;}
.hd-modal{background:#fff;border-radius:20px;width:100%;max-width:780px;overflow:hidden;box-shadow:0 24px 80px rgba(15,21,53,.3);animation:slideUp .3s cubic-bezier(.34,1.56,.64,1);}
@keyframes slideUp{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}

.hd-hero{background:linear-gradient(135deg,#0b1437 0%,#0f2060 50%,#071a4a 100%);padding:24px 26px 20px;position:relative;overflow:hidden;}
.hd-hero::before{content:'';position:absolute;top:-40px;right:-40px;width:180px;height:180px;border-radius:50%;background:radial-gradient(circle,rgba(0,194,224,.15),transparent 70%);}
.hd-hero-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.hd-back-btn{display:flex;align-items:center;gap:7px;padding:7px 14px;border-radius:8px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:rgba(255,255,255,.8);font-size:13px;font-weight:600;cursor:pointer;font-family:var(--font);transition:all .18s;}
.hd-back-btn:hover{background:rgba(255,255,255,.15);color:#fff;}
.hd-hostel-img{width:72px;height:72px;border-radius:14px;border:3px solid rgba(255,255,255,.15);overflow:hidden;display:flex;align-items:center;justify-content:center;font-size:32px;background:#1a2560;flex-shrink:0;}
.hd-hostel-img img{width:100%;height:100%;object-fit:cover;}
.hd-main-info{flex:1;}
.hd-hostel-title{font-family:var(--font-serif);font-size:22px;color:#fff;margin-bottom:4px;}
.hd-hostel-area{font-size:13px;color:rgba(255,255,255,.55);margin-bottom:10px;}
.hd-badges{display:flex;gap:8px;flex-wrap:wrap;}
.hd-badge{padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:700;}

.hd-body{padding:24px 26px;}
.hd-section-title{font-size:10.5px;text-transform:uppercase;letter-spacing:1.2px;font-weight:700;color:var(--ink-30);margin-bottom:12px;display:flex;align-items:center;gap:8px;}
.hd-section-title::after{content:'';flex:1;height:1px;background:var(--border);}

.hd-owner-card{background:linear-gradient(135deg,#f8f6ff,#eff6ff);border:1px solid #ddd6fe;border-radius:14px;padding:18px 20px;margin-bottom:20px;display:flex;gap:16px;align-items:flex-start;}
.hd-owner-av{width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;font-family:var(--font-serif);flex-shrink:0;font-weight:700;}
.hd-owner-name{font-size:16px;font-weight:700;color:var(--ink);margin-bottom:3px;}
.hd-owner-meta{display:flex;flex-direction:column;gap:4px;}
.hd-owner-row{display:flex;align-items:center;gap:7px;font-size:12.5px;color:var(--ink-60);}
.hd-owner-row strong{color:var(--ink);}
.hd-no-owner{background:#fef9c3;border:1px solid #fde68a;border-radius:10px;padding:14px 16px;font-size:13px;color:#92400e;display:flex;align-items:center;gap:10px;margin-bottom:20px;}

.hd-stats-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:20px;}
.hd-stat-item{background:var(--bg-page);border-radius:10px;padding:13px 14px;border:1px solid var(--border);}
.hd-stat-lbl{font-size:10.5px;color:var(--ink-60);font-weight:500;margin-bottom:4px;}
.hd-stat-val{font-size:18px;font-weight:700;font-family:var(--font-serif);color:var(--ink);}

.hd-actions{display:flex;gap:10px;flex-wrap:wrap;padding:16px 26px;background:var(--bg-page);border-top:1px solid var(--border);}

/* ANALYTICS */
.analytics-hero{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.analytics-card{background:var(--bg-card);border-radius:var(--radius);padding:18px 20px;box-shadow:var(--shadow-card);border:1px solid var(--border);position:relative;overflow:hidden;}
.analytics-card::before{content:'';position:absolute;top:-20px;right:-20px;width:80px;height:80px;border-radius:50%;opacity:.08;}
.ac-blue::before{background:var(--accent-blue);}
.ac-green::before{background:var(--accent-green);}
.ac-amber::before{background:var(--accent-amber);}
.ac-purple::before{background:var(--accent-purple);}
.ac-num{font-family:var(--font-serif);font-size:28px;font-weight:700;line-height:1;}
.ac-label{font-size:11.5px;color:var(--ink-60);font-weight:500;margin-top:3px;}
.ac-sub{font-size:11px;margin-top:8px;font-weight:600;}

.donut-wrap{display:flex;flex-direction:column;align-items:center;gap:14px;}
.donut-svg{transform:rotate(-90deg);}
.donut-center{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;}
.donut-container{position:relative;width:130px;height:130px;flex-shrink:0;}

.prog-bar-wrap{display:flex;flex-direction:column;gap:10px;}
.prog-row{display:flex;flex-direction:column;gap:4px;}
.prog-label-row{display:flex;justify-content:space-between;font-size:12px;}
.prog-track{height:8px;background:var(--border);border-radius:4px;overflow:hidden;}
.prog-fill{height:100%;border-radius:4px;transition:width .8s cubic-bezier(.34,1.56,.64,1);}

.star-row{display:flex;align-items:center;gap:8px;margin-bottom:6px;}
.star-label{font-size:12px;width:40px;color:var(--ink-60);flex-shrink:0;}
.star-track{flex:1;height:10px;background:var(--border);border-radius:5px;overflow:hidden;}
.star-fill{height:100%;border-radius:5px;background:linear-gradient(90deg,#fbbf24,#f59e0b);}
.star-count{font-size:12px;width:35px;text-align:right;font-weight:600;color:var(--ink);}

.lb-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);}
.lb-row:last-child{border-bottom:none;}
.lb-rank{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.lb-r1{background:#fef9c3;color:#a16207;}
.lb-r2{background:#f1f5f9;color:#64748b;}
.lb-r3{background:#fff7ed;color:#c2410c;}
.lb-rn{background:var(--bg-page);color:var(--ink-60);}
.lb-info{flex:1;}
.lb-name{font-weight:600;font-size:13px;}
.lb-sub{font-size:11px;color:var(--ink-60);}
.lb-val{font-size:13px;font-weight:700;font-family:var(--font-serif);}

.method-pill{display:flex;align-items:center;gap:10px;padding:10px 13px;background:var(--bg-page);border-radius:9px;border:1px solid var(--border);margin-bottom:8px;}
.method-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}

/* MAP */
.map-section-hero{background:linear-gradient(135deg,#0b1437 0%,#0f2060 40%,#071a4a 100%);border-radius:var(--radius);padding:24px 26px;margin-bottom:18px;border:1px solid rgba(78,139,255,0.25);position:relative;overflow:hidden;}
.map-section-hero::before{content:'';position:absolute;top:-60px;right:-60px;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(0,194,224,0.12),transparent 70%);}
.map-section-hero::after{content:'';position:absolute;bottom:-40px;left:60px;width:160px;height:160px;border-radius:50%;background:radial-gradient(circle,rgba(78,139,255,0.1),transparent 70%);}
.map-hero-title{font-family:var(--font-serif);font-size:20px;color:#fff;margin-bottom:5px;position:relative;z-index:1;}
.map-hero-sub{font-size:12.5px;color:rgba(255,255,255,0.5);margin-bottom:20px;position:relative;z-index:1;line-height:1.6;}
.map-stats-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;position:relative;z-index:1;}
.map-stat-pill{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:10px;padding:12px 14px;backdrop-filter:blur(10px);}
.map-stat-num{font-family:var(--font-serif);font-size:22px;font-weight:700;color:#fff;line-height:1;}
.map-stat-lbl{font-size:10.5px;color:rgba(255,255,255,0.45);margin-top:3px;font-weight:500;}
.map-btn-strip{display:flex;gap:10px;position:relative;z-index:1;}
.map-btn-primary{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;border-radius:9px;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));color:#fff;font-size:13px;font-weight:600;cursor:pointer;border:none;font-family:var(--font);transition:all .2s;box-shadow:0 4px 14px rgba(78,139,255,0.35);}
.map-btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(78,139,255,0.45);}
.map-btn-secondary{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border-radius:9px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:rgba(255,255,255,0.7);font-size:13px;font-weight:600;cursor:pointer;font-family:var(--font);transition:all .2s;}
.map-btn-secondary:hover{background:rgba(255,255,255,0.14);color:#fff;}
.map-status-bar{display:flex;align-items:center;gap:8px;margin-top:14px;position:relative;z-index:1;}
.map-status-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
.map-status-text{font-size:12px;color:rgba(255,255,255,0.4);}
.map-viewport{border-radius:14px;overflow:hidden;border:1px solid rgba(78,139,255,0.2);background:#0b1437;position:relative;min-height:460px;}
.map-placeholder-inner{height:460px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:linear-gradient(135deg,#0b1437,#0f2060);}
.map-placeholder-icon{width:72px;height:72px;border-radius:50%;background:rgba(78,139,255,0.12);border:1px solid rgba(78,139,255,0.2);display:flex;align-items:center;justify-content:center;}
.legend-dot-item{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--ink-60);}
.legend-circle{width:12px;height:12px;border-radius:50%;flex-shrink:0;}
.coords-card{background:linear-gradient(135deg,#f0f7ff,#eff6ff);border-radius:12px;border:1px solid #dbeafe;padding:16px;margin-top:16px;}
.coords-card-title{font-size:12px;font-weight:700;color:var(--accent-blue);margin-bottom:10px;display:flex;align-items:center;gap:6px;}
.log-item{padding:10px 14px;border-left:3px solid var(--accent-blue);background:var(--bg-page);border-radius:0 8px 8px 0;margin-bottom:8px;}
.log-time{font-size:10.5px;color:var(--ink-30);margin-top:3px;}
.tab-btns{display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--border);padding-bottom:12px;}
.tab-btn{padding:6px 16px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;border:1.5px solid var(--border);background:transparent;color:var(--ink-60);font-family:var(--font);}
.tab-btn.active{background:var(--accent-blue);color:#fff;border-color:var(--accent-blue);}
.overlay{display:none;position:fixed;inset:0;background:rgba(15,21,53,.5);z-index:90;backdrop-filter:blur(2px);}
.overlay.show{display:block;}
.modal{display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:var(--radius);padding:26px;width:90%;max-width:500px;z-index:300;box-shadow:var(--shadow-lg);max-height:90vh;overflow-y:auto;}
.modal.open{display:block;}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
.modal-title{font-family:var(--font-serif);font-size:17px;}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:var(--ink-60);}

.row-clickable{cursor:pointer;}
.row-clickable:hover td{background:#f0f6ff !important;}

/* --- Modern Edit Button Styling --- */
.btn-edit {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
    border: 1px solid rgba(59, 130, 246, 0.2);
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn-edit:hover {
    background: #3b82f6;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    transform: translateY(-1px);
}
.btn-delete {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.2);
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.85rem;
    transition: all 0.3s ease;
}
.btn-delete:hover {
    background: #ef4444;
    color: white;
}

/* ── Role badge in edit modal ── */
.role-badge-student { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
.role-badge-owner   { background:#f3e8ff; color:#7c3aed; border:1px solid #ddd6fe; }

@media(max-width:1000px){
    .sidebar{transform:translateX(-100%);}
    .sidebar.open{transform:translateX(0);}
    .main{margin-left:0;}
    .stats-row,.stats-row-2,.analytics-hero,.map-stats-strip,.grid-4{grid-template-columns:repeat(2,1fr);}
    .hostel-grid-admin,.grid-3{grid-template-columns:repeat(2,1fr);}
    .hd-stats-grid{grid-template-columns:repeat(2,1fr);}
}
@media(max-width:640px){
    .content{padding:14px;}
    .stats-row,.stats-row-2,.analytics-hero{grid-template-columns:1fr 1fr;}
    .map-stats-strip{grid-template-columns:1fr 1fr;}
    .grid-2,.hostel-grid-admin{grid-template-columns:1fr;}
    .form-row{grid-template-columns:1fr;}
    .map-btn-strip{flex-direction:column;}
    .hd-stats-grid{grid-template-columns:1fr 1fr;}
    .hd-owner-card{flex-direction:column;}
    .hd-actions{flex-direction:column;}
}
</style>
</head>
<body>
<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">H</div>
        <div>
            <div class="logo-text">HostelHunt</div>
            <div class="logo-sub">Admin Panel</div>
        </div>
    </div>

    <nav class="nav-section">
        <div class="nav-label">Main</div>
        <button class="nav-item active" onclick="showPanel('overview',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
            Dashboard Overview
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Hostel Control</div>
        <button class="nav-item" onclick="showPanel('verify',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg></span>
            Listing Verification
            <?php if ($pending_hostels > 0): ?><span class="nav-badge"><?= $pending_hostels ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('hostels',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1V9.5z"/><path d="M9 21V12h6v9"/></svg></span>
            Hostel Management
        </button>
        <button class="nav-item" onclick="showPanel('map',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg></span>
            Map &amp; Locations
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Owner Control</div>
        <button class="nav-item" onclick="showPanel('owner_verifications',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></span>
            Owner Verifications
            <?php if ($pending_verif_count > 0): ?><span class="nav-badge"><?= $pending_verif_count ?></span><?php endif; ?>
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Users</div>
        <button class="nav-item" onclick="showPanel('users',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></span>
            User Management
            <?php if (count($students)+count($owners)>0): ?><span class="nav-badge amber"><?= count($students)+count($owners) ?></span><?php endif; ?>
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Monitoring</div>
        <button class="nav-item" onclick="showPanel('reviews',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
            Reviews &amp; Ratings
            <?php if (count($reviews)>0): ?><span class="nav-badge amber"><?= count($reviews) ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('complaints',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="12" y2="17"/></svg></span>
            Complaints
            <?php if ($total_complaints>0): ?><span class="nav-badge"><?= $total_complaints ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('payments',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></span>
            Payments
            <?php if ($total_payments>0): ?><span class="nav-badge"><?= $total_payments ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('bookings',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
            Visit Bookings
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Analytics &amp; Safety</div>
        <button class="nav-item" onclick="showPanel('safety',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
            Safety Scores
        </button>
        <button class="nav-item" onclick="showPanel('analytics',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></span>
            Reports &amp; Analytics
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">System</div>
        <button class="nav-item" onclick="showPanel('notifications',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg></span>
            Notifications
        </button>
        <button class="nav-item" onclick="showPanel('settings',this)">
            <span class="nav-icon-wrap"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg></span>
            Settings
        </button>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php"><button class="logout-btn">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Logout
        </button></a>
    </div>
</aside>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
<div class="overlay" id="modalOverlay"></div>

<!-- ══ HOSTEL DETAIL MODAL ══ -->
<div class="hd-overlay" id="hostelDetailOverlay" onclick="closeHostelDetail(event)">
    <div class="hd-modal" onclick="event.stopPropagation()">
        <div class="hd-hero">
            <div class="hd-hero-top">
                <button class="hd-back-btn" onclick="closeHostelDetail()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                    Back
                </button>
                <div id="hd-status-badge"></div>
            </div>
            <div style="display:flex;gap:16px;align-items:flex-start;">
                <div class="hd-hostel-img" id="hd-img">🏠</div>
                <div class="hd-main-info">
                    <div class="hd-hostel-title" id="hd-name">—</div>
                    <div class="hd-hostel-area" id="hd-area">—</div>
                    <div class="hd-badges" id="hd-badges"></div>
                </div>
            </div>
        </div>
        <div class="hd-body">
            <div class="hd-stats-grid" id="hd-stats-grid"></div>
            <div class="hd-section-title">Owner Information</div>
            <div id="hd-owner-section"></div>
            <div class="hd-section-title" style="margin-top:20px;">Hostel Details</div>
            <div id="hd-details-section" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;"></div>
        </div>
        <div class="hd-actions" id="hd-actions"></div>
    </div>
</div>

<!-- Add Hostel Modal -->
<div class="modal" id="addHostelModal">
    <div class="modal-head">
        <div class="modal-title">Add New Hostel</div>
        <button class="modal-close" onclick="closeModal('addHostelModal')">&#10005;</button>
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group"><label class="form-label">Hostel Name *</label><input type="text" name="h_name" class="form-control" required placeholder="e.g. Al-Noor Hostel"></div>
            <div class="form-group"><label class="form-label">Area *</label><input type="text" name="h_area" class="form-control" required placeholder="e.g. Gulshan-e-Iqbal"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label class="form-label">Min Price (Rs) *</label><input type="number" name="h_price" class="form-control" required placeholder="e.g. 5000"></div>
            <div class="form-group"><label class="form-label">Gender Allowed</label><select name="h_gender" class="form-control"><option value="both">Both</option><option value="male">Male Only</option><option value="female">Female Only</option></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label class="form-label">Latitude (for map)</label><input type="text" name="h_lat" class="form-control" id="addHlat" placeholder="e.g. 24.8607"></div>
            <div class="form-group"><label class="form-label">Longitude (for map)</label><input type="text" name="h_lng" class="form-control" id="addHlng" placeholder="e.g. 67.0011"></div>
        </div>
        <div style="background:#eff6ff;border-radius:8px;padding:10px 12px;margin-bottom:12px;font-size:12px;color:#1d4ed8;"><strong>Tip:</strong> Click on the map to automatically fill latitude and longitude.</div>
        <button name="add_hostel" class="btn btn-primary btn-full">Add Hostel</button>
    </form>
</div>

<!-- Edit Hostel Modal -->
<div class="modal" id="editHostelModal">
    <div class="modal-head">
        <div class="modal-title">Edit Hostel</div>
        <button class="modal-close" onclick="closeModal('editHostelModal')">&#10005;</button>
    </div>
    <form method="POST">
        <input type="hidden" name="hostel_id" id="editHid">
        <div class="form-row">
            <div class="form-group"><label class="form-label">Hostel Name *</label><input type="text" name="h_name" id="editHname" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Area *</label><input type="text" name="h_area" id="editHarea" class="form-control" required></div>
        </div>
        <div class="form-group"><label class="form-label">Min Price (Rs) *</label><input type="number" name="h_price" id="editHprice" class="form-control" required></div>
        <div class="form-row">
            <div class="form-group"><label class="form-label">Latitude</label><input type="text" name="h_lat" id="editHlat" class="form-control" placeholder="e.g. 24.8607"></div>
            <div class="form-group"><label class="form-label">Longitude</label><input type="text" name="h_lng" id="editHlng" class="form-control" placeholder="e.g. 67.0011"></div>
        </div>
        <button type="submit" name="update_hostel" class="btn btn-primary btn-full">Update Hostel</button>
    </form>
</div>

<!-- Edit Coords Modal -->
<div class="modal" id="editCoordsModal">
    <div class="modal-head">
        <div class="modal-title">📍 Edit Coordinates</div>
        <button class="modal-close" onclick="closeModal('editCoordsModal')">&#10005;</button>
    </div>
    <form method="POST">
        <input type="hidden" name="hostel_id" id="coordsHid">
        <div style="background:linear-gradient(135deg,#0b1437,#0f2060);border-radius:10px;padding:14px 16px;margin-bottom:14px;">
            <div style="font-size:12px;color:rgba(255,255,255,0.8);font-weight:600;" id="coordsHostelName">Hostel Name</div>
            <div style="font-size:11px;color:rgba(255,255,255,0.45);margin-top:2px;" id="coordsHostelArea">Area</div>
        </div>
        <div class="alert alert-info" style="margin-bottom:12px;">💡 Open the Map panel, click anywhere on the map, then come back — coordinates auto-fill below.</div>
        <div class="form-row">
            <div class="form-group"><label class="form-label">Latitude *</label><input type="text" name="h_lat" id="coordsLat" class="form-control" required placeholder="e.g. 24.8607"></div>
            <div class="form-group"><label class="form-label">Longitude *</label><input type="text" name="h_lng" id="coordsLng" class="form-control" required placeholder="e.g. 67.0011"></div>
        </div>
        <div style="display:flex;gap:10px">
            <button type="submit" name="update_coords" class="btn btn-primary btn-full">Save Coordinates</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('editCoordsModal')">Cancel</button>
        </div>
    </form>
</div>

<!-- Add User Modal -->
<div class="modal" id="addUserModal">
    <div class="modal-head">
        <div class="modal-title">Add New User</div>
        <button class="modal-close" onclick="closeModal('addUserModal')">&#10005;</button>
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="u_name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Email *</label><input type="email" name="u_email" class="form-control" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="u_phone" class="form-control"></div>
            <div class="form-group"><label class="form-label">Role *</label><select name="u_role" class="form-control" required><option value="student">Student</option><option value="owner">Owner</option></select></div>
        </div>
        <div class="form-group"><label class="form-label">Password *</label><input type="password" name="u_pass" class="form-control" required></div>
        <button name="add_user" class="btn btn-primary btn-full">Add User</button>
    </form>
</div>

<!-- ══ CHANGE 2: Edit User Modal — role select field add kiya ══ -->
<div class="modal" id="editUserModal">
    <div class="modal-head">
        <div class="modal-title"> Edit User</div>
        <button class="modal-close" onclick="closeModal('editUserModal')">&#10005;</button>
    </div>
    <form method="POST">
        <input type="hidden" name="user_id" id="editUserId">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="u_name" id="editUserName" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="u_email" id="editUserEmail" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Phone</label><input type="text" name="u_phone" id="editUserPhone" class="form-control"></div>
        <!-- ── CHANGE 2: Role select field ── -->
        <div class="form-group">
            <label class="form-label">Role *</label>
            <select name="u_role" id="editUserRole" class="form-control" required>
                <option value="student">👨‍🎓 Student</option>
                <option value="owner">🏠 Owner</option>
            </select>
        </div>
        <div class="alert alert-warning" style="margin-bottom:12px;">
⚠️ Changing the role will also change the user’s access level. Do this carefully.        </div>
        <div class="alert alert-info" style="margin-bottom:12px;">The changes will be saved in the database immediately.</div>
        <button type="submit" name="edit_user" class="btn btn-primary btn-full">Save Changes</button>
    </form>
</div>

<!-- Add Complaint Modal -->
<div class="modal" id="addComplaintModal">
    <div class="modal-head">
        <div class="modal-title">Add Complaint</div>
        <button class="modal-close" onclick="closeModal('addComplaintModal')">&#10005;</button>
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group"><label class="form-label">Student</label><select name="c_student_id" class="form-control" required><option value="">— Select Student —</option><?php foreach($students as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label">Hostel</label><select name="c_hostel_id" class="form-control" required><option value="">— Select Hostel —</option><?php foreach($hostels as $h): ?><option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Subject *</label><input type="text" name="c_subject" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Description</label><textarea name="c_desc" class="form-control"></textarea></div>
        <button name="add_complaint" class="btn btn-primary btn-full">Add Complaint</button>
    </form>
</div>

<!-- Edit Review Modal -->
<div class="modal" id="editReviewModal">
    <div class="modal-head">
        <div class="modal-title">Edit Review</div>
        <button class="modal-close" onclick="closeModal('editReviewModal')">&#10005;</button>
    </div>
    <form method="POST">
        <input type="hidden" name="review_id" id="editRid">
        <div class="form-group"><label class="form-label">Rating (1-5)</label><select name="review_rating" id="editRrating" class="form-control"><?php for($i=1;$i<=5;$i++): ?><option value="<?= $i ?>"><?= $i ?> Star<?= $i>1?'s':'' ?></option><?php endfor; ?></select></div>
        <div class="form-group"><label class="form-label">Comment</label><textarea name="review_comment" id="editRcomment" class="form-control"></textarea></div>
        <button type="submit" name="update_review" class="btn btn-primary btn-full">Update Review</button>
    </form>
</div>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div>
            <div class="page-title" id="pageTitle">Dashboard Overview</div>
            <div class="page-sub" id="pageSubtitle">HostelHunt Control Panel — Full System View</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-pill"><?= date('d M Y') ?></div>
            <div style="display:flex;align-items:center;gap:8px;">
                <div class="admin-av" style="width:35px;height:35px;font-size:14px;"><?= strtoupper(substr($admin['full_name'],0,1)) ?></div>
                <div style="font-size:12px;font-weight:600;color:var(--ink)"><?= htmlspecialchars($admin['full_name']) ?></div>
            </div>
        </div>
    </div>

    <div class="content">

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type === 'success' ? 'success' : 'error' ?>" style="margin-bottom:16px">
        <?= $msg_type === 'success' ? '&#10003;' : '&#9888;' ?> <?= htmlspecialchars($msg) ?>
    </div>
    <?php endif; ?>

    <!-- ══ PANEL: OVERVIEW ══ -->
    <div class="panel active" id="panel-overview">
        <div class="stats-row">
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Total Students</div><div class="stat-num"><?= $total_students ?></div></div><div class="stat-icon si-blue">&#127891;</div></div><div style="font-size:11px;color:var(--accent-green);margin-top:6px;font-weight:600;">Active Users</div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Total Owners</div><div class="stat-num"><?= $total_owners ?></div></div><div class="stat-icon si-purple">&#127970;</div></div><div style="font-size:11px;color:var(--ink-60);margin-top:6px;">Registered on platform</div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Total Hostels</div><div class="stat-num"><?= $total_hostels ?></div></div><div class="stat-icon si-cyan">&#127968;</div></div><div style="font-size:11px;color:var(--accent-amber);margin-top:6px;font-weight:600;"><?= $pending_hostels ?> pending approval</div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Verified Revenue</div><div class="stat-num" style="font-size:18px">Rs <?= number_format($verified_amount) ?></div></div><div class="stat-icon si-green">&#128176;</div></div><div style="font-size:11px;color:var(--accent-green);margin-top:6px;font-weight:600;">All verified payments</div></div>
        </div>
        <div class="stats-row-2">
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Open Complaints</div><div class="stat-num"><?= $total_complaints ?></div></div><div class="stat-icon si-red">&#128222;</div></div><div style="font-size:11px;color:<?= $total_complaints>0?'var(--accent-red)':'var(--accent-green)' ?>;margin-top:6px;font-weight:600;"><?= $total_complaints>0?'Needs attention':'All resolved' ?></div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Pending Payments</div><div class="stat-num"><?= $total_payments ?></div></div><div class="stat-icon si-amber">&#128184;</div></div><div style="font-size:11px;color:var(--accent-amber);margin-top:6px;font-weight:600;">Awaiting verification</div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Total Bookings</div><div class="stat-num"><?= $total_bookings ?></div></div><div class="stat-icon si-orange">&#128197;</div></div><div style="font-size:11px;color:var(--ink-60);margin-top:6px;">Visits + Room bookings</div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Total Reviews</div><div class="stat-num"><?= $total_reviews ?></div></div><div class="stat-icon si-pink">&#11088;</div></div><div style="font-size:11px;color:var(--ink-60);margin-top:6px;">Student feedback</div></div>
        </div>

        <?php if ($pending_verif_count > 0): ?>
        <div class="alert alert-warning" style="margin-bottom:16px;"><span>⚠️</span> There are <strong><?= $pending_verif_count ?></strong> owner verification requests pending. Please review them in the "Owner Verifications" section.</div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">&#128203;</span> Recent Complaints</div><button class="btn btn-outline btn-sm" onclick="showPanel('complaints',null)">View All</button></div>
                <?php foreach(array_slice($complaints,0,5) as $c): ?>
                <div class="log-item" style="border-left-color:<?= sc($c['status']) ?>">
                    <div style="font-weight:600;font-size:12.5px"><?= htmlspecialchars($c['subject']) ?></div>
                    <div style="font-size:11.5px;color:var(--ink-60)"><?= htmlspecialchars($c['student_name']) ?> — <?= htmlspecialchars($c['hostel_name']??'—') ?></div>
                    <div class="log-time"><?= date('d M Y', strtotime($c['created_at'])) ?> &nbsp;•&nbsp; <span class="badge" style="background:<?= sc($c['status']) ?>18;color:<?= sc($c['status']) ?>"><?= $c['status'] ?></span></div>
                </div>
                <?php endforeach; ?>
                <?php if (!$complaints): ?><div class="empty-state"><div class="empty-icon">&#10003;</div><div class="empty-text">No complaints</div></div><?php endif; ?>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">&#128184;</span> Pending Payments</div><button class="btn btn-outline btn-sm" onclick="showPanel('payments',null)">View All</button></div>
                <?php $pend_pays = array_filter($payments, fn($p) => $p['status']==='pending'); ?>
                <?php foreach(array_slice($pend_pays,0,5) as $p): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border)">
                    <div><div style="font-weight:600;font-size:12.5px"><?= htmlspecialchars($p['student_name']) ?></div><div style="font-size:11px;color:var(--ink-60)"><?= htmlspecialchars($p['hostel_name']??'—') ?> · <?= $p['payment_method'] ?></div></div>
                    <div style="text-align:right">
                        <div style="font-weight:700;color:var(--accent-blue)">Rs <?= number_format($p['amount'],0) ?></div>
                        <form method="POST" style="display:inline"><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="pay_action" value="approve"><button name="verify_payment" class="btn btn-success btn-xs">&#10003;</button></form>
                        <form method="POST" style="display:inline;margin-left:3px"><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="pay_action" value="reject"><button name="verify_payment" class="btn btn-danger btn-xs">&#10005;</button></form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($pend_pays)): ?><div class="empty-state"><div class="empty-icon">&#128179;</div><div class="empty-text">No pending payments</div></div><?php endif; ?>
            </div>
        </div>

        <?php if ($pending_list): ?>
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#8987;</span> Hostels Awaiting Verification</div><span style="font-size:12px;color:var(--accent-amber);font-weight:600"><?= count($pending_list) ?> pending</span></div>
            <div class="hostel-grid-admin">
            <?php foreach($pending_list as $h): ?>
            <div class="verify-card" onclick='openHostelDetail(<?= json_encode($h) ?>)'>
                <div class="click-hint">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Click to view full details
                </div>
                <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px">
                    <div style="width:56px;height:56px;border-radius:8px;background:#eef0f8;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:24px;">
                        <?php if($h['image_url']): ?><img src="<?= htmlspecialchars($h['image_url']) ?>" style="width:100%;height:100%;object-fit:cover"><?php else: ?>&#127968;<?php endif; ?>
                    </div>
                    <div>
                        <div style="font-family:var(--font-serif);font-size:14px"><?= htmlspecialchars($h['name']) ?></div>
                        <div style="font-size:11.5px;color:var(--ink-60)"><?= htmlspecialchars($h['area']) ?></div>
                        <div style="font-size:12px;font-weight:700;color:var(--accent-blue)">Rs <?= number_format($h['min_price']) ?>/mo</div>
                    </div>
                </div>
                <div class="owner-mini-badge" onclick="event.stopPropagation()">
                    <div class="owner-mini-av"><?= $h['owner_name'] ? strtoupper(substr($h['owner_name'],0,1)) : '?' ?></div>
                    <div>
                        <div class="owner-mini-name"><?= $h['owner_name'] ? htmlspecialchars($h['owner_name']) : 'No Owner Linked' ?></div>
                        <div class="owner-mini-sub"><?= $h['owner_email'] ? htmlspecialchars($h['owner_email']) : 'Email not available' ?></div>
                    </div>
                    <?php if($h['owner_is_verified']): ?>
                    <span style="margin-left:auto;font-size:10px;background:#dcfce7;color:#16a34a;padding:2px 7px;border-radius:10px;font-weight:700;flex-shrink:0;">✓ Verified</span>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:7px" onclick="event.stopPropagation()">
                    <form method="POST" style="flex:1"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><input type="hidden" name="action" value="approve"><button name="verify_hostel" class="btn btn-success btn-sm btn-full">Approve</button></form>
                    <form method="POST" style="flex:1"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><input type="hidden" name="action" value="reject"><button name="verify_hostel" class="btn btn-danger btn-sm btn-full">Reject</button></form>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ══ PANEL: LISTING VERIFICATION ══ -->
    <div class="panel" id="panel-verify">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#10003;</span> Listing Verification System</div><span style="font-size:12px;color:var(--accent-amber);font-weight:600"><?= count($pending_list) ?> awaiting review</span></div>
            <?php if ($pending_list): ?>
            <div class="hostel-grid-admin">
            <?php foreach($pending_list as $h): ?>
            <div class="verify-card" onclick='openHostelDetail(<?= json_encode($h) ?>)'>
                <div class="click-hint">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Click to view full details
                </div>
                <div style="display:flex;gap:12px;margin-bottom:10px">
                    <div style="width:64px;height:64px;border-radius:10px;background:#eef0f8;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:28px;">
                        <?php if($h['image_url']): ?><img src="<?= htmlspecialchars($h['image_url']) ?>" style="width:100%;height:100%;object-fit:cover"><?php else: ?>&#127968;<?php endif; ?>
                    </div>
                    <div>
                        <div style="font-family:var(--font-serif);font-size:14.5px;margin-bottom:2px"><?= htmlspecialchars($h['name']) ?></div>
                        <div style="font-size:11.5px;color:var(--ink-60)"><?= htmlspecialchars($h['area']) ?></div>
                        <div style="font-size:13px;font-weight:700;color:var(--accent-blue);margin-top:3px">Rs <?= number_format($h['min_price']) ?>/mo</div>
                        <span style="font-size:10px;padding:2px 8px;border-radius:5px;background:#fef9c3;color:#a16207;font-weight:600">Unverified</span>
                    </div>
                </div>
                <div class="owner-mini-badge" onclick="event.stopPropagation()">
                    <div class="owner-mini-av"><?= $h['owner_name'] ? strtoupper(substr($h['owner_name'],0,1)) : '?' ?></div>
                    <div>
                        <div class="owner-mini-name"><?= $h['owner_name'] ? htmlspecialchars($h['owner_name']) : 'No Owner Linked' ?></div>
                        <div class="owner-mini-sub"><?= $h['owner_phone'] ? htmlspecialchars($h['owner_phone']) : ($h['owner_email'] ? htmlspecialchars($h['owner_email']) : 'Contact not available') ?></div>
                    </div>
                    <?php if($h['owner_verif_status'] === 'approved'): ?>
                    <span style="margin-left:auto;font-size:10px;background:#dcfce7;color:#16a34a;padding:2px 7px;border-radius:10px;font-weight:700;flex-shrink:0;">✓ Verified</span>
                    <?php elseif($h['owner_verif_status'] === 'pending'): ?>
                    <span style="margin-left:auto;font-size:10px;background:#fef9c3;color:#a16207;padding:2px 7px;border-radius:10px;font-weight:700;flex-shrink:0;">⏳ Pending</span>
                    <?php endif; ?>
                </div>
                <div style="background:#fffbeb;border:1px solid #fef3c7;border-radius:8px;padding:9px 12px;font-size:12px;color:#92400e;margin-bottom:12px">Review owner documents before approving. Check address, photos, and contact details.</div>
                <div style="display:flex;gap:7px" onclick="event.stopPropagation()">
                    <form method="POST" style="flex:1"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><input type="hidden" name="action" value="approve"><button name="verify_hostel" class="btn btn-success btn-sm btn-full">Approve</button></form>
                    <form method="POST" style="flex:1"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><input type="hidden" name="action" value="reject"><button name="verify_hostel" class="btn btn-danger btn-sm btn-full">Reject</button></form>
                    <form method="POST" style="flex:1" onsubmit="return confirm('Delete this hostel permanently?')" onclick="event.stopPropagation()"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><button name="delete_hostel" class="btn btn-outline btn-sm btn-full">Delete</button></form>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">&#10003;</div><div class="empty-text">All listings are verified! No pending approvals.</div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══ PANEL: OWNER VERIFICATIONS ══ -->
    <div class="panel" id="panel-owner_verifications">
        <div class="card">
            <div class="card-head"><div class="card-title">🆔 Pending Owner Verifications</div><span class="badge" style="background:#fef9c3;color:#a16207;"><?= $pending_verif_count ?> Pending</span></div>
            <?php if (empty($pending_verifications)): ?>
            <div class="empty-state"><div class="empty-icon">✅</div><div class="empty-text">No pending owner verifications.</div></div>
            <?php else: ?>
            <div class="grid-2">
                <?php foreach ($pending_verifications as $ov): ?>
                <div style="background:var(--bg-card);border:2px solid var(--accent-blue);border-radius:14px;padding:20px;margin-bottom:16px;">
                    <div style="display:flex;gap:15px;align-items:flex-start;margin-bottom:15px;">
                        <div style="width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;"><?= strtoupper(substr($ov['full_name'], 0, 1)) ?></div>
                        <div style="flex:1;">
                            <div style="font-weight:600;font-size:15px;"><?= htmlspecialchars($ov['full_name']) ?></div>
                            <div style="font-size:12px;color:var(--ink-60);">📧 <?= htmlspecialchars($ov['email']) ?></div>
                            <div style="font-size:12px;color:var(--ink-60);">📱 <?= htmlspecialchars($ov['phone'] ?? 'N/A') ?></div>
                            <div style="font-size:12px;color:var(--ink-60);">🏠 <?= htmlspecialchars($ov['hostel_name'] ?? 'N/A') ?></div>
                            <div style="font-size:12px;color:var(--ink-60);">🆔 CNIC: <?= htmlspecialchars($ov['cnic'] ?? 'N/A') ?></div>
                        </div>
                    </div>
                    <div style="margin-top:16px;border-top:1px solid var(--border);padding-top:12px;">
                        <div style="font-size:12px;font-weight:600;margin-bottom:8px;">📎 Uploaded Documents:</div>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <?php if ($ov['cnic_image']): ?><a href="<?= htmlspecialchars($ov['cnic_image']) ?>" target="_blank" style="display:inline-block;padding:6px 12px;background:var(--bg-page);border-radius:6px;font-size:12px;color:var(--accent-blue);">🆔 View CNIC</a><?php endif; ?>
                            <?php if ($ov['hostel_proof_image']): ?><a href="<?= htmlspecialchars($ov['hostel_proof_image']) ?>" target="_blank" style="display:inline-block;padding:6px 12px;background:var(--bg-page);border-radius:6px;font-size:12px;color:var(--accent-blue);">📄 Hostel Proof</a><?php endif; ?>
                            <?php if ($ov['business_license']): ?><a href="<?= htmlspecialchars($ov['business_license']) ?>" target="_blank" style="display:inline-block;padding:6px 12px;background:var(--bg-page);border-radius:6px;font-size:12px;color:var(--accent-blue);">📜 License</a><?php endif; ?>
                        </div>
                    </div>
                    <div style="margin-top:16px;">
                        <form method="POST" style="display:flex;flex-direction:column;gap:10px;">
                            <input type="hidden" name="owner_id" value="<?= $ov['user_id'] ?>">
                            <textarea name="admin_comment" class="form-control" placeholder="Add comments (optional)" style="font-size:12px;padding:8px;" rows="2"></textarea>
                            <div style="display:flex;gap:10px;">
                                <button name="verify_owner" value="approve" class="btn btn-success" style="flex:1;" onclick="return confirm('Approve this owner?')">✅ Approve</button>
                                <button name="verify_owner" value="reject" class="btn btn-danger" style="flex:1;" onclick="return confirm('Reject this owner?')">❌ Reject</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="card" style="margin-top:16px;">
            <div class="card-head"><div class="card-title">✅ Verified Owners</div><span style="font-size:12px;color:var(--ink-60);"><?= count($verified_owners) ?> verified</span></div>
            <?php if (empty($verified_owners)): ?>
            <div class="empty-text" style="text-align:center;padding:20px;">No verified owners yet.</div>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Hostel</th><th>Verified On</th></tr></thead>
                <tbody>
                <?php foreach ($verified_owners as $vo): ?>
                <tr><td><?= htmlspecialchars($vo['full_name']) ?></td><td><?= htmlspecialchars($vo['email']) ?></td><td><?= htmlspecialchars($vo['phone'] ?? '—') ?></td><td><?= htmlspecialchars($vo['hostel_name'] ?? '—') ?></td><td><?= date('d M Y', strtotime($vo['verified_at'] ?? $vo['created_at'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══ PANEL: HOSTEL MANAGEMENT ══ -->
    <div class="panel" id="panel-hostels">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">&#127968;</span> All Hostel Listings</div>
                <div style="display:flex;gap:8px;align-items:center">
                    <input type="text" class="form-control" id="adminHostelSearch" placeholder="Search..." style="width:160px" onkeyup="filterAdminHostels()">
                    <button class="btn btn-success btn-sm" onclick="downloadHostelList()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Download
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="openModal('addHostelModal')">+ Add Hostel</button>
                    <span style="font-size:12px;color:var(--ink-60)"><?= count($hostels) ?> total</span>
                </div>
            </div>
            <div style="overflow-x:auto">
            <table class="data-table" id="adminHostelTable">
                <thead><tr><th>#</th><th>Hostel</th><th>Owner</th><th>Area</th><th>Price</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($hostels as $i => $h): ?>
                <tr class="row-clickable" data-name="<?= strtolower(htmlspecialchars($h['name'])) ?>" onclick='openHostelDetail(<?= json_encode($h) ?>)'>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:9px">
                            <div style="width:36px;height:36px;border-radius:7px;background:#eef0f8;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:18px">
                                <?php if($h['image_url']): ?><img src="<?= htmlspecialchars($h['image_url']) ?>" style="width:100%;height:100%;object-fit:cover"><?php else: ?>&#127968;<?php endif; ?>
                            </div>
                            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($h['name']) ?></div>
                        </div>
                    </td>
                    <td onclick="event.stopPropagation()">
                        <?php if($h['owner_name']): ?>
                        <div style="display:flex;align-items:center;gap:7px;">
                            <div style="width:26px;height:26px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:10px;color:#fff;flex-shrink:0;"><?= strtoupper(substr($h['owner_name'],0,1)) ?></div>
                            <div>
                                <div style="font-size:12px;font-weight:600;"><?= htmlspecialchars($h['owner_name']) ?></div>
                                <div style="font-size:10.5px;color:var(--ink-60);"><?= htmlspecialchars($h['owner_phone'] ?? $h['owner_email'] ?? '—') ?></div>
                            </div>
                        </div>
                        <?php else: ?>
                        <span style="font-size:12px;color:var(--ink-30);font-style:italic;">No owner</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12px;color:var(--ink-60)"><?= htmlspecialchars($h['area']) ?></td>
                    <td style="font-weight:700;color:var(--accent-blue)">Rs <?= number_format($h['min_price']) ?></td>
                    <td>&#11088; <?= number_format($h['rating'],1) ?></td>
                    <td><span class="badge" style="background:<?= $h['is_verified']?'#dcfce7':'#fef9c3' ?>;color:<?= $h['is_verified']?'#16a34a':'#a16207' ?>"><?= $h['is_verified'] ? 'Verified' : 'Pending' ?></span></td>
                    <td onclick="event.stopPropagation()">
                        <div style="display:flex;gap:5px">
                            <button class="btn-edit" onclick="openEditHostel('<?= $h['id'] ?>', '<?= addslashes($h['name']) ?>', '<?= addslashes($h['area']) ?>', '<?= $h['min_price'] ?>', '<?= $h['latitude'] ?>', '<?= $h['longitude'] ?>')"> Edit</button>
                            <?php if(!$h['is_verified']): ?>
                            <form method="POST" style="display:inline"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><input type="hidden" name="action" value="approve"><button name="verify_hostel" class="btn btn-success btn-xs">Approve</button></form>
                            <?php endif; ?>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this hostel?')"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><button name="delete_hostel" class="btn btn-danger btn-xs">Delete</button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: MAP & LOCATIONS ══ -->
    <div class="panel" id="panel-map">
        <div class="map-section-hero">
            <div class="map-hero-title">📍 Interactive Hostel Map</div>
            <div class="map-hero-sub">View all hostel locations across Pakistan. Click a button to load the map, then click anywhere on it to auto-fill coordinates for new or existing hostels.</div>
            <div class="map-stats-strip">
                <div class="map-stat-pill"><div class="map-stat-num"><?= $total_hostels ?></div><div class="map-stat-lbl">Total Hostels</div></div>
                <div class="map-stat-pill"><div class="map-stat-num" style="color:#22c55e"><?= $verified_hostels ?></div><div class="map-stat-lbl">Verified</div></div>
                <div class="map-stat-pill"><div class="map-stat-num" style="color:#f59e0b"><?= $pending_hostels ?></div><div class="map-stat-lbl">Pending</div></div>
                <div class="map-stat-pill">
                    <?php $withCoords = count(array_filter($hostels, fn($h)=>$h['latitude']!=0)); ?>
                    <div class="map-stat-num" style="color:#00c2e0"><?= $withCoords ?></div><div class="map-stat-lbl">With Coordinates</div>
                </div>
            </div>
            <div class="map-btn-strip">
                <button class="map-btn-primary" onclick="loadGoogleMap()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
                    Load Google Map
                </button>
                <button class="map-btn-secondary" onclick="loadLeafletMap()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                    Use Free Map (OpenStreetMap)
                </button>
                <button class="map-btn-secondary" onclick="openModal('addHostelModal')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Add Hostel
                </button>
            </div>
            <div class="map-status-bar" id="apiStatus">
                <div class="map-status-dot" style="background:#f59e0b;animation:pulse 2s infinite;"></div>
                <span class="map-status-text">Click a button above to load the map</span>
            </div>
            <style>@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.4;}}</style>
        </div>
        <div class="card" style="padding:0;overflow:hidden;border-radius:var(--radius);">
            <div class="map-viewport" id="hostel-map">
                <div class="map-placeholder-inner" id="map-placeholder">
                    <div class="map-placeholder-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="rgba(78,139,255,0.6)" stroke-width="1.5"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg></div>
                    <div style="color:rgba(255,255,255,0.5);font-size:13px;font-weight:500;">Map not loaded yet</div>
                    <div style="color:rgba(255,255,255,0.3);font-size:11.5px;margin-top:4px">Click one of the buttons above to view hostel locations</div>
                    <button class="map-btn-secondary" style="margin-top:8px;font-size:12px" onclick="loadLeafletMap()">Use Free OpenStreetMap →</button>
                </div>
            </div>
            <div id="map-legend" style="display:none;padding:12px 16px;background:var(--bg-page);border-top:1px solid var(--border);">
                <div style="display:flex;gap:18px;flex-wrap:wrap;align-items:center;">
                    <div class="legend-dot-item"><div class="legend-circle" style="background:#22c55e;"></div> Verified Hostel</div>
                    <div class="legend-dot-item"><div class="legend-circle" style="background:#f59e0b;"></div> Pending / Unverified</div>
                    <div class="legend-dot-item"><div class="legend-circle" style="background:#4e8bff;"></div> No Coordinates Set</div>
                    <div style="margin-left:auto;font-size:11px;color:var(--ink-30);">Click map → auto-fills coordinates below</div>
                </div>
            </div>
        </div>

        <div class="coords-card">
            <div class="coords-card-title">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
                Hostel Coordinates — Quick Reference &amp; Editor
            </div>
            <div style="overflow-x:auto;">
            <table class="data-table" style="font-size:12px;">
                <thead><tr><th>#</th><th>Hostel Name</th><th>Owner</th><th>Area</th><th>Latitude</th><th>Longitude</th><th>Verified</th><th>Edit Coords</th></tr></thead>
                <tbody>
                <?php foreach($hostels as $i => $h): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($h['name']) ?></td>
                    <td style="font-size:11.5px;"><?= $h['owner_name'] ? htmlspecialchars($h['owner_name']) : '<span style="color:var(--ink-30);">—</span>' ?></td>
                    <td><?= htmlspecialchars($h['area']) ?></td>
                    <td style="font-family:monospace;font-size:11px;"><?php if($h['latitude'] && $h['latitude'] != 0): ?><span style="color:var(--accent-green);font-weight:600;"><?= $h['latitude'] ?></span><?php else: ?><span style="color:var(--ink-30);font-style:italic;">Not set</span><?php endif; ?></td>
                    <td style="font-family:monospace;font-size:11px;"><?php if($h['longitude'] && $h['longitude'] != 0): ?><span style="color:var(--accent-green);font-weight:600;"><?= $h['longitude'] ?></span><?php else: ?><span style="color:var(--ink-30);font-style:italic;">Not set</span><?php endif; ?></td>
                    <td><span class="badge" style="background:<?= $h['is_verified']?'#dcfce7':'#fef9c3' ?>;color:<?= $h['is_verified']?'#16a34a':'#a16207' ?>;"><?= $h['is_verified'] ? '✓ Yes' : '⏳ No' ?></span></td>
                    <td>
                        <button class="btn btn-primary btn-xs" onclick='openCoordsModal(<?= $h["id"] ?>, <?= json_encode($h["name"]) ?>, <?= json_encode($h["area"]) ?>, <?= json_encode((string)($h["latitude"] ?? "")) ?>, <?= json_encode((string)($h["longitude"] ?? "")) ?>)'>Edit Coords</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="card" style="margin-top:16px;">
            <div class="card-head"><div class="card-title"><span class="card-icon">🗂️</span> Area Categories in System</div><span style="font-size:12px;color:var(--ink-60);"><?= count(array_unique(array_column($hostels,'area'))) ?> unique areas</span></div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <?php
                $areas = array_unique(array_column($hostels,'area'));
                foreach($areas as $a): if(!$a) continue;
                    $aCount = count(array_filter($hostels, fn($h)=>$h['area']===$a));
                ?>
                <div style="display:flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;background:linear-gradient(135deg,#dbeafe,#eff6ff);border:1px solid #bfdbfe;">
                    <span style="font-size:12px;font-weight:600;color:#1d4ed8;"><?= htmlspecialchars($a) ?></span>
                    <span style="font-size:10px;background:#1d4ed8;color:#fff;padding:1px 6px;border-radius:10px;font-weight:700;"><?= $aCount ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: USER MANAGEMENT ══ -->
    <div class="panel" id="panel-users">
        <div class="tab-btns">
            <button class="tab-btn active" onclick="switchTab(this,'tab-students')">Students (<?= count($students) ?>)</button>
            <button class="tab-btn" onclick="switchTab(this,'tab-owners')">Owners (<?= count($owners) ?>)</button>
        </div>
        <div id="tab-students">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#127891;</span> Student Accounts</div><button class="btn btn-primary btn-sm" onclick="openModal('addUserModal')">+ Add User</button></div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>University</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($students as $i => $s): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td><div style="display:flex;align-items:center;gap:8px"><div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;"><?= strtoupper(substr($s['full_name'],0,1)) ?></div><span style="font-weight:600"><?= htmlspecialchars($s['full_name']) ?></span></div></td>
                    <td style="font-size:12px;color:var(--ink-60)"><?= htmlspecialchars($s['email']) ?></td>
                    <td style="font-size:12px"><?= htmlspecialchars($s['phone']??'—') ?></td>
                    <td style="font-size:12px"><?= htmlspecialchars($s['university_name']??'—') ?></td>
                    <td><span class="badge" style="background:<?= $s['is_active']?'#dcfce7':'#fee2e2' ?>;color:<?= $s['is_active']?'#16a34a':'#dc2626' ?>"><?= $s['is_active'] ? 'Active' : 'Blocked' ?></span></td>
                    <td>
                        <div style="display:flex;gap:5px;align-items:center;">
                            <!-- ── CHANGE 4a: student ko 'student' role pass karo ── -->
                            <button class="btn-sm btn-edit" onclick="openEditUser('<?= $s['id'] ?>', '<?= addslashes(htmlspecialchars($s['full_name'], ENT_QUOTES)) ?>', '<?= htmlspecialchars($s['email'], ENT_QUOTES) ?>', '<?= htmlspecialchars($s['phone']??'', ENT_QUOTES) ?>', 'student')"> Edit</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="user_id" value="<?= $s['id'] ?>"><button name="delete_user" class="btn btn-danger btn-sm">Delete</button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?><tr><td colspan="7"><div class="empty-state"><div class="empty-icon">&#127891;</div><div class="empty-text">No students registered</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        </div>
        <div id="tab-owners" style="display:none">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#127962;</span> Owner Accounts</div><button class="btn btn-primary btn-sm" onclick="openModal('addUserModal')">+ Add User</button></div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Name</th><th>Email</th><th>CNIC</th><th>Hostel</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($owners as $i => $o): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td><div style="display:flex;align-items:center;gap:8px"><div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;"><?= strtoupper(substr($o['full_name'],0,1)) ?></div><div><span style="font-weight:600"><?= htmlspecialchars($o['full_name']) ?></span><?php if($o['is_blacklisted']): ?><span class="badge" style="background:#fee2e2;color:#dc2626;margin-left:5px">Blacklisted</span><?php endif; ?></div></div></td>
                    <td style="font-size:12px;color:var(--ink-60)"><?= htmlspecialchars($o['email']) ?></td>
                    <td style="font-family:monospace;font-size:12px"><?= htmlspecialchars($o['cnic']??'—') ?></td>
                    <td style="font-size:12px"><?= htmlspecialchars($o['owner_hostel']??'—') ?></td>
                    <td><span class="badge" style="background:<?= $o['is_blacklisted']?'#fee2e2':($o['is_active']?'#dcfce7':'#fee2e2') ?>;color:<?= $o['is_blacklisted']?'#dc2626':($o['is_active']?'#16a34a':'#dc2626') ?>"><?= $o['is_blacklisted'] ? 'Blacklisted' : ($o['is_active'] ? 'Active' : 'Blocked') ?></span></td>
                    <td>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
                            <!-- ── CHANGE 4b: owner ko 'owner' role pass karo ── -->
                            <button class="btn-sm btn-edit" onclick="openEditUser('<?= $o['id'] ?>', '<?= addslashes(htmlspecialchars($o['full_name'], ENT_QUOTES)) ?>', '<?= htmlspecialchars($o['email'], ENT_QUOTES) ?>', '<?= htmlspecialchars($o['phone']??'', ENT_QUOTES) ?>', 'owner')">Edit</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="user_id" value="<?= $o['id'] ?>"><button name="delete_user" class="btn btn-danger btn-sm">Delete</button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$owners): ?><tr><td colspan="7"><div class="empty-state"><div class="empty-icon">&#127962;</div><div class="empty-text">No owners registered</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        </div>
    </div>

    <!-- ══ PANEL: REVIEWS ══ -->
    <div class="panel" id="panel-reviews">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#11088;</span> Reviews &amp; Ratings Management</div><span style="font-size:12px;color:var(--ink-60)"><?= count($reviews) ?> reviews</span></div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Rating</th><th>Comment</th><th>Anonymous</th><th>Date</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($reviews as $i => $r): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= $r['is_anonymous'] ? 'Anonymous' : htmlspecialchars($r['full_name']??'—') ?></td>
                    <td><?= htmlspecialchars($r['hostel_name']??'—') ?></td>
                    <td style="color:var(--accent-amber)"><?= str_repeat('★',$r['rating']).str_repeat('☆',5-$r['rating']) ?></td>
                    <td style="max-width:180px;font-size:12px;color:var(--ink-60)"><?= htmlspecialchars(substr($r['comment'],0,60)) ?>...</td>
                    <td><?= $r['is_anonymous'] ? '<span class="badge" style="background:#f3e8ff;color:#7c3aed">Yes</span>' : '<span class="badge" style="background:#f1f5f9;color:var(--ink-60)">No</span>' ?></td>
                    <td style="font-size:12px;white-space:nowrap"><?= date('d M Y',strtotime($r['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:5px">
                            <button class="btn-sm btn-edit" onclick="openReviewEdit('<?= $r['id'] ?>', '<?= $r['rating'] ?>', <?= htmlspecialchars(json_encode($r['comment']), ENT_QUOTES, 'UTF-8') ?>)"> Edit</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this review?')"><input type="hidden" name="review_id" value="<?= $r['id'] ?>"><button name="delete_review" class="btn btn-danger btn-xs">Delete</button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$reviews): ?><tr><td colspan="8"><div class="empty-state"><div class="empty-icon">&#11088;</div><div class="empty-text">No reviews yet</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: COMPLAINTS ══ -->
    <div class="panel" id="panel-complaints">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">&#128222;</span> Complaint / Ticket Management</div>
                <div style="display:flex;gap:8px;align-items:center">
                    <button class="btn btn-primary btn-sm" onclick="openModal('addComplaintModal')">+ Add Complaint</button>
                    <span style="font-size:12px;color:var(--accent-red);font-weight:600"><?= $total_complaints ?> open tickets</span>
                </div>
            </div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Subject</th><th>Status</th><th>Date</th><th>Update</th><th>Del</th></tr></thead>
                <tbody>
                <?php foreach($complaints as $i => $c): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($c['student_name']??'—') ?></td>
                    <td style="font-size:12px"><?= htmlspecialchars($c['hostel_name']??'—') ?></td>
                    <td><div style="font-weight:600;font-size:12.5px"><?= htmlspecialchars($c['subject']) ?></div><div style="font-size:11px;color:var(--ink-60)"><?= htmlspecialchars(substr($c['description'],0,50)) ?>...</div></td>
                    <td><span class="badge" style="background:<?= sc($c['status']) ?>18;color:<?= sc($c['status']) ?>"><?= $c['status'] ?></span></td>
                    <td style="font-size:12px;white-space:nowrap"><?= date('d M Y',strtotime($c['created_at'])) ?></td>
                    <td><form method="POST" style="display:flex;gap:5px;align-items:center"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>"><select name="complaint_status" class="form-control" style="width:120px;padding:5px 8px;font-size:11.5px"><option value="open" <?= $c['status']==='open'?'selected':'' ?>>Open</option><option value="in-progress" <?= $c['status']==='in-progress'?'selected':'' ?>>In Progress</option><option value="resolved" <?= $c['status']==='resolved'?'selected':'' ?>>Resolved</option></select><button type="submit" name="update_complaint" class="btn btn-primary btn-xs">Save</button></form></td>
                    <td><form method="POST" style="display:inline" onsubmit="return confirm('Delete this complaint?')"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>"><button name="delete_complaint" class="btn btn-danger btn-xs">Delete</button></form></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$complaints): ?><tr><td colspan="8"><div class="empty-state"><div class="empty-icon">&#10003;</div><div class="empty-text">No complaints</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: PAYMENTS ══ -->
    <div class="panel" id="panel-payments">
        <div class="grid-2" style="margin-bottom:18px">
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Verified Revenue</div><div class="stat-num" style="font-size:20px;color:var(--accent-green)">Rs <?= number_format($verified_amount) ?></div></div><div class="stat-icon si-green">&#10003;</div></div></div>
            <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Pending Verification</div><div class="stat-num" style="color:var(--accent-amber)"><?= $total_payments ?></div></div><div class="stat-icon si-amber">&#8987;</div></div></div>
        </div>
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#128179;</span> All Transactions</div></div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Amount</th><th>Method</th><th>Trx ID</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($payments as $i => $p):
                    $st_bg  = $p['status']==='success'?'#dcfce7':($p['status']==='pending'?'#fef9c3':'#fee2e2');
                    $st_clr = $p['status']==='success'?'#16a34a':($p['status']==='pending'?'#a16207':'#dc2626');
                    $st_lbl = $p['status']==='success'?'Verified':($p['status']==='pending'?'Pending':'Failed');
                ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($p['student_name']??'—') ?></td>
                    <td style="font-size:12px"><?= htmlspecialchars($p['hostel_name']??'—') ?></td>
                    <td style="font-weight:700;color:var(--accent-blue)">Rs <?= number_format($p['amount'],0) ?></td>
                    <td style="font-size:12px"><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></td>
                    <td style="font-family:monospace;font-size:11px;color:var(--ink-60)"><?= htmlspecialchars($p['transaction_id']??'—') ?></td>
                    <td style="font-size:12px;white-space:nowrap"><?= date('d M Y',strtotime($p['paid_at'])) ?></td>
                    <td><span class="badge" style="background:<?= $st_bg ?>;color:<?= $st_clr ?>"><?= $st_lbl ?></span></td>
                    <td><div style="display:flex;gap:4px"><?php if($p['status']==='pending'): ?><form method="POST" style="display:inline"><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="pay_action" value="approve"><button name="verify_payment" class="btn btn-success btn-xs">Approve</button></form><form method="POST" style="display:inline"><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="pay_action" value="reject"><button name="verify_payment" class="btn btn-danger btn-xs">Reject</button></form><?php endif; ?><form method="POST" style="display:inline" onsubmit="return confirm('Delete payment record?')"><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><button name="delete_payment" class="btn btn-outline btn-xs">Delete</button></form></div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$payments): ?><tr><td colspan="9"><div class="empty-state"><div class="empty-icon">&#128179;</div><div class="empty-text">No payment records</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: BOOKINGS ══ -->
    <div class="panel" id="panel-bookings">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">&#128197;</span> Visit Booking Management</div><span style="font-size:12px;color:var(--ink-60)"><?= count($bookings) ?> total</span></div>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Visit Date</th><th>Time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($bookings as $i => $b): ?>
                <tr>
                    <td style="color:var(--ink-30)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($b['student_name']??'—') ?></td>
                    <td><?= htmlspecialchars($b['hostel_name']??'—') ?></td>
                    <td style="font-size:12px"><?= $b['visit_date'] ? date('d M Y',strtotime($b['visit_date'])) : '—' ?></td>
                    <td style="font-size:12px"><?= $b['visit_time'] ?? '—' ?></td>
                    <td><span class="badge" style="background:#eff6ff;color:var(--accent-blue)"><?= ucfirst($b['booking_type']) ?></span></td>
                    <td><span class="badge" style="background:<?= sc($b['status']) ?>18;color:<?= sc($b['status']) ?>"><?= ucfirst($b['status']) ?></span></td>
                    <td><div style="display:flex;gap:5px"><?php if($b['status']==='pending'): ?><form method="POST" style="display:inline" onsubmit="return confirm('Cancel this booking?')"><input type="hidden" name="booking_id" value="<?= $b['id'] ?>"><button name="cancel_booking" class="btn btn-amber btn-xs">Cancel</button></form><?php endif; ?><form method="POST" style="display:inline" onsubmit="return confirm('Delete this booking?')"><input type="hidden" name="booking_id" value="<?= $b['id'] ?>"><button name="delete_booking" class="btn btn-danger btn-xs">Delete</button></form></div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?><tr><td colspan="8"><div class="empty-state"><div class="empty-icon">&#128197;</div><div class="empty-text">No bookings</div></div></td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: SAFETY SCORES ══ -->
    <div class="panel" id="panel-safety">
        <div class="grid-2">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><span class="card-icon">&#9999;</span> <span id="safetyFormTitle">Add Safety Score</span></div>
                    <button type="button" class="btn btn-outline btn-xs" id="safetyResetBtn" onclick="resetSafetyForm()" style="display:none;">Clear / Add New</button>
                </div>
                <form method="POST" id="safetyForm">
                    <input type="hidden" name="safety_id" id="editSafetyId" value="0">
                    <div class="form-group"><label class="form-label">Area Name *</label><input type="text" name="area_name" id="editAreaName" class="form-control" placeholder="e.g. Gulshan-e-Iqbal" required></div>
                    <div class="form-row">
                        <div class="form-group"><label class="form-label">Safety Score (0-10)</label><input type="number" name="safety_score" id="editSafetyScore" class="form-control" min="0" max="10" step="0.1" placeholder="e.g. 4.5" required></div>
                        <div class="form-group"><label class="form-label">Crime Rate Level</label><select name="crime_rate_level" id="editCrimeLevel" class="form-control" required><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label class="form-label">Lighting Score (1-10)</label><input type="number" name="lighting_score" id="editLighting" class="form-control" min="1" max="10" required></div>
                        <div class="form-group"><label class="form-label">Female Friendly Score (1-10)</label><input type="number" name="female_friendly_score" id="editFemale" class="form-control" min="1" max="10" required></div>
                    </div>
                    <button type="submit" name="save_safety" class="btn btn-primary btn-full" id="safetySubmitBtn">Save Safety Score</button>
                </form>
                <div style="margin-top:16px;padding:12px;background:#faf5ff;border-radius:8px;border:1px solid #e9d5ff"><div style="font-size:11px;font-weight:600;color:var(--accent-purple);margin-bottom:6px">Female Priority Zones</div><div style="font-size:12px;color:var(--ink-60)">Areas with female_friendly_score >= 8 are marked as Priority Safe Zones for female students.</div></div>
            </div>
            <div>
            <?php foreach($safety as $s): ?>
            <div class="safety-card-a" style="margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                    <div style="font-family:var(--font-serif);font-size:14px"><?= htmlspecialchars($s['area_name']) ?></div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <span style="font-family:var(--font-serif);font-size:20px;font-weight:700;color:var(--ink)"><?= $s['safety_score'] ?></span>
                        <button class="btn btn-outline btn-xs" onclick='editSafety(<?= json_encode($s) ?>)'>Edit</button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this safety record?')">
                            <input type="hidden" name="safety_id" value="<?= $s['id'] ?>">
                            <button type="submit" name="delete_safety" class="btn btn-danger btn-xs">Delete</button>
                        </form>
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--ink-60);margin-bottom:3px"><span>Lighting</span><span><?= $s['lighting_score'] ?>/10</span></div>
                <div class="safety-bar"><div class="safety-fill s-blue" style="width:<?= $s['lighting_score']*10 ?>%"></div></div>
                <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--ink-60);margin-bottom:3px"><span>Female Safety</span><span><?= $s['female_friendly_score'] ?>/10</span></div>
                <div class="safety-bar"><div class="safety-fill s-green" style="width:<?= $s['female_friendly_score']*10 ?>%"></div></div>
                <div style="margin-top:6px">
                    <span class="badge" style="background:<?= $s['crime_rate_level']==='low'?'#dcfce7':($s['crime_rate_level']==='medium'?'#fef9c3':'#fee2e2') ?>;color:<?= $s['crime_rate_level']==='low'?'#16a34a':($s['crime_rate_level']==='medium'?'#a16207':'#dc2626') ?>">Crime: <?= ucfirst($s['crime_rate_level']) ?></span>
                    <?php if($s['female_friendly_score']>=8): ?><span class="badge" style="background:#fdf2f8;color:#db2777;margin-left:5px">Priority Zone</span><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!$safety): ?><div class="empty-state"><div class="empty-icon">&#128737;</div><div class="empty-text">No safety data. Add areas using the form.</div></div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: ANALYTICS ══ -->
    <div class="panel" id="panel-analytics">
        <div class="analytics-hero">
            <div class="analytics-card ac-blue">
                <div style="font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;">Total Users</div>
                <div class="ac-num" style="color:var(--accent-blue)"><?= $total_students + $total_owners ?></div>
                <div class="ac-sub" style="color:var(--ink-60);"><?= $total_students ?> students · <?= $total_owners ?> owners</div>
                <div style="margin-top:10px;height:3px;border-radius:2px;background:var(--border);overflow:hidden;"><div style="width:<?= ($total_students/max($total_students+$total_owners,1))*100 ?>%;height:100%;background:var(--accent-blue);border-radius:2px;"></div></div>
            </div>
            <div class="analytics-card ac-green">
                <div style="font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;">Verified Revenue</div>
                <div class="ac-num" style="color:var(--accent-green);font-size:22px;">Rs <?= number_format($verified_amount,0) ?></div>
                <div class="ac-sub" style="color:var(--accent-green);">of Rs <?= number_format($total_revenue_all,0) ?> total</div>
                <div style="margin-top:10px;height:3px;border-radius:2px;background:var(--border);overflow:hidden;"><div style="width:<?= $total_revenue_all>0?round(($verified_amount/$total_revenue_all)*100):0 ?>%;height:100%;background:var(--accent-green);border-radius:2px;"></div></div>
            </div>
            <div class="analytics-card ac-amber">
                <div style="font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;">Avg. Hostel Rating</div>
                <div class="ac-num" style="color:var(--accent-amber);"><?= number_format($avg_rating,1) ?> ⭐</div>
                <div class="ac-sub" style="color:var(--ink-60);">across <?= $verified_hostels ?> verified hostels</div>
                <div style="margin-top:10px;height:3px;border-radius:2px;background:var(--border);overflow:hidden;"><div style="width:<?= ($avg_rating/5)*100 ?>%;height:100%;background:var(--accent-amber);border-radius:2px;"></div></div>
            </div>
            <div class="analytics-card ac-purple">
                <div style="font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;">Area Safety Avg</div>
                <div class="ac-num" style="color:var(--accent-purple);"><?= number_format($safety_avg['avg_score'],1) ?>/10</div>
                <div class="ac-sub" style="color:var(--ink-60);"><?= $safety_avg['total_areas'] ?> areas monitored</div>
                <div style="margin-top:10px;height:3px;border-radius:2px;background:var(--border);overflow:hidden;"><div style="width:<?= ($safety_avg['avg_score']/10)*100 ?>%;height:100%;background:var(--accent-purple);border-radius:2px;"></div></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📅</span> Booking Status Breakdown</div><span style="font-size:12px;color:var(--ink-60);"><?= $total_bookings ?> total</span></div>
                <?php if($total_bookings > 0):
                    $bColors = ['confirmed'=>'#22c55e','pending'=>'#f59e0b','cancelled'=>'#ef4444','completed'=>'#4e8bff'];
                    $r=55; $cx=65; $cy=65; $circumference=2*M_PI*$r;
                    $offset=0;
                ?>
                <div style="display:flex;gap:16px;align-items:center;margin-bottom:16px;">
                    <div class="donut-container">
                        <svg width="130" height="130" viewBox="0 0 130 130" class="donut-svg">
                            <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="#f0f2f8" stroke-width="18"/>
                            <?php foreach($bsMap as $status => $cnt): if($cnt==0) continue;
                                $pct=$cnt/$totalBookings2; $dash=$pct*$circumference; $clr=$bColors[$status]??'#94a3b8';
                            ?>
                            <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="<?= $clr ?>" stroke-width="18" stroke-dasharray="<?= $dash ?> <?= $circumference-$dash ?>" stroke-dashoffset="<?= -$offset ?>" stroke-linecap="round"/>
                            <?php $offset += $dash; endforeach; ?>
                        </svg>
                        <div class="donut-center"><div style="font-family:var(--font-serif);font-size:20px;font-weight:700;color:var(--ink)"><?= $total_bookings ?></div><div style="font-size:10px;color:var(--ink-60);">Total</div></div>
                    </div>
                    <div style="flex:1;">
                        <?php foreach($bsMap as $status => $cnt): ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <div style="display:flex;align-items:center;gap:8px;"><div style="width:10px;height:10px;border-radius:50%;background:<?= $bColors[$status]??'#94a3b8' ?>;flex-shrink:0;"></div><span style="font-size:12px;color:var(--ink-60);text-transform:capitalize;"><?= $status ?></span></div>
                            <div style="display:flex;align-items:center;gap:8px;"><span style="font-size:12px;font-weight:700;color:var(--ink);"><?= $cnt ?></span><span style="font-size:10px;color:var(--ink-30);"><?= $totalBookings2>0?round($cnt/$totalBookings2*100):0 ?>%</span></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?><div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings yet</div></div><?php endif; ?>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">⭐</span> Review Ratings Distribution</div><span style="font-size:12px;color:var(--ink-60);"><?= $total_reviews ?> reviews</span></div>
                <?php if($total_reviews > 0): ?>
                <div style="margin-bottom:14px;">
                <?php for($star=5;$star>=1;$star--): $cnt=$ratingMap[$star]; $pct=$cnt/$totalRatingCount*100; ?>
                <div class="star-row"><span class="star-label"><?= $star ?>★</span><div class="star-track"><div class="star-fill" style="width:<?= $pct ?>%;"></div></div><span class="star-count"><?= $cnt ?></span></div>
                <?php endfor; ?>
                </div>
                <div style="padding:12px;background:linear-gradient(135deg,#fef9c3,#fffbeb);border-radius:9px;border:1px solid #fef3c7;display:flex;align-items:center;gap:10px;"><div style="font-size:28px;font-family:var(--font-serif);font-weight:700;color:var(--accent-amber);"><?= number_format($avg_rating,1) ?></div><div><div style="font-size:13px;font-weight:600;color:var(--ink);">Average Rating</div><div style="font-size:11px;color:var(--ink-60);"><?= $total_reviews ?> reviews total</div></div></div>
                <?php else: ?><div class="empty-state"><div class="empty-icon">⭐</div><div class="empty-text">No reviews yet</div></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">💰</span> Monthly Revenue Trend</div><span style="font-size:12px;color:var(--accent-green);font-weight:600;">Rs <?= number_format($verified_amount) ?> total</span></div>
                <?php if($monthly_pay): ?>
                <?php $maxR = max(array_column($monthly_pay,'total') ?: [1]); ?>
                <div class="bar-wrap" style="height:160px;">
                <?php foreach($monthly_pay as $m): $ph=round(($m['total']/$maxR)*130); ?>
                <div class="bar-col"><span style="font-size:9px;font-weight:700;color:var(--accent-green);">Rs<?= number_format($m['total']/1000,0) ?>k</span><div class="bar-inner" style="height:<?= $ph ?>px;background:linear-gradient(180deg,#22c55e,#16a34a);"></div><span style="font-size:10px;color:var(--ink-60);margin-top:4px;"><?= $m['month'] ?></span></div>
                <?php endforeach; ?>
                </div>
                <?php else: ?><div class="empty-state"><div class="empty-icon">💰</div><div class="empty-text">No verified payments yet</div></div><?php endif; ?>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📈</span> Monthly Bookings</div><span style="font-size:12px;color:var(--accent-blue);font-weight:600;"><?= $total_bookings ?> total</span></div>
                <?php if($monthly_bookings): ?>
                <?php $maxB = max(array_column($monthly_bookings,'total') ?: [1]); ?>
                <div class="bar-wrap" style="height:160px;">
                <?php foreach($monthly_bookings as $m): $ph=max(4,round(($m['total']/$maxB)*130)); ?>
                <div class="bar-col"><span style="font-size:10px;font-weight:700;color:var(--accent-blue);"><?= $m['total'] ?></span><div class="bar-inner" style="height:<?= $ph ?>px;background:linear-gradient(180deg,#4e8bff,#3a7ef5);"></div><span style="font-size:10px;color:var(--ink-60);margin-top:4px;"><?= $m['month'] ?></span></div>
                <?php endforeach; ?>
                </div>
                <?php else: ?><div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings yet</div></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">💳</span> Payment Status Overview</div></div>
                <?php $psColors=['success'=>['#dcfce7','#16a34a','✅'],'pending'=>['#fef9c3','#a16207','⏳'],'failed'=>['#fee2e2','#dc2626','❌']];
                foreach($psMap as $status => $cnt): $bg=$psColors[$status][0]??'#f1f5f9';$clr=$psColors[$status][1]??'#64748b';$icon=$psColors[$status][2]??'•';$pct=$totalPay2>0?round($cnt/$totalPay2*100):0; ?>
                <div style="background:<?= $bg ?>;border-radius:10px;padding:13px 16px;margin-bottom:10px;border:1px solid <?= $clr ?>22;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;"><div style="display:flex;align-items:center;gap:8px;"><span><?= $icon ?></span><span style="font-size:13px;font-weight:600;color:var(--ink);text-transform:capitalize;"><?= $status ?></span></div><span style="font-family:var(--font-serif);font-size:20px;font-weight:700;color:<?= $clr ?>;"><?= $cnt ?></span></div>
                    <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--ink-60);margin-bottom:5px;"><span><?= $pct ?>% of all payments</span><span style="font-weight:600;color:<?= $clr ?>;">Rs <?= number_format($psAmtMap[$status],0) ?></span></div>
                    <div style="height:5px;background:rgba(255,255,255,0.6);border-radius:3px;overflow:hidden;"><div style="width:<?= $pct ?>%;height:100%;background:<?= $clr ?>;border-radius:3px;"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📱</span> Payment Methods Used</div></div>
                <?php if($payment_methods): $pmIcons=['jazzcash'=>'🟠','easypaisa'=>'🟢','card'=>'💳','bank_transfer'=>'🏦']; ?>
                <?php foreach($payment_methods as $pm): ?>
                <div class="method-pill"><div class="method-icon" style="background:<?= $pm['payment_method']==='jazzcash'?'#fff7ed':($pm['payment_method']==='easypaisa'?'#dcfce7':($pm['payment_method']==='card'?'#eff6ff':'#f3e8ff')) ?>"><?= $pmIcons[$pm['payment_method']] ?? '💰' ?></div><div style="flex:1;"><div style="font-size:13px;font-weight:600;text-transform:capitalize;"><?= str_replace('_',' ',$pm['payment_method']) ?></div><div style="font-size:11px;color:var(--ink-60);">Rs <?= number_format($pm['total'],0) ?> total</div></div><div style="text-align:right;"><div style="font-size:16px;font-weight:700;font-family:var(--font-serif);color:var(--accent-blue);"><?= $pm['cnt'] ?></div><div style="font-size:10px;color:var(--ink-30);">transactions</div></div></div>
                <?php endforeach; ?>
                <?php else: ?><div class="empty-state"><div class="empty-icon">💳</div><div class="empty-text">No payment data</div></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">🏆</span> Top Rated Hostels</div></div>
                <?php if($top_hostels): ?>
                <?php foreach($top_hostels as $idx => $th): $rnk=$idx+1; $rkCls=$rnk===1?'lb-r1':($rnk===2?'lb-r2':($rnk===3?'lb-r3':'lb-rn')); ?>
                <div class="lb-row"><div class="lb-rank <?= $rkCls ?>"><?= $rnk ?></div><div class="lb-info"><div class="lb-name"><?= htmlspecialchars($th['name']) ?></div><div class="lb-sub">📍 <?= htmlspecialchars($th['area']) ?> · <?= $th['reviews_count'] ?> reviews · Rs <?= number_format($th['min_price']) ?>/mo</div></div><div class="lb-val" style="color:var(--accent-amber);">⭐ <?= number_format($th['rating'],1) ?></div></div>
                <?php endforeach; ?>
                <?php else: ?><div class="empty-state"><div class="empty-icon">🏆</div><div class="empty-text">No rated hostels yet</div></div><?php endif; ?>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📋</span> Complaint Status Overview</div><span style="font-size:12px;color:var(--ink-60);"><?= array_sum($csMap) ?> total</span></div>
                <?php $csConfig=['open'=>['#fee2e2','#dc2626','🔴','Open'],'in-progress'=>['#f3e8ff','#7c3aed','🟣','In Progress'],'resolved'=>['#dcfce7','#16a34a','🟢','Resolved']];
                foreach($csMap as $status => $cnt): $cfg=$csConfig[$status]; $pct=$totalComplaints2>0?round($cnt/$totalComplaints2*100):0; ?>
                <div style="margin-bottom:12px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;"><div style="display:flex;align-items:center;gap:7px;"><span><?= $cfg[2] ?></span><span style="font-size:12.5px;font-weight:600;color:var(--ink);"><?= $cfg[3] ?></span></div><div style="display:flex;align-items:center;gap:8px;"><span style="font-family:var(--font-serif);font-size:18px;font-weight:700;color:<?= $cfg[1] ?>;"><?= $cnt ?></span><span style="font-size:10px;color:var(--ink-30);width:32px;text-align:right;"><?= $pct ?>%</span></div></div>
                    <div style="height:8px;background:var(--border);border-radius:4px;overflow:hidden;"><div style="width:<?= $pct ?>%;height:100%;background:<?= $cfg[1] ?>;border-radius:4px;"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📍</span> Hostels by Area</div></div>
                <?php $maxA = max(array_column($area_stats,'count') ?: [1]); $aClrs=['#4e8bff','#22c55e','#f59e0b','#8b5cf6','#f87171','#00c2e0','#fb923c','#ec4899']; ?>
                <div class="prog-bar-wrap">
                <?php foreach($area_stats as $ai => $a): $pct2=round($a['count']/$maxA*100); $clr=$aClrs[$ai%count($aClrs)]; ?>
                <div class="prog-row"><div class="prog-label-row"><span style="font-weight:600;font-size:12px;"><?= htmlspecialchars($a['area']) ?></span><span style="font-weight:700;font-size:12px;color:<?= $clr ?>"><?= $a['count'] ?> hostels</span></div><div class="prog-track"><div class="prog-fill" style="width:<?= $pct2 ?>%;background:<?= $clr ?>;"></div></div></div>
                <?php endforeach; ?>
                </div>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">🔥</span> Most Booked Hostels</div></div>
                <?php if($most_booked): ?>
                <?php foreach($most_booked as $idx => $mb): $rnk=$idx+1; ?>
                <div class="lb-row"><div class="lb-rank <?= $rnk===1?'lb-r1':($rnk===2?'lb-r2':($rnk===3?'lb-r3':'lb-rn')) ?>"><?= $rnk ?></div><div class="lb-info"><div class="lb-name"><?= htmlspecialchars($mb['name']) ?></div><div class="lb-sub">📍 <?= htmlspecialchars($mb['area']) ?> · ⭐ <?= number_format($mb['rating'],1) ?></div></div><div class="lb-val" style="color:var(--accent-blue);"><?= $mb['bookings'] ?> <span style="font-size:10px;font-weight:400;color:var(--ink-60);">bookings</span></div></div>
                <?php endforeach; ?>
                <?php else: ?><div class="empty-state"><div class="empty-icon">🔥</div><div class="empty-text">No booking data yet</div></div><?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">📊</span> Full Platform Summary</div></div>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;">
                <?php foreach([
                    ['👨‍🎓 Total Students',$total_students,'#eff6ff','var(--accent-blue)'],
                    ['🏠 Total Owners',$total_owners,'#f3e8ff','var(--accent-purple)'],
                    ['✅ Verified Hostels',$verified_hostels,'#dcfce7','var(--accent-green)'],
                    ['⏳ Pending Approval',$pending_hostels,'#fef9c3','var(--accent-amber)'],
                    ['📅 Total Bookings',$total_bookings,'#cffafe','var(--accent-cyan)'],
                    ['🔴 Open Complaints',$total_complaints,'#fee2e2','var(--accent-red)'],
                    ['⭐ Total Reviews',$total_reviews,'#fff7ed','var(--accent-orange)'],
                    ['💰 Verified Revenue','Rs '.number_format($verified_amount,0),'#f0fdf4','var(--accent-green)'],
                ] as $s): ?>
                <div style="display:flex;flex-direction:column;gap:4px;padding:13px 14px;border-radius:10px;background:<?= $s[2] ?>;border:1px solid <?= $s[3] ?>22;"><div style="font-size:11px;color:var(--ink-60);font-weight:500;"><?= $s[0] ?></div><div style="font-size:18px;font-weight:700;font-family:var(--font-serif);color:<?= $s[3] ?>;"><?= $s[1] ?></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: NOTIFICATIONS ══ -->
    <div class="panel" id="panel-notifications">
        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📢</span> Send Announcement</div></div>
                <form method="POST">
                    <div class="form-group"><label class="form-label">Send To</label><select name="notif_target" class="form-control" required><option value="all">🌐 Everyone (Students + Owners)</option><option value="students">👨‍🎓 Students Only</option><option value="owners">🏠 Owners Only</option></select></div>
                    <div class="form-group"><label class="form-label">Announcement Message</label><textarea name="announcement_text" class="form-control" placeholder="Write your announcement here..." required rows="4"></textarea></div>
                    <button class="btn btn-primary btn-full" name="send_announcement">📢 Send Announcement</button>
                </form>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📜</span> Recent Announcements</div></div>
                <?php $announces = array_filter($logs, fn($l) => $l['action'] === 'announcement'); ?>
                <?php foreach(array_slice($announces, 0, 10) as $l): ?>
                <div class="log-item" style="margin-bottom:8px;display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                    <div style="flex:1"><div style="font-size:12.5px;color:var(--ink)"><?= htmlspecialchars($l['detail']) ?></div><div class="log-time"><?= date('d M Y H:i', strtotime($l['created_at'])) ?></div></div>
                    <form method="POST" style="display:inline;flex-shrink:0" onsubmit="return confirm('Delete this announcement?')"><input type="hidden" name="log_id" value="<?= $l['id'] ?>"><button name="delete_announcement" class="btn btn-danger btn-xs">Delete</button></form>
                </div>
                <?php endforeach; ?>
                <?php if (empty($announces)): ?><div class="empty-state"><div class="empty-icon">📭</div><div class="empty-text">No announcements sent yet</div></div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══ PANEL: SETTINGS ══ -->
    <!-- ══ PANEL: SETTINGS (UPDATED VERSION) ══ -->
<div class="panel" id="panel-settings">
    <div class="grid-2">
        
        <!-- 🆕 LEFT CARD: Admin Profile Settings -->
        <div class="card">
            <div class="card-head">
                <div class="card-title">
                    <span class="card-icon">👤</span> Admin Profile Settings
                </div>
                <span class="badge" style="background: #dcfce7; color: #16a34a;">
                    Logged in as <?= htmlspecialchars($admin['full_name']) ?>
                </span>
            </div>
            
            <!-- Update Profile Info Form -->
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="admin_full_name" class="form-control" 
                           value="<?= htmlspecialchars($admin['full_name']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="admin_email" class="form-control" 
                           value="<?= htmlspecialchars($admin['email']) ?>" required>
                    <small style="font-size: 10px; color: var(--ink-60);">
                        ⚠️ Email change will affect your login credentials
                    </small>
                </div>
                
                <button type="submit" name="update_admin_info" class="btn btn-primary btn-full">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: inline; margin-right: 5px;">
                        <path d="M20 14.66V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5.34"/>
                        <polygon points="18 2 22 6 12 16 8 16 8 12 18 2"/>
                    </svg>
                    Update Profile Information
                </button>
            </form>
            
            <hr style="margin: 24px 0; border-color: var(--border);">
            
            <!-- Change Password Form -->
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8">
                    <small style="font-size: 10px; color: var(--ink-60);">
                        Minimum 8 characters
                    </small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-amber btn-full">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: inline; margin-right: 5px;">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Change Password
                </button>
            </form>
        </div>
        
        <!-- 🆕 RIGHT CARD: Account Information & Activity -->
        <div class="card">
            <div class="card-head">
                <div class="card-title">
                    <span class="card-icon">📊</span> Account Information
                </div>
            </div>
            
            <div style="padding: 16px; background: linear-gradient(135deg, #f0f9ff, #e0f2fe); border-radius: 12px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #4e8bff, #00c2e0); display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; font-weight: bold;">
                        <?= strtoupper(substr($admin['full_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-size: 18px; font-weight: 700; color: var(--ink);"><?= htmlspecialchars($admin['full_name']) ?></div>
                        <div style="font-size: 13px; color: var(--ink-60); margin-top: 4px;">
                            <?= htmlspecialchars($admin['email']) ?>
                        </div>
                        <div style="margin-top: 6px;">
                            <span class="badge" style="background: #4e8bff; color: white;">Administrator</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 16px;">
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <span style="color: var(--ink-60);">Admin ID</span>
                    <span style="font-weight: 600;">#<?= $admin['id'] ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <span style="color: var(--ink-60);">Account Created</span>
                    <span style="font-weight: 600;"><?= date('d M Y', strtotime($admin['created_at'] ?? 'now')) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                    <span style="color: var(--ink-60);">Last Login</span>
                    <span style="font-weight: 600;"><?= date('d M Y, h:i A') ?></span>
                </div>
            </div>
            
            <div class="alert alert-warning" style="margin-top: 20px;">
                <strong>📌 Note:</strong> Changes to name and email will immediately affect your login credentials.
            </div>
        </div>
        
    </div>
</div>

    </div><!-- .content -->
</div><!-- .main -->
</div><!-- .layout -->

<!-- LEAFLET -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// ══ HOSTEL MAP DATA ══
const hostelData = <?= json_encode($map_hostels) ?>;
const _gmk = atob('QUl6YVN5RFhPcTg3MVhaM19mdmJXTlB0SlJVOGRRQm90cVFkYXJN');

// ══════════════════════════════════════════
//  HOSTEL DETAIL MODAL
// ══════════════════════════════════════════
function openHostelDetail(h) {
    const overlay = document.getElementById('hostelDetailOverlay');
    const isVerified = h.is_verified == 1;

    document.getElementById('hd-status-badge').innerHTML = `
        <span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:${isVerified?'rgba(34,197,94,.2)':'rgba(245,158,11,.2)'};color:${isVerified?'#86efac':'#fcd34d'};border:1px solid ${isVerified?'rgba(34,197,94,.3)':'rgba(245,158,11,.3)'}">
            ${isVerified ? '✓ Verified Listing' : '⏳ Awaiting Verification'}
        </span>`;

    const imgEl = document.getElementById('hd-img');
    imgEl.innerHTML = h.image_url ? `<img src="${h.image_url}" style="width:100%;height:100%;object-fit:cover">` : '🏠';

    document.getElementById('hd-name').textContent = h.name || '—';
    document.getElementById('hd-area').textContent = '📍 ' + (h.area || '—');

    const genderLabel = {male:'👨 Male Only', female:'👩 Female Only', both:'👥 Both'}[h.gender_allowed] || '👥 Both';
    document.getElementById('hd-badges').innerHTML = `
        <span class="hd-badge" style="background:rgba(78,139,255,.2);color:#93c5fd;border:1px solid rgba(78,139,255,.3);">Rs ${parseInt(h.min_price||0).toLocaleString()}/mo</span>
        <span class="hd-badge" style="background:rgba(139,92,246,.2);color:#c4b5fd;border:1px solid rgba(139,92,246,.3);">${genderLabel}</span>
        ${parseFloat(h.rating||0) > 0 ? `<span class="hd-badge" style="background:rgba(245,158,11,.2);color:#fcd34d;border:1px solid rgba(245,158,11,.3);">⭐ ${parseFloat(h.rating||0).toFixed(1)}</span>` : ''}`;

    const hasCoords = h.latitude && h.latitude != 0;
    document.getElementById('hd-stats-grid').innerHTML = `
        <div class="hd-stat-item"><div class="hd-stat-lbl">Min Price / Month</div><div class="hd-stat-val" style="color:var(--accent-blue);">Rs ${parseInt(h.min_price||0).toLocaleString()}</div></div>
        <div class="hd-stat-item"><div class="hd-stat-lbl">Rating</div><div class="hd-stat-val" style="color:var(--accent-amber);">⭐ ${parseFloat(h.rating||0).toFixed(1)}</div></div>
        <div class="hd-stat-item"><div class="hd-stat-lbl">Reviews</div><div class="hd-stat-val">${h.reviews_count || 0}</div></div>
        <div class="hd-stat-item"><div class="hd-stat-lbl">Hostel ID</div><div class="hd-stat-val" style="font-size:16px;">#${h.id}</div></div>
        <div class="hd-stat-item"><div class="hd-stat-lbl">Coordinates</div><div class="hd-stat-val" style="font-size:13px;color:${hasCoords?'var(--accent-green)':'var(--ink-30)'};">${hasCoords?'📍 Set':'Not Set'}</div></div>
        <div class="hd-stat-item"><div class="hd-stat-lbl">Status</div><div class="hd-stat-val" style="font-size:14px;">${isVerified?'<span style="color:var(--accent-green)">✅ Verified</span>':'<span style="color:var(--accent-amber)">⏳ Pending</span>'}</div></div>`;

    const ownerSection = document.getElementById('hd-owner-section');
    if (h.owner_name) {
        const ownerVerifBadge = h.owner_verif_status === 'approved'
            ? '<span style="padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;background:#dcfce7;color:#16a34a;">✓ Verified Owner</span>'
            : (h.owner_verif_status === 'pending'
                ? '<span style="padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;background:#fef9c3;color:#a16207;">⏳ Pending</span>'
                : '<span style="padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;background:#fee2e2;color:#dc2626;">❌ Not Verified</span>');
        const joinDate = h.owner_joined ? new Date(h.owner_joined).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'}) : 'Unknown';
        ownerSection.innerHTML = `
            <div class="hd-owner-card">
                <div class="hd-owner-av">${(h.owner_name||'?').charAt(0).toUpperCase()}</div>
                <div style="flex:1;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                        <div class="hd-owner-name">${h.owner_name}</div>${ownerVerifBadge}
                    </div>
                    <div class="hd-owner-meta">
                        ${h.owner_email ? `<div class="hd-owner-row">📧 <strong>${h.owner_email}</strong></div>` : ''}
                        ${h.owner_phone ? `<div class="hd-owner-row">📱 <strong>${h.owner_phone}</strong></div>` : ''}
                        ${h.owner_cnic  ? `<div class="hd-owner-row">🆔 CNIC: <strong>${h.owner_cnic}</strong></div>` : ''}
                        <div class="hd-owner-row">📅 Joined: <strong>${joinDate}</strong></div>
                    </div>
                </div>
            </div>`;
    } else {
        ownerSection.innerHTML = `
            <div class="hd-no-owner">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                <div><div style="font-weight:600;">No Owner Linked</div><div style="font-size:12px;margin-top:2px;">This hostel has not been linked to an owner account yet.</div></div>
            </div>`;
    }

    const coordText = (h.latitude && h.latitude != 0)
        ? `${parseFloat(h.latitude).toFixed(5)}, ${parseFloat(h.longitude).toFixed(5)}`
        : 'Not set';
    document.getElementById('hd-details-section').innerHTML = `
        <div style="background:var(--bg-page);padding:12px 14px;border-radius:9px;border:1px solid var(--border);"><div style="font-size:10.5px;color:var(--ink-60);margin-bottom:3px;font-weight:600;">AREA</div><div style="font-size:13px;font-weight:600;">${h.area || '—'}</div></div>
        <div style="background:var(--bg-page);padding:12px 14px;border-radius:9px;border:1px solid var(--border);"><div style="font-size:10.5px;color:var(--ink-60);margin-bottom:3px;font-weight:600;">GENDER POLICY</div><div style="font-size:13px;font-weight:600;">${h.gender_allowed === 'male' ? '👨 Male Only' : (h.gender_allowed === 'female' ? '👩 Female Only' : '👥 Both Genders')}</div></div>
        <div style="background:var(--bg-page);padding:12px 14px;border-radius:9px;border:1px solid var(--border);"><div style="font-size:10.5px;color:var(--ink-60);margin-bottom:3px;font-weight:600;">COORDINATES</div><div style="font-size:12px;font-weight:600;font-family:monospace;color:${(h.latitude && h.latitude!=0)?'var(--accent-green)':'var(--ink-30)'};">${coordText}</div></div>
        <div style="background:var(--bg-page);padding:12px 14px;border-radius:9px;border:1px solid var(--border);"><div style="font-size:10.5px;color:var(--ink-60);margin-bottom:3px;font-weight:600;">LISTING STATUS</div><div style="font-size:13px;font-weight:600;color:${isVerified?'var(--accent-green)':'var(--accent-amber)'};">${isVerified ? '✅ Verified & Live' : '⏳ Pending Review'}</div></div>`;

    let actionsHTML = `<button class="hd-back-btn" style="background:#f1f5f9;color:var(--ink);border-color:var(--border);" onclick="closeHostelDetail()">← Close</button>`;
    if (!isVerified) {
        actionsHTML += `
            <form method="POST" style="display:inline">
                <input type="hidden" name="hostel_id" value="${h.id}">
                <input type="hidden" name="action" value="approve">
                <button type="submit" name="verify_hostel" class="btn btn-success" style="padding:8px 20px;">✅ Approve</button>
            </form>
            <form method="POST" style="display:inline">
                <input type="hidden" name="hostel_id" value="${h.id}">
                <input type="hidden" name="action" value="reject">
                <button type="submit" name="verify_hostel" class="btn btn-danger" style="padding:8px 20px;">❌ Reject</button>
            </form>`;
    }
    actionsHTML += `
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this hostel permanently?')">
            <input type="hidden" name="hostel_id" value="${h.id}">
            <button type="submit" name="delete_hostel" class="btn btn-danger" style="padding:8px 16px;">🗑️ Delete</button>
        </form>`;

    document.getElementById('hd-actions').innerHTML = actionsHTML;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeHostelDetail(event) {
    if (event && event.target !== document.getElementById('hostelDetailOverlay')) return;
    document.getElementById('hostelDetailOverlay').classList.remove('open');
    document.body.style.overflow = '';
}

// ══ GOOGLE MAP ══
function loadGoogleMap() {
    if (window._leafletMap) { window._leafletMap.remove(); window._leafletMap = null; }
    setMapStatus('loading', 'Google Maps is loading…');
    const mapDiv = document.getElementById('hostel-map');
    mapDiv.innerHTML = '<div id="gmap-inner" style="width:100%;height:460px;border-radius:14px;overflow:hidden"></div>';
    document.getElementById('map-legend').style.display = '';
    if (document.getElementById('gmaps-script')) document.getElementById('gmaps-script').remove();
    const script = document.createElement('script');
    script.id = 'gmaps-script';
    script.src = `https://maps.googleapis.com/maps/api/js?key=${_gmk}&callback=initGoogleMap`;
    script.onerror = () => setMapStatus('error', 'Map could not load. Check internet connection.');
    document.head.appendChild(script);
}

function initGoogleMap() {
    setMapStatus('ok', 'Google Maps connected successfully');
    const map = new google.maps.Map(document.getElementById('gmap-inner'), {
        zoom: 6, center: { lat: 30.3753, lng: 69.3451 },
        mapTypeControl: true, streetViewControl: true, fullscreenControl: true
    });
    const infoWindow = new google.maps.InfoWindow();
    const bounds = new google.maps.LatLngBounds();
    let hasMarkers = false;
    hostelData.forEach(h => {
        let lat = parseFloat(h.latitude), lng = parseFloat(h.longitude);
        const hasCoords = lat && lng;
        if (!hasCoords) { lat = 30.3753 + (Math.random()-.5)*2; lng = 69.3451 + (Math.random()-.5)*2; }
        const pinColor = hasCoords ? (h.is_verified==1?'#22c55e':'#f59e0b') : '#4e8bff';
        const marker = new google.maps.Marker({
            position:{lat,lng}, map, title:h.name,
            icon:{path:google.maps.SymbolPath.CIRCLE,scale:11,fillColor:pinColor,fillOpacity:1,strokeColor:'#ffffff',strokeWeight:2.5}
        });
        marker.addListener('click',()=>{
            infoWindow.setContent(`<div style="font-family:'DM Sans',sans-serif;padding:4px;min-width:180px"><div style="font-weight:700;font-size:14px;margin-bottom:4px">${h.name}</div><div style="font-size:12px;color:#6b7694;margin-bottom:4px">📍 ${h.area}</div><div style="font-size:13px;font-weight:700;color:#4e8bff;margin-bottom:6px">Rs ${parseInt(h.min_price).toLocaleString()}/mo</div><div style="font-size:12px">⭐ ${parseFloat(h.rating||0).toFixed(1)}</div><div style="margin-top:6px"><span style="background:${h.is_verified==1?'#dcfce7':'#fef9c3'};color:${h.is_verified==1?'#16a34a':'#a16207'};padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600">${h.is_verified==1?'Verified':'Pending'}</span></div></div>`);
            infoWindow.open(map,marker);
        });
        bounds.extend({lat,lng}); hasMarkers=true;
    });
    if(hasMarkers){map.fitBounds(bounds); if(hostelData.length===1)map.setZoom(14);}
    map.addListener('click',(e)=>{
        const lat=e.latLng.lat().toFixed(7), lng=e.latLng.lng().toFixed(7);
        setClickedCoords(lat,lng);
    });
    window._googleMap=map;
}

// ══ LEAFLET MAP ══
function loadLeafletMap() {
    const ph=document.getElementById('map-placeholder'); if(ph)ph.remove();
    document.getElementById('map-legend').style.display='';
    const mapDiv=document.getElementById('hostel-map');
    if(mapDiv.querySelector('#leaflet-inner')) return;
    mapDiv.innerHTML='<div id="leaflet-inner" style="height:460px;border-radius:14px;overflow:hidden"></div>';
    if(window._leafletMap){window._leafletMap.remove(); window._leafletMap=null;}
    const map=L.map('leaflet-inner').setView([30.3753,69.3451],6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors',maxZoom:18}).addTo(map);
    const mkIcon=(color)=>L.divIcon({className:'',html:`<div style="background:${color};width:16px;height:16px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.35)"></div>`,iconSize:[16,16],iconAnchor:[8,8]});
    const bounds=[];
    hostelData.forEach(h=>{
        let lat=parseFloat(h.latitude),lng=parseFloat(h.longitude);
        const hasCoords=lat&&lng;
        if(!hasCoords){lat=30.3753+(Math.random()-.5)*2; lng=69.3451+(Math.random()-.5)*2;}
        const color=!hasCoords?'#4e8bff':(h.is_verified==1?'#22c55e':'#f59e0b');
        const marker=L.marker([lat,lng],{icon:mkIcon(color)}).addTo(map);
        marker.bindPopup(`<div style="font-family:'DM Sans',sans-serif;min-width:160px"><div style="font-weight:700;font-size:14px">${h.name}</div><div style="font-size:12px;color:#6b7694">📍 ${h.area}</div><div style="font-weight:700;color:#4e8bff;margin:4px 0">Rs ${parseInt(h.min_price).toLocaleString()}/mo</div><span style="background:${h.is_verified==1?'#dcfce7':'#fef9c3'};color:${h.is_verified==1?'#16a34a':'#a16207'};padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600">${h.is_verified==1?'Verified':'Pending'}</span></div>`);
        bounds.push([lat,lng]);
    });
    if(bounds.length>1)map.fitBounds(bounds,{padding:[40,40]});
    else if(bounds.length===1)map.setView(bounds[0],13);
    map.on('click',(e)=>{
        const lat=e.latlng.lat.toFixed(7), lng=e.latlng.lng.toFixed(7);
        setClickedCoords(lat,lng);
    });
    setMapStatus('ok','OpenStreetMap (Free) — loaded successfully');
    window._leafletMap=map;
}

function setClickedCoords(lat,lng){
    if(document.getElementById('addHlat')) document.getElementById('addHlat').value=lat;
    if(document.getElementById('addHlng')) document.getElementById('addHlng').value=lng;
    if(document.getElementById('editHostelModal')?.classList.contains('open')){
        document.getElementById('editHlat').value=lat;
        document.getElementById('editHlng').value=lng;
    }
    if(document.getElementById('editCoordsModal')?.classList.contains('open')){
        document.getElementById('coordsLat').value=lat;
        document.getElementById('coordsLng').value=lng;
    }
}

function setMapStatus(type,msg){
    const el=document.getElementById('apiStatus');
    const colors={ok:'#22c55e',error:'#ef4444',loading:'#f59e0b'};
    el.innerHTML=`<div class="map-status-dot" style="background:${colors[type]||'#94a3b8'};"></div><span class="map-status-text">${msg}</span>`;
}

// ══ PANEL NAVIGATION ══
const pageTitles={
    overview:['Dashboard Overview','HostelHunt Control Panel — Full System View'],
    verify:['Listing Verification','Approve or reject new hostel submissions'],
    hostels:['Hostel Management','View, edit and manage all listings'],
    map:['Map & Location Management','Interactive map with all hostel locations'],
    users:['User Management','Manage students and hostel owners'],
    reviews:['Reviews & Ratings','Monitor and moderate student reviews'],
    complaints:['Complaint Management','Track and resolve all support tickets'],
    payments:['Payment Management','Verify transactions and monitor revenue'],
    bookings:['Visit Booking Management','Monitor all hostel visit bookings'],
    safety:['Safety Score Management','Update area-wise safety data'],
    analytics:['Reports & Analytics','Real-time platform statistics and insights'],
    notifications:['Notifications','Send system-wide announcements'],
    settings:['System Settings','Platform configuration and password update'],
    owner_verifications:['Owner Verifications','Approve or reject owner verification requests'],
};

function showPanel(id,btn){
    document.querySelectorAll('.panel').forEach(p=>p.classList.remove('active'));
    const panel=document.getElementById('panel-'+id);
    if(panel)panel.classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
    if(btn)btn.classList.add('active');
    if(pageTitles[id]){
        document.getElementById('pageTitle').textContent=pageTitles[id][0];
        document.getElementById('pageSubtitle').textContent=pageTitles[id][1];
    }
    if(window.innerWidth<1000)closeSidebar();
    window.scrollTo({top:0,behavior:'smooth'});
}

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('overlay').classList.remove('show');}

function switchTab(btn,tabId){
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-students').style.display=tabId==='tab-students'?'':'none';
    document.getElementById('tab-owners').style.display=tabId==='tab-owners'?'':'none';
}

function filterAdminHostels(){
    const q=document.getElementById('adminHostelSearch').value.toLowerCase();
    document.querySelectorAll('#adminHostelTable tbody tr').forEach(r=>{
        r.style.display=(r.dataset.name||'').includes(q)?'':'none';
    });
}

function downloadHostelList(){
    const lines=[['#','Hostel Name','Owner','Area','Min Price','Rating','Reviews','Status'].join(',')];
    <?php foreach($hostels as $i => $h): ?>
    lines.push([
        '<?= $i+1 ?>',
        '"<?= addslashes(htmlspecialchars($h['name'])) ?>"',
        '"<?= addslashes(htmlspecialchars($h['owner_name'] ?? '—')) ?>"',
        '"<?= addslashes(htmlspecialchars($h['area'])) ?>"',
        '<?= $h['min_price'] ?>',
        '<?= number_format($h['rating'],1) ?>',
        '<?= $h['reviews_count'] ?>',
        '"<?= $h['is_verified']?'Verified':'Pending' ?>"'
    ].join(','));
    <?php endforeach; ?>
    const csv=lines.join('\n');
    const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
    const link=document.createElement('a');
    link.href=URL.createObjectURL(blob);
    link.download='HostelHunt_Hostels_<?= date('Y-m-d') ?>.csv';
    link.click();
}

// ══ SAFETY SCORE FORM ══
function editSafety(s){
    document.getElementById('editSafetyId').value   = s.id;
    document.getElementById('editAreaName').value   = s.area_name;
    document.getElementById('editSafetyScore').value= s.safety_score;
    document.getElementById('editCrimeLevel').value = s.crime_rate_level;
    document.getElementById('editLighting').value   = s.lighting_score;
    document.getElementById('editFemale').value     = s.female_friendly_score;
    document.getElementById('safetyFormTitle').textContent = ' Update Safety Score';
    document.getElementById('safetySubmitBtn').textContent = 'Update Safety Score';
    document.getElementById('safetyResetBtn').style.display = '';
    document.getElementById('safetyForm').scrollIntoView({behavior:'smooth',block:'start'});
}

function resetSafetyForm(){
    document.getElementById('editSafetyId').value = '0';
    document.getElementById('editAreaName').value = '';
    document.getElementById('editSafetyScore').value = '';
    document.getElementById('editCrimeLevel').value = 'low';
    document.getElementById('editLighting').value = '';
    document.getElementById('editFemale').value = '';
    document.getElementById('safetyFormTitle').textContent = 'Add Safety Score';
    document.getElementById('safetySubmitBtn').textContent = 'Save Safety Score';
    document.getElementById('safetyResetBtn').style.display = 'none';
}

// ══ MODALS ══
function openModal(id){
    document.getElementById(id).classList.add('open');
    document.getElementById('modalOverlay').classList.add('show');
}
function closeModal(id){
    document.getElementById(id).classList.remove('open');
    document.getElementById('modalOverlay').classList.remove('show');
}
document.getElementById('modalOverlay').addEventListener('click',function(){
    document.querySelectorAll('.modal').forEach(m=>m.classList.remove('open'));
    this.classList.remove('show');
});

// ══ EDIT HOSTEL MODAL ══
function openEditHostel(id, name, area, price, lat, lng) {
    document.getElementById('editHid').value    = id;
    document.getElementById('editHname').value  = name;
    document.getElementById('editHarea').value  = area;
    document.getElementById('editHprice').value = price;
    document.getElementById('editHlat').value   = lat;
    document.getElementById('editHlng').value   = lng;
    openModal('editHostelModal');
}

// ══ EDIT COORDS MODAL ══
function openCoordsModal(id, name, area, lat, lng){
    document.getElementById('coordsHid').value        = id;
    document.getElementById('coordsHostelName').textContent = name;
    document.getElementById('coordsHostelArea').textContent = '📍 ' + area;
    document.getElementById('coordsLat').value = (lat && lat !== '0' && lat !== '') ? lat : '';
    document.getElementById('coordsLng').value = (lng && lng !== '0' && lng !== '') ? lng : '';
    openModal('editCoordsModal');
}

// ══ CHANGE 3: Edit User Modal — role param add kiya ══
function openEditUser(id, name, email, phone, role) {
    document.getElementById('editUserId').value    = id;
    document.getElementById('editUserName').value  = name;
    document.getElementById('editUserEmail').value = email;
    document.getElementById('editUserPhone').value = phone || '';
    // role select mein current role set karo
    document.getElementById('editUserRole').value  = role || 'student';
    openModal('editUserModal');
}

// ══ EDIT REVIEW MODAL ══
function openReviewEdit(id, rating, comment){
    document.getElementById('editRid').value      = id;
    document.getElementById('editRrating').value  = rating;
    document.getElementById('editRcomment').value = comment;
    openModal('editReviewModal');
}

// Close detail overlay with Escape key
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
        const overlay = document.getElementById('hostelDetailOverlay');
        if(overlay.classList.contains('open')){
            overlay.classList.remove('open');
            document.body.style.overflow = '';
        }
    }
});
</script>
</body>
</html>
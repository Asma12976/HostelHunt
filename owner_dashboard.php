<?php
// ══════════════════════════════════════════════════════════
//  HostelHunt — Owner Dashboard
//  owner_dashboard.php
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
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header('Location: login.php?msg=Owner+access+required');
    exit;
}

$owner_id = $_SESSION['user_id'];

$ostmt = $pdo->prepare("SELECT u.*, od.cnic, od.hostel_name as reg_hostel_name, od.cnic_image, od.hostel_proof_image, od.business_license, od.verification_status, od.verification_message FROM users u LEFT JOIN owner_details od ON od.user_id=u.id WHERE u.id=?");
$ostmt->execute([$owner_id]);
$owner = $ostmt->fetch(PDO::FETCH_ASSOC);

if (!$owner) {
    session_destroy();
    header('Location: login.php?msg=Invalid+Owner+Session');
    exit;
}

$verification_status  = $owner['verification_status'] ?? 'pending';
$verification_message = $owner['verification_message'] ?? '';

// ══════════════════════════════════════════════════════════
//  ENSURE COLUMNS & TABLES
// ══════════════════════════════════════════════════════════
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS owner_id INT DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS gender_allowed ENUM('male','female','both') DEFAULT 'both'"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE hostels ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE complaints ADD COLUMN IF NOT EXISTS reply TEXT DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE complaints ADD COLUMN IF NOT EXISTS reply_at TIMESTAMP NULL DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS cnic_image VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS hostel_proof_image VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS business_license VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verification_status ENUM('pending','approved','rejected') DEFAULT 'pending'"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verification_message TEXT DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE owner_details ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_verified_owner TINYINT DEFAULT 0"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS owner_notifications (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, message TEXT, is_read TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS owner_logs (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, action VARCHAR(255), detail TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS student_notifications (id INT AUTO_INCREMENT PRIMARY KEY, student_id INT, message TEXT, is_read TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS owner_verification_requests (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT, cnic_image VARCHAR(255), hostel_proof_image VARCHAR(255), business_license VARCHAR(255), status ENUM('pending','approved','rejected') DEFAULT 'pending', admin_comment TEXT, requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at TIMESTAMP NULL)"); } catch(Exception $e){}
try { $pdo->exec("CREATE TABLE IF NOT EXISTS staff (id INT AUTO_INCREMENT PRIMARY KEY, hostel_id INT, staff_name VARCHAR(100), role VARCHAR(100), image_url TEXT, is_available BOOLEAN DEFAULT 1, FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE)"); } catch(Exception $e){}

// ══════════════════════════════════════════════════════════
//  POST HANDLERS
// ══════════════════════════════════════════════════════════

$msg = ''; $msg_type = '';

// ─── Submit Verification Documents ───────────────────────────
if (isset($_POST['submit_verification'])) {
    $upload_dir = 'uploads/verification/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $cnic_path    = $owner['cnic_image'] ?? '';
    $proof_path   = $owner['hostel_proof_image'] ?? '';
    $license_path = $owner['business_license'] ?? '';

    if (isset($_FILES['cnic_image']) && $_FILES['cnic_image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['cnic_image']['name'], PATHINFO_EXTENSION);
        $filename = 'cnic_' . $owner_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['cnic_image']['tmp_name'], $upload_dir . $filename))
            $cnic_path = $upload_dir . $filename;
    }
    if (isset($_FILES['hostel_proof_image']) && $_FILES['hostel_proof_image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['hostel_proof_image']['name'], PATHINFO_EXTENSION);
        $filename = 'proof_' . $owner_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['hostel_proof_image']['tmp_name'], $upload_dir . $filename))
            $proof_path = $upload_dir . $filename;
    }
    if (isset($_FILES['business_license']) && $_FILES['business_license']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['business_license']['name'], PATHINFO_EXTENSION);
        $filename = 'license_' . $owner_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['business_license']['tmp_name'], $upload_dir . $filename))
            $license_path = $upload_dir . $filename;
    }

    if ($cnic_path && $proof_path) {
        $pdo->prepare("UPDATE owner_details SET cnic_image=?, hostel_proof_image=?, business_license=?, verification_status='pending', verification_message=NULL, verified_at=NULL WHERE user_id=?")
            ->execute([$cnic_path, $proof_path, $license_path, $owner_id]);
        $pdo->prepare("INSERT INTO owner_verification_requests (owner_id, cnic_image, hostel_proof_image, business_license, status) VALUES (?,?,?,?,'pending')")
            ->execute([$owner_id, $cnic_path, $proof_path, $license_path]);
        $ostmt->execute([$owner_id]);
        $owner = $ostmt->fetch(PDO::FETCH_ASSOC);
        $verification_status = 'pending';
        $msg = 'Documents submitted for verification! Admin will review soon.'; $msg_type = 'success';
    } else {
        $msg = 'Please upload at least CNIC and Hostel Proof documents.'; $msg_type = 'error';
    }
}

// ── Add Hostel ────────────────────────────────────────────
if (isset($_POST['add_hostel'])) {
    if ($verification_status !== 'approved') {
        $msg = 'Your account is not verified yet. Please complete verification first.'; $msg_type = 'error';
    } else {
        $name      = trim($_POST['h_name']);
        $area      = trim($_POST['h_area']);
        $area_slug = strtolower(str_replace(' ', '-', $area));
        $min_price = intval($_POST['h_price']);
        $gender    = $_POST['h_gender'];
        $lat       = floatval($_POST['h_lat'] ?? 0);
        $lng       = floatval($_POST['h_lng'] ?? 0);
        $desc      = trim($_POST['h_desc'] ?? '');

        $pdo->prepare("INSERT INTO hostels (name, area, area_slug, min_price, gender_allowed, latitude, longitude, description, owner_id, is_verified, rating, reviews_count) VALUES (?,?,?,?,?,?,?,?,?,0,0,0)")
            ->execute([$name, $area, $area_slug, $min_price, $gender, $lat, $lng, $desc, $owner_id]);
        $new_hid = $pdo->lastInsertId();

        if (isset($_FILES['h_image']) && $_FILES['h_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/hostels/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $file_ext  = pathinfo($_FILES['h_image']['name'], PATHINFO_EXTENSION);
            $file_name = 'hostel_' . $new_hid . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['h_image']['tmp_name'], $file_path))
                $pdo->prepare("INSERT INTO hostel_images (hostel_id, image_url, is_main) VALUES (?,?,1)")->execute([$new_hid, $file_path]);
        } elseif (!empty($_POST['h_image_url'])) {
            $pdo->prepare("INSERT INTO hostel_images (hostel_id, image_url, is_main) VALUES (?,?,1)")->execute([$new_hid, trim($_POST['h_image_url'])]);
        }

        $pdo->prepare("INSERT INTO owner_logs (owner_id, action, detail) VALUES (?,?,?)")->execute([$owner_id, 'add_hostel', "Added hostel: $name"]);
        $msg = 'Hostel listing submitted for admin verification!'; $msg_type = 'success';
    }
}

// ── Update Hostel ─────────────────────────────────────────
if (isset($_POST['update_hostel'])) {
    $hid   = intval($_POST['hostel_id']);
    $name  = trim($_POST['h_name']);
    $area  = trim($_POST['h_area']);
    $price = intval($_POST['h_price']);
    $lat   = floatval($_POST['h_lat'] ?? 0);
    $lng   = floatval($_POST['h_lng'] ?? 0);
    $desc  = trim($_POST['h_desc'] ?? '');
    $pdo->prepare("UPDATE hostels SET name=?, area=?, min_price=?, latitude=?, longitude=?, description=? WHERE id=? AND owner_id=?")
        ->execute([$name, $area, $price, $lat, $lng, $desc, $hid, $owner_id]);

    if (isset($_FILES['h_image']) && $_FILES['h_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/hostels/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_ext  = pathinfo($_FILES['h_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'hostel_' . $hid . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['h_image']['tmp_name'], $file_path)) {
            $pdo->prepare("DELETE FROM hostel_images WHERE hostel_id=? AND is_main=1")->execute([$hid]);
            $pdo->prepare("INSERT INTO hostel_images (hostel_id, image_url, is_main) VALUES (?,?,1)")->execute([$hid, $file_path]);
        }
    } elseif (!empty($_POST['h_image_url'])) {
        $pdo->prepare("DELETE FROM hostel_images WHERE hostel_id=? AND is_main=1")->execute([$hid]);
        $pdo->prepare("INSERT INTO hostel_images (hostel_id, image_url, is_main) VALUES (?,?,1)")->execute([$hid, trim($_POST['h_image_url'])]);
    }

    $pdo->prepare("INSERT INTO owner_logs (owner_id, action, detail) VALUES (?,?,?)")->execute([$owner_id, 'update_hostel', "Updated hostel ID: $hid"]);
    $msg = 'Hostel updated successfully!'; $msg_type = 'success';
}

// ── Delete Hostel ─────────────────────────────────────────
if (isset($_POST['delete_hostel'])) {
    $hid = intval($_POST['hostel_id']);
    $pdo->prepare("DELETE FROM hostels WHERE id=? AND owner_id=?")->execute([$hid, $owner_id]);
    $msg = 'Hostel listing removed.'; $msg_type = 'success';
}

// ════ FIX: Update Owner Hostel Coordinates (Map Location Save) ════
if (isset($_POST['update_owner_coords'])) {
    $hid = intval($_POST['hostel_id']);
    $lat = floatval($_POST['latitude']);
    $lng = floatval($_POST['longitude']);

    // Verify this hostel belongs to the logged-in owner
    $check = $pdo->prepare("SELECT id, name FROM hostels WHERE id=? AND owner_id=?");
    $check->execute([$hid, $owner_id]);
    $hostel_row = $check->fetch(PDO::FETCH_ASSOC);

    if ($hostel_row) {
        $pdo->prepare("UPDATE hostels SET latitude=?, longitude=? WHERE id=? AND owner_id=?")
            ->execute([$lat, $lng, $hid, $owner_id]);
        $pdo->prepare("INSERT INTO owner_logs (owner_id, action, detail) VALUES (?,?,?)")
            ->execute([$owner_id, 'update_location', "Location updated for hostel: {$hostel_row['name']} → Lat: $lat, Lng: $lng"]);
        $msg      = '📍 Location saved successfully for "' . htmlspecialchars($hostel_row['name']) . '"! (Lat: ' . $lat . ', Lng: ' . $lng . ')';
        $msg_type = 'success';
    } else {
        $msg      = 'Unauthorized: This hostel does not belong to your account.';
        $msg_type = 'error';
    }
}

// ── Add Room ──────────────────────────────────────────────
if (isset($_POST['add_room'])) {
    $hid       = intval($_POST['r_hostel_id']);
    $room_name = trim($_POST['r_name']);
    $room_type = $_POST['r_type'];
    $category  = $_POST['r_category'];
    $price     = intval($_POST['r_price']);
    $img       = '';

    if (isset($_FILES['r_image']) && $_FILES['r_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/rooms/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_ext  = pathinfo($_FILES['r_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'room_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['r_image']['tmp_name'], $file_path)) $img = $file_path;
    } elseif (!empty($_POST['r_image_url'])) {
        $img = trim($_POST['r_image_url']);
    }

    $check = $pdo->prepare("SELECT id FROM hostels WHERE id=? AND owner_id=?");
    $check->execute([$hid, $owner_id]);
    if ($check->fetch()) {
        $pdo->prepare("INSERT INTO rooms (hostel_id, room_name, room_type, category, price_night, image_url) VALUES (?,?,?,?,?,?)")
            ->execute([$hid, $room_name, $room_type, $category, $price, $img]);
        $msg = 'Room added successfully!'; $msg_type = 'success';
    } else {
        $msg = 'Unauthorized action.'; $msg_type = 'error';
    }
}

// ── Delete Room ───────────────────────────────────────────
if (isset($_POST['delete_room'])) {
    $rid = intval($_POST['room_id']);
    $pdo->prepare("DELETE r FROM rooms r JOIN hostels h ON h.id=r.hostel_id WHERE r.id=? AND h.owner_id=?")->execute([$rid, $owner_id]);
    $msg = 'Room deleted.'; $msg_type = 'success';
}

// ── Add Staff ─────────────────────────────────────────────
if (isset($_POST['add_staff'])) {
    $hid        = intval($_POST['s_hostel_id']);
    $staff_name = trim($_POST['s_name']);
    $role       = trim($_POST['s_role']);
    $available  = isset($_POST['s_available']) ? 1 : 0;
    $img        = '';

    if (isset($_FILES['s_image']) && $_FILES['s_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/staff/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_ext  = pathinfo($_FILES['s_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'staff_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['s_image']['tmp_name'], $file_path)) $img = $file_path;
    } elseif (!empty($_POST['s_image_url'])) {
        $img = trim($_POST['s_image_url']);
    }

    $check = $pdo->prepare("SELECT id FROM hostels WHERE id=? AND owner_id=?");
    $check->execute([$hid, $owner_id]);
    if ($check->fetch()) {
        $pdo->prepare("INSERT INTO staff (hostel_id, staff_name, role, image_url, is_available) VALUES (?,?,?,?,?)")
            ->execute([$hid, $staff_name, $role, $img, $available]);
        $pdo->prepare("INSERT INTO owner_logs (owner_id, action, detail) VALUES (?,?,?)")->execute([$owner_id, 'add_staff', "Added staff: $staff_name"]);
        $msg = 'Staff member added successfully!'; $msg_type = 'success';
    } else {
        $msg = 'Unauthorized action.'; $msg_type = 'error';
    }
}

// ── Delete Staff ──────────────────────────────────────────
if (isset($_POST['delete_staff'])) {
    $sid = intval($_POST['staff_id']);
    $pdo->prepare("DELETE s FROM staff s JOIN hostels h ON h.id=s.hostel_id WHERE s.id=? AND h.owner_id=?")->execute([$sid, $owner_id]);
    $msg = 'Staff member removed.'; $msg_type = 'success';
}

// ── Confirm / Cancel Booking ──────────────────────────────
if (isset($_POST['update_booking'])) {
    $bid    = intval($_POST['booking_id']);
    $status = $_POST['booking_status'];
    $pdo->prepare("UPDATE bookings b JOIN hostels h ON h.id=b.hostel_id SET b.status=? WHERE b.id=? AND h.owner_id=?")->execute([$status, $bid, $owner_id]);

    $notif_stmt = $pdo->prepare("SELECT b.student_id, h.name as hostel_name FROM bookings b JOIN hostels h ON h.id=b.hostel_id WHERE b.id=?");
    $notif_stmt->execute([$bid]);
    $booking_info = $notif_stmt->fetch();
    if ($booking_info) {
        $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)")
            ->execute([$booking_info['student_id'], "Your booking for {$booking_info['hostel_name']} has been {$status} by the owner."]);
    }
    $msg = 'Booking status updated!'; $msg_type = 'success';
}

// ── Update Complaint ──────────────────────────────────────
if (isset($_POST['update_complaint'])) {
    $cid   = intval($_POST['complaint_id']);
    $st    = $_POST['complaint_status'];
    $reply = trim($_POST['complaint_reply'] ?? '');

    if ($reply) {
        $pdo->prepare("UPDATE complaints c JOIN hostels h ON h.id=c.hostel_id SET c.status=?, c.reply=?, c.reply_at=NOW() WHERE c.id=? AND h.owner_id=?")->execute([$st, $reply, $cid, $owner_id]);
        $notif_stmt = $pdo->prepare("SELECT c.student_id, c.subject, h.name as hostel_name FROM complaints c JOIN hostels h ON h.id=c.hostel_id WHERE c.id=?");
        $notif_stmt->execute([$cid]);
        $complaint_info = $notif_stmt->fetch();
        if ($complaint_info) {
            $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)")
                ->execute([$complaint_info['student_id'], "Owner replied to your complaint '{$complaint_info['subject']}' for {$complaint_info['hostel_name']}: " . substr($reply, 0, 100) . (strlen($reply) > 100 ? '...' : '')]);
        }
    } else {
        $pdo->prepare("UPDATE complaints c JOIN hostels h ON h.id=c.hostel_id SET c.status=? WHERE c.id=? AND h.owner_id=?")->execute([$st, $cid, $owner_id]);
    }
    $msg = 'Complaint status updated!'; $msg_type = 'success';
}

// ── Verify Payment ────────────────────────────────────────
if (isset($_POST['verify_payment'])) {
    $pid    = intval($_POST['payment_id']);
    $action = $_POST['pay_action'];
    $st     = $action === 'approve' ? 'success' : 'failed';
    $pdo->prepare("UPDATE payments SET status=? WHERE id=?")->execute([$st, $pid]);

    $notif_stmt = $pdo->prepare("SELECT p.student_id, p.amount, h.name as hostel_name FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN hostels h ON h.id=b.hostel_id WHERE p.id=?");
    $notif_stmt->execute([$pid]);
    $payment_info = $notif_stmt->fetch();
    if ($payment_info) {
        $status_text = $st === 'success' ? 'approved' : 'rejected';
        $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)")
            ->execute([$payment_info['student_id'], "Your payment of Rs. " . number_format($payment_info['amount']) . " for {$payment_info['hostel_name']} has been {$status_text} by the owner."]);
    }
    $msg = 'Payment ' . ($action === 'approve' ? 'verified' : 'rejected') . '.'; $msg_type = 'success';
}

// ── Update Profile ────────────────────────────────────────
if (isset($_POST['update_profile'])) {
    $fname = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $cnic  = trim($_POST['cnic']);
    $hname = trim($_POST['hostel_name_reg']);
    $pdo->prepare("UPDATE users SET full_name=?, phone=? WHERE id=?")->execute([$fname, $phone, $owner_id]);
    $pdo->prepare("UPDATE owner_details SET cnic=?, hostel_name=? WHERE user_id=?")->execute([$cnic, $hname, $owner_id]);
    $ostmt->execute([$owner_id]);
    $owner = $ostmt->fetch(PDO::FETCH_ASSOC);
    $msg = 'Profile updated successfully!'; $msg_type = 'success';
}

// ── Update Password ───────────────────────────────────────
if (isset($_POST['update_password'])) {
    $old = $_POST['old_pass'];
    $new = $_POST['new_pass'];
    $con = $_POST['confirm_pass'];
    if ($new !== $con) {
        $msg = 'New passwords do not match.'; $msg_type = 'error';
    } elseif (!password_verify($old, $owner['password'])) {
        $msg = 'Current password is incorrect.'; $msg_type = 'error';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $owner_id]);
        $msg = 'Password updated successfully!'; $msg_type = 'success';
    }
}

// ── Add Facility ──────────────────────────────────────────
if (isset($_POST['add_facility'])) {
    $hid   = intval($_POST['f_hostel_id']);
    $fname = trim($_POST['f_name']);
    $ficon = trim($_POST['f_icon']);
    $fdet  = trim($_POST['f_detail']);
    $check = $pdo->prepare("SELECT id FROM hostels WHERE id=? AND owner_id=?");
    $check->execute([$hid, $owner_id]);
    if ($check->fetch()) {
        $pdo->prepare("INSERT INTO hostel_facilities (hostel_id, facility_name, facility_icon, detail_text) VALUES (?,?,?,?)")->execute([$hid, $fname, $ficon, $fdet]);
        $msg = 'Facility added!'; $msg_type = 'success';
    }
}

// ── Delete Facility ───────────────────────────────────────
if (isset($_POST['delete_facility'])) {
    $fid = intval($_POST['facility_id']);
    $pdo->prepare("DELETE hf FROM hostel_facilities hf JOIN hostels h ON h.id=hf.hostel_id WHERE hf.id=? AND h.owner_id=?")->execute([$fid, $owner_id]);
    $msg = 'Facility removed.'; $msg_type = 'success';
}

// ── Save Contact Info ─────────────────────────────────────
if (isset($_POST['save_contact'])) {
    $hid      = intval($_POST['c_hostel_id']);
    $phone    = trim($_POST['c_phone']);
    $wp       = trim($_POST['c_whatsapp']);
    $email    = trim($_POST['c_email']);
    $checkin  = trim($_POST['c_checkin']);
    $checkout = trim($_POST['c_checkout']);
    $addr     = trim($_POST['c_address']);
    $check    = $pdo->prepare("SELECT id FROM hostels WHERE id=? AND owner_id=?");
    $check->execute([$hid, $owner_id]);
    if ($check->fetch()) {
        $pdo->prepare("INSERT INTO hostel_contacts (hostel_id, phone, whatsapp, email, checkin_time, checkout_time, address) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE phone=VALUES(phone),whatsapp=VALUES(whatsapp),email=VALUES(email),checkin_time=VALUES(checkin_time),checkout_time=VALUES(checkout_time),address=VALUES(address)")
            ->execute([$hid, $phone, $wp, $email, $checkin, $checkout, $addr]);
        $msg = 'Contact info saved!'; $msg_type = 'success';
    }
}

// ── Mark Notifications Read ───────────────────────────────
if (isset($_POST['mark_all_read'])) {
    $pdo->prepare("UPDATE owner_notifications SET is_read=1 WHERE owner_id=?")->execute([$owner_id]);
    $msg = 'All notifications marked as read.'; $msg_type = 'success';
}

// ══════════════════════════════════════════════════════════
//  FETCH DATA
// ══════════════════════════════════════════════════════════

$my_hostels_stmt = $pdo->prepare("SELECT h.*, hi.image_url FROM hostels h LEFT JOIN hostel_images hi ON hi.hostel_id=h.id AND hi.is_main=1 WHERE h.owner_id=? ORDER BY h.id DESC");
$my_hostels_stmt->execute([$owner_id]);
$my_hostels = $my_hostels_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fresh fetch after possible location update
$map_hostels_stmt = $pdo->prepare("SELECT id, name, area, latitude, longitude, is_verified FROM hostels WHERE owner_id=? ORDER BY id DESC");
$map_hostels_stmt->execute([$owner_id]);
$owner_map_hostels = $map_hostels_stmt->fetchAll(PDO::FETCH_ASSOC);
$first_map_hostel  = !empty($owner_map_hostels) ? $owner_map_hostels[0] : null;

$total_hostels    = count($my_hostels);
$verified_hostels = count(array_filter($my_hostels, fn($h) => $h['is_verified']));
$pending_hostels  = $total_hostels - $verified_hostels;

$rooms_stmt = $pdo->prepare("SELECT r.*, h.name as hostel_name FROM rooms r JOIN hostels h ON h.id=r.hostel_id WHERE h.owner_id=? ORDER BY h.id, r.id");
$rooms_stmt->execute([$owner_id]);
$rooms      = $rooms_stmt->fetchAll(PDO::FETCH_ASSOC);
$total_rooms = count($rooms);

$staff_stmt = $pdo->prepare("SELECT s.*, h.name as hostel_name FROM staff s JOIN hostels h ON h.id=s.hostel_id WHERE h.owner_id=? ORDER BY h.id, s.id");
$staff_stmt->execute([$owner_id]);
$staff_list  = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);
$total_staff = count($staff_list);

$bookings_stmt = $pdo->prepare("SELECT b.*, u.full_name as student_name, u.email as student_email, u.phone as student_phone, h.name as hostel_name, rm.room_name FROM bookings b JOIN users u ON u.id=b.student_id JOIN hostels h ON h.id=b.hostel_id LEFT JOIN rooms rm ON rm.id=b.room_id WHERE h.owner_id=? ORDER BY b.id DESC LIMIT 60");
$bookings_stmt->execute([$owner_id]);
$bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

$pending_bookings   = count(array_filter($bookings, fn($b) => $b['status'] === 'pending'));
$confirmed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed'));

$complaints_stmt = $pdo->prepare("SELECT c.*, u.full_name as student_name, h.name as hostel_name FROM complaints c JOIN users u ON u.id=c.student_id JOIN hostels h ON h.id=c.hostel_id WHERE h.owner_id=? ORDER BY c.created_at DESC LIMIT 50");
$complaints_stmt->execute([$owner_id]);
$complaints   = $complaints_stmt->fetchAll(PDO::FETCH_ASSOC);
$open_complaints = count(array_filter($complaints, fn($c) => $c['status'] === 'open'));

$reviews_stmt = $pdo->prepare("SELECT r.*, CASE WHEN r.is_anonymous=1 THEN 'Anonymous' ELSE u.full_name END as reviewer_name, h.name as hostel_name FROM reviews r LEFT JOIN users u ON u.id=r.student_id JOIN hostels h ON h.id=r.hostel_id WHERE h.owner_id=? ORDER BY r.created_at DESC LIMIT 50");
$reviews_stmt->execute([$owner_id]);
$reviews    = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);
$avg_rating = count($reviews) > 0 ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;

$payments_stmt = $pdo->prepare("SELECT p.*, u.full_name as student_name, h.name as hostel_name FROM payments p JOIN users u ON u.id=p.student_id JOIN bookings b ON b.id=p.booking_id JOIN hostels h ON h.id=b.hostel_id WHERE h.owner_id=? ORDER BY p.paid_at DESC LIMIT 50");
$payments_stmt->execute([$owner_id]);
$payments      = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);
$total_revenue = array_sum(array_column(array_filter($payments, fn($p) => $p['status'] === 'success'), 'amount'));
$pending_pay   = count(array_filter($payments, fn($p) => $p['status'] === 'pending'));

$facilities_stmt = $pdo->prepare("SELECT hf.*, h.name as hostel_name FROM hostel_facilities hf JOIN hostels h ON h.id=hf.hostel_id WHERE h.owner_id=? ORDER BY h.id, hf.id");
$facilities_stmt->execute([$owner_id]);
$facilities = $facilities_stmt->fetchAll(PDO::FETCH_ASSOC);

$contacts_stmt = $pdo->prepare("SELECT hc.*, h.name as hostel_name FROM hostel_contacts hc JOIN hostels h ON h.id=hc.hostel_id WHERE h.owner_id=?");
$contacts_stmt->execute([$owner_id]);
$contacts_map = [];
foreach ($contacts_stmt->fetchAll(PDO::FETCH_ASSOC) as $c) $contacts_map[$c['hostel_id']] = $c;

$notifs_stmt = $pdo->prepare("SELECT * FROM owner_notifications WHERE owner_id=? ORDER BY created_at DESC LIMIT 20");
$notifs_stmt->execute([$owner_id]);
$notifs       = $notifs_stmt->fetchAll(PDO::FETCH_ASSOC);
$unread_notifs = count(array_filter($notifs, fn($n) => !$n['is_read']));

$logs_stmt = $pdo->prepare("SELECT * FROM owner_logs WHERE owner_id=? ORDER BY created_at DESC LIMIT 20");
$logs_stmt->execute([$owner_id]);
$logs = $logs_stmt->fetchAll(PDO::FETCH_ASSOC);

$monthly_stmt = $pdo->prepare("SELECT DATE_FORMAT(p.paid_at,'%b') as month, SUM(p.amount) as total FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN hostels h ON h.id=b.hostel_id WHERE h.owner_id=? AND p.status='success' GROUP BY DATE_FORMAT(p.paid_at,'%Y-%m') ORDER BY p.paid_at ASC LIMIT 6");
$monthly_stmt->execute([$owner_id]);
$monthly = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

function sc($s) {
    return match($s) {
        'confirmed','success','resolved','active' => '#22c55e',
        'pending','open'                          => '#f59e0b',
        'cancelled','failed','rejected'           => '#ef4444',
        'in-progress'                             => '#8b5cf6',
        default                                   => '#94a3b8',
    };
}

// Panel to keep active after POST (so location panel stays open after save)
$active_panel = 'overview';
if (isset($_POST['update_owner_coords']))  $active_panel = 'maplocation';
if (isset($_POST['add_hostel']))           $active_panel = 'my_hostels';
if (isset($_POST['update_hostel']))        $active_panel = 'my_hostels';
if (isset($_POST['delete_hostel']))        $active_panel = 'my_hostels';
if (isset($_POST['add_room']))             $active_panel = 'rooms';
if (isset($_POST['delete_room']))          $active_panel = 'rooms';
if (isset($_POST['add_staff']))            $active_panel = 'staff';
if (isset($_POST['delete_staff']))         $active_panel = 'staff';
if (isset($_POST['add_facility']))         $active_panel = 'facilities';
if (isset($_POST['delete_facility']))      $active_panel = 'facilities';
if (isset($_POST['save_contact']))         $active_panel = 'contacts';
if (isset($_POST['update_booking']))       $active_panel = 'bookings';
if (isset($_POST['verify_payment']))       $active_panel = 'payments';
if (isset($_POST['update_complaint']))     $active_panel = 'complaints';
if (isset($_POST['submit_verification']))  $active_panel = 'verification';
if (isset($_POST['update_profile']))       $active_panel = 'profile';
if (isset($_POST['update_password']))      $active_panel = 'profile';
if (isset($_POST['mark_all_read']))        $active_panel = 'notifications';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="responsive.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HostelHunt — Owner Dashboard</title>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDXOq871XZ3_fvbWNPtJRU8dQBotqQdarM&libraries=places"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<style>
:root {
    --sidebar-bg:#0f1535;--sidebar-w:220px;
    --accent-cyan:#00c2e0;--accent-blue:#4e8bff;--accent-green:#22c55e;
    --accent-amber:#f59e0b;--accent-purple:#8b5cf6;--accent-coral:#f87171;
    --accent-red:#ef4444;--accent-orange:#fb923c;--accent-teal:#14b8a6;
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
.logo-icon{width:36px;height:36px;border-radius:9px;background:linear-gradient(135deg,var(--accent-teal),var(--accent-green));display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:700;color:#fff;font-family:var(--font-serif);flex-shrink:0;}
.logo-text{font-size:14px;font-weight:700;color:#fff;line-height:1.2;}
.logo-sub{font-size:10px;color:var(--accent-teal);font-weight:500;letter-spacing:.5px;}
.nav-section{padding:10px 10px 0;}
.nav-label{font-size:9.5px;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,0.2);padding:10px 8px 5px;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:all .18s ease;margin-bottom:1px;font-size:13px;color:var(--nav-text);font-weight:500;border:none;background:none;width:100%;text-align:left;font-family:var(--font);position:relative;letter-spacing:.1px;}
.nav-item:hover{background:var(--nav-hover);color:rgba(255,255,255,0.75);}
.nav-item.active{background:var(--nav-active-bg);color:var(--nav-active);}
.nav-item.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--accent-teal);border-radius:0 3px 3px 0;}
.nav-icon-wrap{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.06);transition:all .18s ease;}
.nav-item:hover .nav-icon-wrap{background:rgba(255,255,255,0.1);border-color:rgba(255,255,255,0.12);}
.nav-item.active .nav-icon-wrap{background:rgba(20,184,166,0.22);border-color:rgba(20,184,166,0.35);}
.nav-icon-wrap svg{width:15px;height:15px;stroke-width:2;stroke:rgba(255,255,255,0.45);fill:none;transition:stroke .18s ease;display:block;}
.nav-item:hover .nav-icon-wrap svg{stroke:rgba(255,255,255,0.85);}
.nav-item.active .nav-icon-wrap svg{stroke:var(--accent-teal);}
.nav-badge{margin-left:auto;background:var(--accent-red);color:#fff;font-size:9.5px;font-weight:700;padding:2px 7px;border-radius:10px;min-width:18px;text-align:center;}
.nav-badge.amber{background:var(--accent-amber);}
.nav-badge.green{background:var(--accent-green);}
.sidebar-footer{margin-top:auto;padding:14px 10px;border-top:1px solid rgba(255,255,255,0.05);}
.owner-row{display:flex;align-items:center;gap:9px;padding:8px 10px;background:rgba(255,255,255,0.04);border-radius:8px;margin-bottom:10px;}
.owner-av{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent-teal),var(--accent-green));display:flex;align-items:center;justify-content:center;font-size:16px;color:#fff;font-family:var(--font-serif);flex-shrink:0;}
.owner-name{font-size:13px;font-weight:600;color:#fff;line-height:1.3;}
.owner-role{font-size:10.5px;color:var(--accent-teal);font-weight:500;letter-spacing:.4px;margin-top:1px;}
.logout-btn{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:8px;background:rgba(239,68,68,0.08);color:#f87171;border:1px solid rgba(239,68,68,0.15);cursor:pointer;font-size:13px;font-weight:600;width:100%;transition:all .18s;font-family:var(--font);}
.logout-btn:hover{background:rgba(239,68,68,0.16);}
.logout-btn svg{width:14px;height:14px;stroke:#f87171;stroke-width:2;fill:none;flex-shrink:0;}

/* LAYOUT */
.layout{display:flex;min-height:100vh;}
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;}
.topbar{padding:14px 28px;background:#fff;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;box-shadow:0 1px 0 var(--border);}
.page-title{font-family:var(--font-serif);font-size:20px;color:var(--ink);}
.page-sub{font-size:12px;color:var(--ink-60);margin-top:1px;}
.topbar-right{display:flex;align-items:center;gap:12px;}
.topbar-pill{font-size:12px;color:var(--ink-60);background:var(--bg-page);padding:5px 12px;border-radius:6px;border:1px solid var(--border);font-weight:500;}
.notif-bell{position:relative;cursor:pointer;padding:7px;border-radius:8px;background:var(--bg-page);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;}
.notif-bell svg{width:16px;height:16px;stroke:var(--ink-60);stroke-width:2;fill:none;}
.notif-dot{position:absolute;top:2px;right:2px;width:8px;height:8px;border-radius:50%;background:var(--accent-red);border:1.5px solid #fff;}
.content{padding:22px 26px;flex:1;}
.panel{display:none;}
.panel.active{display:block;animation:fadeUp .25s ease;}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}

/* STATS */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stats-row-2{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
.stat-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px;box-shadow:var(--shadow-card);transition:transform .2s;}
.stat-card:hover{transform:translateY(-2px);}
.stat-label{font-size:12.5px;color:var(--ink-60);font-weight:500;margin-bottom:6px;}
.stat-num{font-size:26px;font-weight:700;color:var(--ink);font-family:var(--font-serif);line-height:1;}
.stat-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.stat-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:16px;}
.si-blue{background:#eff6ff;}.si-green{background:#dcfce7;}.si-amber{background:#fef9c3;}.si-red{background:#fee2e2;}.si-purple{background:#f3e8ff;}.si-cyan{background:#cffafe;}.si-teal{background:#ccfbf1;}.si-orange{background:#fff7ed;}

/* CARDS */
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px 22px;box-shadow:var(--shadow-card);margin-bottom:18px;}
.card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.card-title{font-family:var(--font-serif);font-size:16px;color:var(--ink);display:flex;align-items:center;gap:8px;}
.card-icon{width:28px;height:28px;border-radius:7px;background:var(--bg-page);display:flex;align-items:center;justify-content:center;font-size:13px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;}

/* TABLE */
.data-table{width:100%;border-collapse:collapse;font-size:13px;}
.data-table th{background:var(--bg-page);color:var(--ink-60);font-size:10.5px;text-transform:uppercase;letter-spacing:1px;padding:10px 14px;text-align:left;font-weight:600;border-bottom:1px solid var(--border);}
.data-table td{padding:11px 13px;border-bottom:1px solid var(--border);color:var(--ink);vertical-align:middle;}
.data-table tr:last-child td{border-bottom:none;}
.data-table tr:hover td{background:#fafbff;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize;}

/* FORMS */
.form-group{display:flex;flex-direction:column;gap:5px;margin-bottom:13px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.form-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;}
.form-label{font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.8px;}
.form-control{background:var(--bg-page);border:1.5px solid var(--border);border-radius:var(--radius-sm);color:var(--ink);padding:9px 13px;font-size:13.5px;font-family:var(--font);outline:none;transition:border-color .18s;width:100%;}
.form-control:focus{border-color:var(--accent-teal);background:#fff;}
textarea.form-control{min-height:80px;resize:vertical;}
input[type="file"].form-control{padding:6px 9px;}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 20px;border-radius:var(--radius-sm);font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;border:none;transition:all .18s;letter-spacing:.1px;}
.btn-primary{background:var(--accent-teal);color:#fff;}
.btn-primary:hover{background:#0d9488;}
.btn-success{background:var(--accent-green);color:#fff;}
.btn-success:hover{background:#16a34a;}
.btn-danger{background:var(--accent-red);color:#fff;}
.btn-danger:hover{background:#dc2626;}
.btn-amber{background:var(--accent-amber);color:#fff;}
.btn-amber:hover{background:#d97706;}
.btn-blue{background:var(--accent-blue);color:#fff;}
.btn-blue:hover{background:#3a7ef5;}
.btn-outline{background:transparent;border:1.5px solid var(--border);color:var(--ink-60);}
.btn-outline:hover{border-color:var(--accent-teal);color:var(--accent-teal);}
.btn-sm{padding:6px 14px;font-size:12px;}
.btn-xs{padding:3px 9px;font-size:11px;}
.btn-full{width:100%;justify-content:center;}

/* ALERTS */
.alert{padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:13px;display:flex;align-items:center;gap:8px;font-weight:500;}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#16a34a;}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;}
.alert-info{background:#eff6ff;border:1px solid #dbeafe;color:#1d4ed8;}
.alert-warning{background:#fffbeb;border:1px solid #fef3c7;color:#92400e;}

/* EMPTY */
.empty-state{text-align:center;padding:40px 20px;}
.empty-icon{font-size:40px;margin-bottom:10px;opacity:.4;}
.empty-text{font-size:13px;color:var(--ink-60);}

/* HOSTEL CARD */
.hostel-card-owner{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow-card);transition:transform .2s;}
.hostel-card-owner:hover{transform:translateY(-3px);}
.hostel-card-img{height:160px;background:#f1f3f9;overflow:hidden;position:relative;}
.hostel-card-img img{width:100%;height:100%;object-fit:cover;}
.hostel-card-img-placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:40px;color:var(--ink-30);}
.hostel-card-badge{position:absolute;top:10px;right:10px;padding:3px 8px;border-radius:6px;font-size:10px;font-weight:700;color:#fff;}
.badge-verified{background:var(--accent-green);}
.badge-pending{background:var(--accent-amber);}
.hostel-card-body{padding:14px;}
.hostel-card-name{font-family:var(--font-serif);font-size:15px;color:var(--ink);margin-bottom:4px;}
.hostel-card-area{font-size:12px;color:var(--ink-60);margin-bottom:10px;}
.hostel-card-meta{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.hostel-card-price{font-size:14px;font-weight:700;color:var(--accent-teal);}
.hostel-card-rating{font-size:12px;color:var(--accent-amber);}
.hostel-card-actions{display:flex;gap:6px;}

/* CHART BARS */
.bar-wrap{display:flex;align-items:flex-end;gap:8px;height:140px;padding-bottom:24px;position:relative;border-bottom:1px solid var(--border);}
.bar-col{display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;}
.bar-inner{width:100%;border-radius:6px 6px 0 0;transition:height .6s ease;min-width:24px;}
.bar-label{font-size:9.5px;color:var(--ink-60);text-align:center;}
.bar-val{font-size:9px;color:var(--ink-60);text-align:center;}

/* OVERLAY / MODAL */
.overlay{display:none;position:fixed;inset:0;background:rgba(15,21,53,.5);z-index:90;backdrop-filter:blur(2px);}
.overlay.show{display:block;}
.modal{display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:var(--radius);padding:26px;width:90%;max-width:560px;z-index:300;box-shadow:var(--shadow-lg);max-height:92vh;overflow-y:auto;}
.modal.open{display:block;}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
.modal-title{font-family:var(--font-serif);font-size:18px;}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:var(--ink-60);}

/* TABS */
.tab-btns{display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--border);padding-bottom:12px;flex-wrap:wrap;}
.tab-btn{padding:6px 16px;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;border:1.5px solid var(--border);background:transparent;color:var(--ink-60);font-family:var(--font);}
.tab-btn.active{background:var(--accent-teal);color:#fff;border-color:var(--accent-teal);}

/* LOG ITEM */
.log-item{padding:10px 14px;border-left:3px solid var(--accent-teal);background:var(--bg-page);border-radius:0 8px 8px 0;margin-bottom:8px;}
.log-time{font-size:10.5px;color:var(--ink-30);margin-top:3px;}

/* REVIEW STAR */
.stars{color:var(--accent-amber);font-size:13px;}

/* VERIFICATION BANNER */
.verify-banner{background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1.5px solid var(--accent-amber);border-radius:var(--radius);padding:16px 20px;margin-bottom:18px;display:flex;align-items:center;gap:14px;}
.verify-banner-icon{font-size:28px;}
.verify-banner-text{font-size:13px;color:#92400e;font-weight:500;}
.verify-banner-title{font-weight:700;font-size:14px;color:#78350f;margin-bottom:2px;}
.verify-approved{background:linear-gradient(135deg,#dcfce7,#bbf7d0);border-color:#22c55e;}
.verify-approved .verify-banner-title{color:#166534;}
.verify-approved .verify-banner-text{color:#166534;}
.verify-rejected{background:linear-gradient(135deg,#fee2e2,#fecaca);border-color:#ef4444;}
.verify-rejected .verify-banner-title{color:#991b1b;}
.verify-rejected .verify-banner-text{color:#991b1b;}

/* QUICK ACTIONS */
.quick-actions{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;}
.qa-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-align:center;cursor:pointer;transition:all .2s;box-shadow:var(--shadow-card);}
.qa-card:hover{border-color:var(--accent-teal);transform:translateY(-2px);}
.qa-icon{font-size:24px;margin-bottom:8px;}
.qa-label{font-size:12px;font-weight:600;color:var(--ink);}
.qa-sub{font-size:10.5px;color:var(--ink-60);margin-top:2px;}

/* PROFILE CARD */
.profile-info-card{background:linear-gradient(135deg,#0f1535,#1a2555);border-radius:var(--radius);padding:24px;color:#fff;margin-bottom:18px;display:flex;align-items:center;gap:18px;}
.profile-avatar{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--accent-teal),var(--accent-green));display:flex;align-items:center;justify-content:center;font-size:26px;font-family:var(--font-serif);flex-shrink:0;border:3px solid rgba(255,255,255,0.2);}
.profile-name{font-family:var(--font-serif);font-size:20px;margin-bottom:4px;}
.profile-email{font-size:12px;color:rgba(255,255,255,0.6);margin-bottom:6px;}
.profile-tags{display:flex;gap:6px;}
.profile-tag{padding:3px 10px;border-radius:6px;font-size:10px;font-weight:700;background:rgba(20,184,166,0.25);color:var(--accent-teal);border:1px solid rgba(20,184,166,0.3);}

/* COMPLAINT REPLY */
.complaint-reply{background:#f0fdf4;border-left:3px solid var(--accent-green);padding:12px 14px;border-radius:8px;margin-top:10px;font-size:12px;color:#166534;}
.complaint-reply-label{font-weight:600;margin-bottom:4px;color:var(--accent-green);}

/* VERIFICATION PANEL */
.doc-preview{background:var(--bg-page);border:1px solid var(--border);border-radius:8px;padding:12px;margin-top:8px;}
.doc-preview a{color:var(--accent-blue);text-decoration:none;font-size:12px;}
.doc-preview a:hover{text-decoration:underline;}

/* STAFF AVATAR */
.staff-avatar{width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid var(--border);flex-shrink:0;}
.staff-avatar-placeholder{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0;}

/* MAP LOCATION PICKER (inside modal) */
.map-picker-wrap{border-radius:10px;overflow:hidden;border:2px solid var(--border);margin-bottom:10px;}
.map-coords-bar{background:#eff6ff;border:1px solid #dbeafe;border-radius:8px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;font-size:12px;color:#1d4ed8;font-weight:600;}
.map-coords-bar span{font-family:monospace;font-size:12px;}

/* RESPONSIVE */
@media(max-width:1000px){
    .sidebar{transform:translateX(-100%);}
    .sidebar.open{transform:translateX(0);}
    .main{margin-left:0;}
    .stats-row,.stats-row-2{grid-template-columns:repeat(2,1fr);}
    .quick-actions,.grid-3{grid-template-columns:repeat(2,1fr);}
}
@media(max-width:640px){
    .content{padding:14px;}
    .stats-row,.stats-row-2,.quick-actions{grid-template-columns:1fr 1fr;}
    .grid-2{grid-template-columns:1fr;}
    .form-row,.form-row-3{grid-template-columns:1fr;}
}
</style>
</head>
<body>
<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🏠</div>
        <div>
            <div class="logo-text">HostelHunt</div>
            <div class="logo-sub">🏢 Owner Panel</div>
        </div>
    </div>

    <nav class="nav-section">
        <div class="nav-label">Main</div>
        <button class="nav-item <?= $active_panel==='overview'?'active':'' ?>" onclick="showPanel('overview',this)">
            <span class="nav-icon-wrap"><i data-lucide="layout-dashboard"></i></span> Dashboard Overview
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">My Hostels</div>
        <button class="nav-item <?= $active_panel==='my_hostels'?'active':'' ?>" onclick="showPanel('my_hostels',this)">
            <span class="nav-icon-wrap"><i data-lucide="building-2"></i></span> My Listings
            <?php if ($total_hostels > 0): ?><span class="nav-badge green"><?= $total_hostels ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='maplocation'?'active':'' ?>" onclick="showPanel('maplocation',this)">
            <span class="nav-icon-wrap"><i data-lucide="map-pin"></i></span> View Location
        </button>
        <button class="nav-item <?= $active_panel==='rooms'?'active':'' ?>" onclick="showPanel('rooms',this)">
            <span class="nav-icon-wrap"><i data-lucide="bed-double"></i></span> Rooms Management
            <?php if ($total_rooms > 0): ?><span class="nav-badge green"><?= $total_rooms ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='staff'?'active':'' ?>" onclick="showPanel('staff',this)">
            <span class="nav-icon-wrap"><i data-lucide="users"></i></span> Staff Management
            <?php if ($total_staff > 0): ?><span class="nav-badge green"><?= $total_staff ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='facilities'?'active':'' ?>" onclick="showPanel('facilities',this)">
            <span class="nav-icon-wrap"><i data-lucide="wrench"></i></span> Facilities
        </button>
        <button class="nav-item <?= $active_panel==='contacts'?'active':'' ?>" onclick="showPanel('contacts',this)">
            <span class="nav-icon-wrap"><i data-lucide="phone"></i></span> Contact Info
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Operations</div>
        <button class="nav-item <?= $active_panel==='bookings'?'active':'' ?>" onclick="showPanel('bookings',this)">
            <span class="nav-icon-wrap"><i data-lucide="calendar-check"></i></span> Booking Requests
            <?php if ($pending_bookings > 0): ?><span class="nav-badge"><?= $pending_bookings ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='payments'?'active':'' ?>" onclick="showPanel('payments',this)">
            <span class="nav-icon-wrap"><i data-lucide="credit-card"></i></span> Payments
            <?php if ($pending_pay > 0): ?><span class="nav-badge amber"><?= $pending_pay ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='complaints'?'active':'' ?>" onclick="showPanel('complaints',this)">
            <span class="nav-icon-wrap"><i data-lucide="message-square-warning"></i></span> Complaints
            <?php if ($open_complaints > 0): ?><span class="nav-badge"><?= $open_complaints ?></span><?php endif; ?>
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Feedback</div>
        <button class="nav-item <?= $active_panel==='reviews'?'active':'' ?>" onclick="showPanel('reviews',this)">
            <span class="nav-icon-wrap"><i data-lucide="star"></i></span> Reviews &amp; Ratings
            <?php if (count($reviews) > 0): ?><span class="nav-badge amber"><?= count($reviews) ?></span><?php endif; ?>
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Account</div>
        <button class="nav-item <?= $active_panel==='verification'?'active':'' ?>" onclick="showPanel('verification',this)">
            <span class="nav-icon-wrap"><i data-lucide="shield-check"></i></span> Verification
            <?php if ($verification_status === 'pending'): ?>
            <span class="nav-badge amber">Pending</span>
            <?php elseif ($verification_status === 'approved'): ?>
            <span class="nav-badge green">Verified</span>
            <?php elseif ($verification_status === 'rejected'): ?>
            <span class="nav-badge">Rejected</span>
            <?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='notifications'?'active':'' ?>" onclick="showPanel('notifications',this)">
            <span class="nav-icon-wrap"><i data-lucide="bell"></i></span> Notifications
            <?php if ($unread_notifs > 0): ?><span class="nav-badge"><?= $unread_notifs ?></span><?php endif; ?>
        </button>
        <button class="nav-item <?= $active_panel==='profile'?'active':'' ?>" onclick="showPanel('profile',this)">
            <span class="nav-icon-wrap"><i data-lucide="user-circle"></i></span> My Profile
        </button>
    </nav>

    <div class="sidebar-footer">
        <div class="owner-row">
            <div class="owner-av"><?= strtoupper(substr($owner['full_name'] ?? 'O', 0, 1)) ?></div>
            <div>
                <div class="owner-name"><?= htmlspecialchars($owner['full_name'] ?? 'Owner') ?></div>
                <div class="owner-role">🏢 Hostel Owner</div>
            </div>
        </div>
        <a href="logout.php">
            <button class="logout-btn"><i data-lucide="log-out"></i> Logout</button>
        </a>
    </div>
</aside>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
<div class="overlay" id="modalOverlay" onclick="closeAllModals()"></div>

<!-- ══════════ ADD HOSTEL MODAL (with Map Picker) ══════════ -->
<div class="modal" id="addHostelModal" style="max-width:620px;">
    <div class="modal-head">
        <div class="modal-title">➕ Add New Hostel Listing</div>
        <button class="modal-close" onclick="closeAllModals()">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Hostel Name *</label>
                <input type="text" name="h_name" class="form-control" required placeholder="e.g. Al-Noor Hostel">
            </div>
            <div class="form-group">
                <label class="form-label">Area *</label>
                <input type="text" name="h_area" id="addHarea" class="form-control" required placeholder="e.g. Gulshan-e-Iqbal">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Min Price (Rs) *</label>
                <input type="number" name="h_price" class="form-control" required placeholder="e.g. 5000">
            </div>
            <div class="form-group">
                <label class="form-label">Gender Allowed</label>
                <select name="h_gender" class="form-control">
                    <option value="both">Both</option>
                    <option value="male">Male Only</option>
                    <option value="female">Female Only</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="h_desc" class="form-control" placeholder="Brief description of your hostel..."></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Main Image</label>
            <input type="file" name="h_image" class="form-control" accept="image/*">
            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">OR paste image URL below:</div>
            <input type="text" name="h_image_url" class="form-control" placeholder="https://example.com/image.jpg" style="margin-top:6px;">
        </div>

        <!-- ══ MAP LOCATION PICKER ══ -->
        <div class="form-group">
            <label class="form-label">📍 Set Location on Map</label>
            <div style="font-size:11px;color:var(--ink-60);margin-bottom:6px;">Click on the map or drag the pin to set your hostel's exact location.</div>
            <div class="map-coords-bar">
                <span>📍 Selected:</span>
                <span id="addMapCoordsDisplay">Click on map to select location</span>
            </div>
            <div class="map-picker-wrap">
                <div id="addHostelMap" style="height:280px;width:100%;"></div>
            </div>
        </div>

        <!-- Hidden lat/lng fields populated by map -->
        <input type="hidden" name="h_lat" id="addHlat" value="0">
        <input type="hidden" name="h_lng" id="addHlng" value="0">

        <div class="alert alert-info">⚠️ Your listing will be submitted for admin verification before going live.</div>
        <button name="add_hostel" class="btn btn-primary btn-full">➕ Submit for Verification</button>
    </form>
</div>

<!-- ══════════ EDIT HOSTEL MODAL ══════════ -->
<div class="modal" id="editHostelModal">
    <div class="modal-head">
        <div class="modal-title">✏️ Edit Hostel</div>
        <button class="modal-close" onclick="closeAllModals()">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="hostel_id" id="editHid">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Hostel Name *</label>
                <input type="text" name="h_name" id="editHname" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Area *</label>
                <input type="text" name="h_area" id="editHarea" class="form-control" required>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Min Price (Rs) *</label>
            <input type="number" name="h_price" id="editHprice" class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="h_desc" id="editHdesc" class="form-control"></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Main Image</label>
            <input type="file" name="h_image" class="form-control" accept="image/*">
            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">OR paste image URL below:</div>
            <input type="text" name="h_image_url" id="editHimage" class="form-control" placeholder="https://example.com/image.jpg" style="margin-top:6px;">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Latitude</label>
                <input type="text" name="h_lat" id="editHlat" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Longitude</label>
                <input type="text" name="h_lng" id="editHlng" class="form-control">
            </div>
        </div>
        <button name="update_hostel" class="btn btn-primary btn-full">💾 Update Hostel</button>
    </form>
</div>

<!-- ADD ROOM MODAL -->
<div class="modal" id="addRoomModal">
    <div class="modal-head">
        <div class="modal-title">🛏️ Add New Room</div>
        <button class="modal-close" onclick="closeAllModals()">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label class="form-label">Select Hostel *</label>
            <select name="r_hostel_id" class="form-control" required>
                <?php foreach ($my_hostels as $h): ?>
                <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Room Name *</label>
                <input type="text" name="r_name" class="form-control" required placeholder="e.g. Single Standard">
            </div>
            <div class="form-group">
                <label class="form-label">Price / Month (Rs) *</label>
                <input type="number" name="r_price" class="form-control" required placeholder="e.g. 3000">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Room Type *</label>
                <select name="r_type" class="form-control">
                    <option value="single">Single</option>
                    <option value="double">Double</option>
                    <option value="multiple">Multiple / Dormitory</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="r_category" class="form-control">
                    <option value="normal">Normal</option>
                    <option value="vip">VIP</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Room Image</label>
            <input type="file" name="r_image" class="form-control" accept="image/*">
            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">OR paste image URL below:</div>
            <input type="text" name="r_image_url" class="form-control" placeholder="https://..." style="margin-top:6px;">
        </div>
        <button name="add_room" class="btn btn-primary btn-full">🛏️ Add Room</button>
    </form>
</div>

<!-- ADD STAFF MODAL -->
<div class="modal" id="addStaffModal">
    <div class="modal-head">
        <div class="modal-title">👤 Add Staff Member</div>
        <button class="modal-close" onclick="closeAllModals()">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label class="form-label">Select Hostel *</label>
            <select name="s_hostel_id" class="form-control" required>
                <?php foreach ($my_hostels as $h): ?>
                <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Staff Name *</label>
                <input type="text" name="s_name" class="form-control" required placeholder="e.g. Ahmed Raza">
            </div>
            <div class="form-group">
                <label class="form-label">Role / Designation *</label>
                <input type="text" name="s_role" class="form-control" required placeholder="e.g. General Manager">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Staff Photo</label>
            <input type="file" name="s_image" class="form-control" accept="image/*">
            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">OR paste image URL below:</div>
            <input type="text" name="s_image_url" class="form-control" placeholder="https://example.com/photo.jpg" style="margin-top:6px;">
        </div>
        <div class="form-group" style="flex-direction:row;align-items:center;gap:10px;">
            <input type="checkbox" name="s_available" id="s_available" checked style="width:16px;height:16px;accent-color:var(--accent-teal);">
            <label for="s_available" class="form-label" style="margin:0;cursor:pointer;">Currently Available / Active</label>
        </div>
        <button name="add_staff" class="btn btn-primary btn-full">👤 Add Staff Member</button>
    </form>
</div>

<!-- ADD FACILITY MODAL -->
<div class="modal" id="addFacilityModal">
    <div class="modal-head">
        <div class="modal-title">🔧 Add Facility</div>
        <button class="modal-close" onclick="closeAllModals()">✕</button>
    </div>
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Select Hostel *</label>
            <select name="f_hostel_id" class="form-control" required>
                <?php foreach ($my_hostels as $h): ?>
                <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Facility Name *</label>
                <input type="text" name="f_name" class="form-control" required placeholder="e.g. Wi-Fi">
            </div>
            <div class="form-group">
                <label class="form-label">Icon Key</label>
                <input type="text" name="f_icon" class="form-control" placeholder="e.g. wifi">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Detail</label>
            <input type="text" name="f_detail" class="form-control" placeholder="e.g. 100 Mbps Fiber">
        </div>
        <button name="add_facility" class="btn btn-primary btn-full">➕ Add Facility</button>
    </form>
</div>

<!-- ══════════════════════════════════════════════════════════
     MAIN CONTENT
     ══════════════════════════════════════════════════════════ -->
<div class="main">
    <div class="topbar">
        <div>
            <div class="page-title" id="pageTitle">Dashboard Overview</div>
            <div class="page-sub" id="pageSub">Welcome back, <?= htmlspecialchars($owner['full_name'] ?? 'Owner') ?> 👋</div>
        </div>
        <div class="topbar-right">
            <span class="topbar-pill">📅 <?= date('D, d M Y') ?></span>
            <?php if ($unread_notifs > 0): ?>
            <span class="notif-bell" onclick="showPanel('notifications',null)" title="<?= $unread_notifs ?> unread">
                <i data-lucide="bell"></i>
                <span class="notif-dot"></span>
            </span>
            <?php endif; ?>
            <button class="btn btn-outline btn-sm" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
        </div>
    </div>

    <div class="content">
        <?php if ($msg): ?>
        <div class="alert alert-<?= $msg_type === 'success' ? 'success' : 'error' ?>">
            <?= $msg_type === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?>
        </div>
        <?php endif; ?>

        <!-- ════════════ OVERVIEW PANEL ════════════ -->
        <div class="panel <?= $active_panel==='overview'?'active':'' ?>" id="panel-overview">
            <?php if ($verification_status === 'pending'): ?>
            <div class="verify-banner">
                <div class="verify-banner-icon">⏳</div>
                <div>
                    <div class="verify-banner-title">Account Verification Pending</div>
                    <div class="verify-banner-text">Your account is awaiting admin verification. You cannot add hostels until verified. Please upload your documents in the Verification section.</div>
                </div>
            </div>
            <?php elseif ($verification_status === 'rejected'): ?>
            <div class="verify-banner verify-rejected">
                <div class="verify-banner-icon">❌</div>
                <div>
                    <div class="verify-banner-title">Verification Rejected</div>
                    <div class="verify-banner-text"><?= htmlspecialchars($verification_message ?: 'Your documents were rejected. Please upload correct documents in the Verification section.') ?></div>
                </div>
            </div>
            <?php elseif ($verification_status === 'approved'): ?>
            <div class="verify-banner verify-approved">
                <div class="verify-banner-icon">✅</div>
                <div>
                    <div class="verify-banner-title">Account Verified!</div>
                    <div class="verify-banner-text">Your account has been verified. You can now add and manage hostels.</div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($pending_hostels > 0): ?>
            <div class="verify-banner">
                <div class="verify-banner-icon">⏳</div>
                <div>
                    <div class="verify-banner-title">Hostel Verification Pending</div>
                    <div class="verify-banner-text"><?= $pending_hostels ?> of your hostel(s) are awaiting admin verification. They won't appear in student searches until approved.</div>
                </div>
            </div>
            <?php endif; ?>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">My Hostels</div><div class="stat-icon si-teal">🏠</div></div>
                    <div class="stat-num"><?= $total_hostels ?></div>
                    <div style="font-size:11px;color:var(--accent-green);margin-top:5px;">✅ <?= $verified_hostels ?> Verified</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Total Rooms</div><div class="stat-icon si-blue">🛏️</div></div>
                    <div class="stat-num"><?= $total_rooms ?></div>
                    <div style="font-size:11px;color:var(--ink-60);margin-top:5px;">Across all hostels</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Pending Bookings</div><div class="stat-icon si-amber">📅</div></div>
                    <div class="stat-num"><?= $pending_bookings ?></div>
                    <div style="font-size:11px;color:var(--accent-amber);margin-top:5px;">⚡ Needs attention</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Total Revenue</div><div class="stat-icon si-green">💰</div></div>
                    <div class="stat-num">Rs.<?= number_format($total_revenue) ?></div>
                    <div style="font-size:11px;color:var(--accent-green);margin-top:5px;">From verified payments</div>
                </div>
            </div>

            <div class="stats-row-2">
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Avg Rating</div><div class="stat-icon si-amber">⭐</div></div>
                    <div class="stat-num"><?= $avg_rating > 0 ? $avg_rating : 'N/A' ?></div>
                    <div style="font-size:11px;color:var(--ink-60);margin-top:5px;"><?= count($reviews) ?> total reviews</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Open Complaints</div><div class="stat-icon si-red">🧾</div></div>
                    <div class="stat-num"><?= $open_complaints ?></div>
                    <div style="font-size:11px;color:<?= $open_complaints > 0 ? 'var(--accent-red)' : 'var(--accent-green)' ?>;margin-top:5px;"><?= $open_complaints > 0 ? '⚠️ Requires action' : '✅ All resolved' ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Total Staff</div><div class="stat-icon si-purple">👤</div></div>
                    <div class="stat-num"><?= $total_staff ?></div>
                    <div style="font-size:11px;color:var(--ink-60);margin-top:5px;"><?= count(array_filter($staff_list, fn($s) => $s['is_available'])) ?> currently active</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><div class="stat-label">Pending Payments</div><div class="stat-icon si-orange">⏳</div></div>
                    <div class="stat-num"><?= $pending_pay ?></div>
                    <div style="font-size:11px;color:var(--accent-amber);margin-top:5px;">Awaiting verification</div>
                </div>
            </div>

            <div class="quick-actions">
                <div class="qa-card" onclick="openAddHostelModal()">
                    <div class="qa-icon">➕</div><div class="qa-label">Add Hostel</div><div class="qa-sub">List a new property</div>
                </div>
                <div class="qa-card" onclick="openRoomModal()">
                    <div class="qa-icon">🛏️</div><div class="qa-label">Add Room</div><div class="qa-sub">New room to existing hostel</div>
                </div>
                <div class="qa-card" onclick="openStaffModal()">
                    <div class="qa-icon">👤</div><div class="qa-label">Add Staff</div><div class="qa-sub">Add hostel staff member</div>
                </div>
                <div class="qa-card" onclick="showPanel('bookings',null)">
                    <div class="qa-icon">📅</div><div class="qa-label">View Bookings</div><div class="qa-sub"><?= $pending_bookings ?> pending requests</div>
                </div>
                <div class="qa-card" onclick="showPanel('complaints',null)">
                    <div class="qa-icon">🧾</div><div class="qa-label">Complaints</div><div class="qa-sub"><?= $open_complaints ?> open tickets</div>
                </div>
                <div class="qa-card" onclick="showPanel('reviews',null)">
                    <div class="qa-icon">⭐</div><div class="qa-label">Reviews</div><div class="qa-sub">See what students say</div>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <div class="card-head">
                        <div class="card-title"><div class="card-icon">📈</div> Monthly Revenue</div>
                    </div>
                    <?php if (!empty($monthly)): ?>
                    <?php $max_rev = max(array_column($monthly, 'total')) ?: 1; ?>
                    <div class="bar-wrap">
                        <?php foreach ($monthly as $m): ?>
                        <div class="bar-col">
                            <div class="bar-val">Rs.<?= number_format($m['total'] / 1000, 1) ?>k</div>
                            <div class="bar-inner" style="height:<?= round(($m['total'] / $max_rev) * 100) ?>%;background:linear-gradient(to top,var(--accent-teal),var(--accent-green));"></div>
                            <div class="bar-label"><?= $m['month'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon">📊</div><div class="empty-text">No payment data yet.</div></div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div class="card-title"><div class="card-icon">📅</div> Recent Bookings</div>
                        <button class="btn btn-outline btn-sm" onclick="showPanel('bookings',null)">View All</button>
                    </div>
                    <?php $recent_b = array_slice($bookings, 0, 5); ?>
                    <?php if ($recent_b): ?>
                    <?php foreach ($recent_b as $b): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border);">
                        <div>
                            <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($b['student_name']) ?></div>
                            <div style="font-size:11px;color:var(--ink-60);"><?= htmlspecialchars($b['hostel_name']) ?> · <?= $b['booking_type'] ?></div>
                        </div>
                        <span class="badge" style="background:<?= sc($b['status']) ?>22;color:<?= sc($b['status']) ?>;"><?= $b['status'] ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings yet.</div></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($reviews)): ?>
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">⭐</div> Recent Reviews</div>
                    <button class="btn btn-outline btn-sm" onclick="showPanel('reviews',null)">View All</button>
                </div>
                <?php foreach (array_slice($reviews, 0, 3) as $r): ?>
                <div style="padding:12px 0;border-bottom:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                        <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($r['reviewer_name']) ?> <span style="font-size:11px;color:var(--ink-60);">on <?= htmlspecialchars($r['hostel_name']) ?></span></div>
                        <div class="stars"><?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?></div>
                    </div>
                    <div style="font-size:12px;color:var(--ink-60);"><?= htmlspecialchars($r['comment'] ?? '') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ════════════ MY HOSTELS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='my_hostels'?'active':'' ?>" id="panel-my_hostels">
            <div class="card-head" style="margin-bottom:16px;">
                <div class="card-title" style="font-family:var(--font-serif);font-size:17px;">🏠 My Hostel Listings</div>
                <?php if ($verification_status === 'approved'): ?>
                <button class="btn btn-primary" onclick="openAddHostelModal()">➕ Add New Hostel</button>
                <?php else: ?>
                <button class="btn btn-primary" disabled style="opacity:0.5;cursor:not-allowed;" title="Complete verification first">🔒 Verification Required</button>
                <?php endif; ?>
            </div>

            <?php if (empty($my_hostels)): ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon">🏠</div>
                    <div class="empty-text" style="margin-bottom:12px;">You haven't listed any hostels yet.</div>
                    <?php if ($verification_status === 'approved'): ?>
                    <button class="btn btn-primary" onclick="openAddHostelModal()">➕ Add Your First Hostel</button>
                    <?php else: ?>
                    <button class="btn btn-primary" onclick="showPanel('verification',null)">🔒 Complete Verification First</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="grid-3">
                <?php foreach ($my_hostels as $h): ?>
                <div class="hostel-card-owner">
                    <div class="hostel-card-img">
                        <?php if (!empty($h['image_url']) && (file_exists($h['image_url']) || filter_var($h['image_url'], FILTER_VALIDATE_URL))): ?>
                        <img src="<?= htmlspecialchars($h['image_url']) ?>" alt="<?= htmlspecialchars($h['name']) ?>">
                        <?php else: ?>
                        <div class="hostel-card-img-placeholder">🏠</div>
                        <?php endif; ?>
                        <div class="hostel-card-badge <?= $h['is_verified'] ? 'badge-verified' : 'badge-pending' ?>">
                            <?= $h['is_verified'] ? '✅ Verified' : '⏳ Pending' ?>
                        </div>
                    </div>
                    <div class="hostel-card-body">
                        <div class="hostel-card-name"><?= htmlspecialchars($h['name']) ?></div>
                        <div class="hostel-card-area">📍 <?= htmlspecialchars($h['area']) ?></div>
                        <div class="hostel-card-meta">
                            <div class="hostel-card-price">Rs. <?= number_format($h['min_price']) ?>/mo</div>
                            <div class="hostel-card-rating">⭐ <?= $h['rating'] > 0 ? $h['rating'] : 'No ratings' ?> (<?= $h['reviews_count'] ?>)</div>
                        </div>
                        <div style="font-size:11px;color:var(--ink-60);margin-bottom:8px;">
                            📍 <?= ($h['latitude'] && $h['latitude'] != 0) ? number_format($h['latitude'],4) . ', ' . number_format($h['longitude'],4) : 'Location not set' ?>
                        </div>
                        <div class="hostel-card-actions">
                            <button class="btn btn-outline btn-sm" onclick="openEditModal(<?= $h['id'] ?>, '<?= addslashes($h['name']) ?>', '<?= addslashes($h['area']) ?>', <?= $h['min_price'] ?>, '<?= $h['latitude'] ?>', '<?= $h['longitude'] ?>', '<?= addslashes($h['description'] ?? '') ?>', '<?= addslashes($h['image_url'] ?? '') ?>')">✏️ Edit</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this hostel?')">
                                <input type="hidden" name="hostel_id" value="<?= $h['id'] ?>">
                                <button name="delete_hostel" class="btn btn-danger btn-sm">🗑️</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ════════════ MAP LOCATION PANEL ════════════ -->
        <!-- ════════════ MAP LOCATION PANEL (VIEW-ONLY) ════════════ -->
<div class="panel <?= $active_panel==='maplocation'?'active':'' ?>" id="panel-maplocation">
    <div class="card">
        <div class="card-head">
            <div class="card-title"><span class="card-icon">📍</span> View Hostel Locations</div>
        </div>
        <?php if (empty($owner_map_hostels)): ?>
        <div class="alert alert-warning">⚠️ No hostels found. Add a hostel first to view its location.</div>
        <?php else: ?>
        <div class="form-group">
            <label class="form-label">Select Hostel to View</label>
            <select class="form-control" id="ownerMapHostelSelect" onchange="switchOwnerHostel()">
                <?php foreach ($owner_map_hostels as $h): ?>
                <option value="<?= $h['id'] ?>"
                    data-lat="<?= ($h['latitude'] && $h['latitude'] != 0) ? $h['latitude'] : '24.8607' ?>"
                    data-lng="<?= ($h['longitude'] && $h['longitude'] != 0) ? $h['longitude'] : '67.0011' ?>"
                    <?= $first_map_hostel && $h['id'] == $first_map_hostel['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($h['name']) ?> (<?= htmlspecialchars($h['area']) ?>)
                    <?= ($h['latitude'] && $h['latitude'] != 0) ? ' ✅ Location Set' : ' ⚠️ No location set' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="map-coords-bar" style="background:#e0f2fe;border-color:#bae6fd;">
            <span>📍 Current Location:</span>
            <span id="ownerCurrentCoords">
                <?php if ($first_map_hostel && $first_map_hostel['latitude'] && $first_map_hostel['latitude'] != 0): ?>
                    Lat: <?= $first_map_hostel['latitude'] ?> | Lng: <?= $first_map_hostel['longitude'] ?>
                <?php else: ?>
                    No location set for this hostel
                <?php endif; ?>
            </span>
        </div>

        <div id="ownerEditableMap" style="height:420px;width:100%;border-radius:12px;margin-bottom:15px;border:2px solid var(--border);"></div>

        <div style="background:#f0fdf4;border-radius:8px;padding:14px;text-align:center;">
            <div style="display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:6px;">
            </div>
            
        </div>

        <?php endif; ?>
    </div>
</div>

        <!-- ════════════ ROOMS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='rooms'?'active':'' ?>" id="panel-rooms">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">🛏️</div> Rooms Management</div>
                    <?php if (!empty($my_hostels) && $verification_status === 'approved'): ?>
                    <button class="btn btn-primary" onclick="openRoomModal()">➕ Add Room</button>
                    <?php endif; ?>
                </div>
                <?php if (empty($rooms)): ?>
                <div class="empty-state"><div class="empty-icon">🛏️</div><div class="empty-text">No rooms added yet. Add hostels first, then add rooms.</div></div>
                <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Hostel</th><th>Room Name</th><th>Type</th><th>Category</th><th>Price/Month</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rooms as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= htmlspecialchars($r['hostel_name']) ?></td>
                        <td><?= htmlspecialchars($r['room_name']) ?></td>
                        <td><span class="badge" style="background:#eff6ff;color:var(--accent-blue);"><?= $r['room_type'] ?></span></td>
                        <td><span class="badge" style="background:<?= $r['category'] === 'vip' ? '#f3e8ff;color:#7c3aed' : '#f0fdf4;color:#16a34a' ?>;"><?= strtoupper($r['category']) ?></span></td>
                        <td style="font-weight:700;color:var(--accent-teal);">Rs. <?= number_format($r['price_night']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this room?')">
                                <input type="hidden" name="room_id" value="<?= $r['id'] ?>">
                                <button name="delete_room" class="btn btn-danger btn-xs">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ STAFF PANEL ════════════ -->
        <div class="panel <?= $active_panel==='staff'?'active':'' ?>" id="panel-staff">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">👤</div> Staff Management</div>
                    <?php if (!empty($my_hostels)): ?>
                    <button class="btn btn-primary" onclick="openStaffModal()">➕ Add Staff</button>
                    <?php endif; ?>
                </div>
                <?php if (empty($staff_list)): ?>
                <div class="empty-state"><div class="empty-icon">👤</div><div class="empty-text">No staff members added yet.</div></div>
                <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Photo</th><th>Hostel</th><th>Name</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($staff_list as $s): ?>
                    <tr>
                        <td><?= $s['id'] ?></td>
                        <td>
                            <?php if (!empty($s['image_url']) && (filter_var($s['image_url'], FILTER_VALIDATE_URL) || file_exists($s['image_url']))): ?>
                            <img src="<?= htmlspecialchars($s['image_url']) ?>" class="staff-avatar">
                            <?php else: ?><div class="staff-avatar-placeholder">👤</div><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($s['hostel_name']) ?></td>
                        <td style="font-weight:600;"><?= htmlspecialchars($s['staff_name']) ?></td>
                        <td><span class="badge" style="background:#eff6ff;color:var(--accent-blue);"><?= htmlspecialchars($s['role']) ?></span></td>
                        <td><?= $s['is_available'] ? '<span class="badge" style="background:#dcfce7;color:#16a34a;">✅ Available</span>' : '<span class="badge" style="background:#fee2e2;color:#dc2626;">❌ Unavailable</span>' ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this staff member?')">
                                <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                                <button name="delete_staff" class="btn btn-danger btn-xs">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ FACILITIES PANEL ════════════ -->
        <div class="panel <?= $active_panel==='facilities'?'active':'' ?>" id="panel-facilities">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">🔧</div> Hostel Facilities</div>
                    <?php if (!empty($my_hostels) && $verification_status === 'approved'): ?>
                    <button class="btn btn-primary" onclick="openFacilityModal()">➕ Add Facility</button>
                    <?php endif; ?>
                </div>
                <?php if (empty($facilities)): ?>
                <div class="empty-state"><div class="empty-icon">🔧</div><div class="empty-text">No facilities listed. Add some to attract more students!</div></div>
                <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Hostel</th><th>Facility</th><th>Icon Key</th><th>Detail</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($facilities as $f): ?>
                    <tr>
                        <td><?= $f['id'] ?></td>
                        <td><?= htmlspecialchars($f['hostel_name']) ?></td>
                        <td style="font-weight:600;">🔹 <?= htmlspecialchars($f['facility_name']) ?></td>
                        <td><code style="font-size:11px;background:#f5f6fa;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($f['facility_icon'] ?? '') ?></code></td>
                        <td style="color:var(--ink-60);"><?= htmlspecialchars($f['detail_text'] ?? '') ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this facility?')">
                                <input type="hidden" name="facility_id" value="<?= $f['id'] ?>">
                                <button name="delete_facility" class="btn btn-danger btn-xs">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ CONTACTS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='contacts'?'active':'' ?>" id="panel-contacts">
            <?php foreach ($my_hostels as $h): ?>
            <?php $c = $contacts_map[$h['id']] ?? []; ?>
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">📞</div> <?= htmlspecialchars($h['name']) ?></div>
                    <span class="badge" style="background:<?= $h['is_verified'] ? '#dcfce7;color:#16a34a' : '#fef9c3;color:#a16207' ?>;"><?= $h['is_verified'] ? '✅ Verified' : '⏳ Pending' ?></span>
                </div>
                <form method="POST">
                    <input type="hidden" name="c_hostel_id" value="<?= $h['id'] ?>">
                    <div class="form-row">
                        <div class="form-group"><label class="form-label">Phone</label><input type="text" name="c_phone" class="form-control" value="<?= htmlspecialchars($c['phone'] ?? '') ?>" placeholder="+92 21 1234 5678"></div>
                        <div class="form-group"><label class="form-label">WhatsApp</label><input type="text" name="c_whatsapp" class="form-control" value="<?= htmlspecialchars($c['whatsapp'] ?? '') ?>" placeholder="+92 300 1234567"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label class="form-label">Email</label><input type="email" name="c_email" class="form-control" value="<?= htmlspecialchars($c['email'] ?? '') ?>"></div>
                        <div class="form-group"><label class="form-label">Address</label><input type="text" name="c_address" class="form-control" value="<?= htmlspecialchars($c['address'] ?? '') ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label class="form-label">Check-in Time</label><input type="text" name="c_checkin" class="form-control" value="<?= htmlspecialchars($c['checkin_time'] ?? '') ?>" placeholder="e.g. 2:00 PM"></div>
                        <div class="form-group"><label class="form-label">Check-out Time</label><input type="text" name="c_checkout" class="form-control" value="<?= htmlspecialchars($c['checkout_time'] ?? '') ?>" placeholder="e.g. 12:00 PM"></div>
                    </div>
                    <button name="save_contact" class="btn btn-primary">💾 Save Contact Info</button>
                </form>
            </div>
            <?php endforeach; ?>
            <?php if (empty($my_hostels)): ?>
            <div class="card"><div class="empty-state"><div class="empty-icon">📞</div><div class="empty-text">Add a hostel first to manage contact info.</div></div></div>
            <?php endif; ?>
        </div>

        <!-- ════════════ BOOKINGS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='bookings'?'active':'' ?>" id="panel-bookings">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">📅</div> Booking Requests</div>
                    <div style="display:flex;gap:8px;">
                        <span class="badge" style="background:#fef9c3;color:#a16207;"><?= $pending_bookings ?> Pending</span>
                        <span class="badge" style="background:#dcfce7;color:#16a34a;"><?= $confirmed_bookings ?> Confirmed</span>
                    </div>
                </div>
                <?php if (empty($bookings)): ?>
                <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings received yet.</div></div>
                <?php else: ?>
                <div class="tab-btns">
                    <button class="tab-btn active" onclick="filterBookings('all',this)">All</button>
                    <button class="tab-btn" onclick="filterBookings('pending',this)">⏳ Pending</button>
                    <button class="tab-btn" onclick="filterBookings('confirmed',this)">✅ Confirmed</button>
                    <button class="tab-btn" onclick="filterBookings('visit',this)">👁️ Visits</button>
                    <button class="tab-btn" onclick="filterBookings('room',this)">🛏️ Room Bookings</button>
                </div>
                <table class="data-table" id="bookingTable">
                    <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Type</th><th>Room</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                    <tr data-status="<?= $b['status'] ?>" data-type="<?= $b['booking_type'] ?>">
                        <td><?= $b['id'] ?></td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($b['student_name']) ?></div>
                            <div style="font-size:11px;color:var(--ink-60);"><?= htmlspecialchars($b['student_phone'] ?? '') ?></div>
                        </td>
                        <td><?= htmlspecialchars($b['hostel_name']) ?></td>
                        <td><span class="badge" style="background:#eff6ff;color:var(--accent-blue);"><?= $b['booking_type'] ?></span></td>
                        <td><?= htmlspecialchars($b['room_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($b['visit_date']): ?>
                            <?= date('d M Y', strtotime($b['visit_date'])) ?>
                            <?= $b['visit_time'] ? ' ' . date('h:i A', strtotime($b['visit_time'])) : '' ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><span class="badge" style="background:<?= sc($b['status']) ?>22;color:<?= sc($b['status']) ?>;"><?= $b['status'] ?></span></td>
                        <td>
                            <?php if ($b['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <input type="hidden" name="booking_status" value="confirmed">
                                <button name="update_booking" class="btn btn-success btn-xs">✅ Confirm</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <input type="hidden" name="booking_status" value="cancelled">
                                <button name="update_booking" class="btn btn-danger btn-xs" onclick="return confirm('Cancel this booking?')">✕ Cancel</button>
                            </form>
                            <?php elseif ($b['status'] === 'confirmed'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <input type="hidden" name="booking_status" value="completed">
                                <button name="update_booking" class="btn btn-outline btn-xs">🏁 Complete</button>
                            </form>
                            <?php else: ?><span style="font-size:11px;color:var(--ink-30);">No action</span><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ PAYMENTS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='payments'?'active':'' ?>" id="panel-payments">
            <div class="stats-row" style="grid-template-columns:repeat(3,1fr);">
                <div class="stat-card"><div class="stat-top"><div class="stat-label">Total Earned</div><div class="stat-icon si-green">💰</div></div><div class="stat-num">Rs.<?= number_format($total_revenue) ?></div></div>
                <div class="stat-card"><div class="stat-top"><div class="stat-label">Pending Payments</div><div class="stat-icon si-amber">⏳</div></div><div class="stat-num"><?= $pending_pay ?></div></div>
                <div class="stat-card"><div class="stat-top"><div class="stat-label">Total Transactions</div><div class="stat-icon si-blue">🔄</div></div><div class="stat-num"><?= count($payments) ?></div></div>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><div class="card-icon">💳</div> Payment History & Verification</div></div>
                <?php if (empty($payments)): ?>
                <div class="empty-state"><div class="empty-icon">💳</div><div class="empty-text">No payment records yet.</div></div>
                <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['student_name']) ?></td>
                        <td><?= htmlspecialchars($p['hostel_name'] ?? '—') ?></td>
                        <td style="font-weight:700;color:var(--accent-teal);">Rs. <?= number_format($p['amount']) ?></td>
                        <td><span class="badge" style="background:#eff6ff;color:var(--accent-blue);"><?= $p['payment_method'] ?></span></td>
                        <td style="font-size:11px;color:var(--ink-60);"><?= htmlspecialchars($p['transaction_id'] ?? '—') ?></td>
                        <td><?= date('d M Y', strtotime($p['paid_at'])) ?></td>
                        <td>
                            <?php if ($p['status'] === 'success'): ?><span class="badge" style="background:#dcfce7;color:#16a34a;">✅ Verified</span>
                            <?php elseif ($p['status'] === 'pending'): ?><span class="badge" style="background:#fef9c3;color:#a16207;">⏳ Pending</span>
                            <?php else: ?><span class="badge" style="background:#fee2e2;color:#dc2626;">❌ Failed</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['status'] === 'pending'): ?>
                            <div style="display:flex;gap:4px;">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="pay_action" value="approve">
                                    <button name="verify_payment" class="btn btn-success btn-xs" onclick="return confirm('Verify this payment?')">✅ Verify</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="pay_action" value="reject">
                                    <button name="verify_payment" class="btn btn-danger btn-xs" onclick="return confirm('Reject this payment?')">✕ Reject</button>
                                </form>
                            </div>
                            <?php else: ?><span style="font-size:11px;color:var(--ink-30);">Processed</span><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ COMPLAINTS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='complaints'?'active':'' ?>" id="panel-complaints">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><div class="card-icon">🧾</div> Student Complaints</div>
                    <span class="badge" style="background:#fee2e2;color:#dc2626;"><?= $open_complaints ?> Open</span>
                </div>
                <?php if (empty($complaints)): ?>
                <div class="empty-state"><div class="empty-icon">✅</div><div class="empty-text">No complaints received. Great job!</div></div>
                <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Student</th><th>Hostel</th><th>Subject</th><th>Description</th><th>Date</th><th>Status</th><th>Reply</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td><?= htmlspecialchars($c['student_name']) ?></td>
                        <td><?= htmlspecialchars($c['hostel_name']) ?></td>
                        <td style="font-weight:600;"><?= htmlspecialchars($c['subject']) ?></td>
                        <td style="font-size:12px;color:var(--ink-60);max-width:200px;"><?= htmlspecialchars(substr($c['description'], 0, 80)) ?>...</td>
                        <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                        <td><span class="badge" style="background:<?= sc($c['status']) ?>22;color:<?= sc($c['status']) ?>;"><?= $c['status'] ?></span></td>
                        <td>
                            <?php if (!empty($c['reply'])): ?>
                            <div style="background:#f0fdf4;padding:8px;border-radius:6px;">
                                <div style="font-size:10px;font-weight:600;color:var(--accent-green);">Your Reply:</div>
                                <div style="font-size:11px;"><?= htmlspecialchars(substr($c['reply'], 0, 100)) ?>...</div>
                                <div style="font-size:10px;color:var(--ink-30);margin-top:2px;"><?= date('d M Y', strtotime($c['reply_at'] ?? $c['created_at'])) ?></div>
                            </div>
                            <?php else: ?><span style="font-size:11px;color:var(--ink-30);">No reply yet</span><?php endif; ?>
                        </td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                <select name="complaint_status" class="form-control" style="padding:4px 8px;font-size:11.5px;margin-bottom:4px;">
                                    <option <?= $c['status'] === 'open' ? 'selected' : '' ?>>open</option>
                                    <option <?= $c['status'] === 'in-progress' ? 'selected' : '' ?>>in-progress</option>
                                    <option <?= $c['status'] === 'resolved' ? 'selected' : '' ?>>resolved</option>
                                </select>
                                <textarea name="complaint_reply" class="form-control" style="padding:6px;font-size:11px;margin-bottom:4px;" rows="2" placeholder="Reply to student..."></textarea>
                                <button name="update_complaint" class="btn btn-primary btn-xs btn-full">💾 Update & Reply</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ REVIEWS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='reviews'?'active':'' ?>" id="panel-reviews">
            <div class="stats-row" style="grid-template-columns:repeat(3,1fr);">
                <div class="stat-card"><div class="stat-top"><div class="stat-label">Average Rating</div><div class="stat-icon si-amber">⭐</div></div><div class="stat-num"><?= $avg_rating > 0 ? $avg_rating . '/5' : 'N/A' ?></div></div>
                <div class="stat-card"><div class="stat-top"><div class="stat-label">Total Reviews</div><div class="stat-icon si-blue">💬</div></div><div class="stat-num"><?= count($reviews) ?></div></div>
                <div class="stat-card"><div class="stat-top"><div class="stat-label">5-Star Reviews</div><div class="stat-icon si-green">🌟</div></div><div class="stat-num"><?= count(array_filter($reviews, fn($r) => $r['rating'] == 5)) ?></div></div>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title"><div class="card-icon">⭐</div> Student Reviews</div></div>
                <?php if (empty($reviews)): ?>
                <div class="empty-state"><div class="empty-icon">⭐</div><div class="empty-text">No reviews yet.</div></div>
                <?php else: ?>
                <?php foreach ($reviews as $r): ?>
                <div style="padding:14px;background:var(--bg-page);border-radius:10px;border:1px solid var(--border);margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                        <div>
                            <span style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['reviewer_name']) ?></span>
                            <span style="font-size:11px;color:var(--ink-60);margin-left:8px;">on <?= htmlspecialchars($r['hostel_name']) ?></span>
                            <?php if ($r['is_anonymous']): ?><span style="font-size:10px;color:var(--accent-purple);margin-left:6px;">🕵️ Anonymous</span><?php endif; ?>
                        </div>
                        <div>
                            <div class="stars"><?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?></div>
                            <div style="font-size:10px;color:var(--ink-30);text-align:right;"><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                        </div>
                    </div>
                    <div style="font-size:12.5px;color:var(--ink);"><?= htmlspecialchars($r['comment'] ?? 'No comment.') ?></div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ════════════ VERIFICATION PANEL ════════════ -->
        <div class="panel <?= $active_panel==='verification'?'active':'' ?>" id="panel-verification">
            <div class="grid-2">
                <div class="card">
                    <div class="card-head"><div class="card-title"><span class="card-icon">🆔</span> Upload Verification Documents</div></div>
                    <?php if ($verification_status === 'approved'): ?>
                    <div class="alert alert-success">✅ Your account is verified! You can now add hostels.</div>
                    <?php endif; ?>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">CNIC / National ID Card *</label>
                            <input type="file" name="cnic_image" class="form-control" accept="image/*,.pdf" <?= $verification_status === 'approved' ? 'disabled' : '' ?>>
                            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">Upload front & back combined (JPEG, PNG, PDF)</div>
                            <?php if (!empty($owner['cnic_image'])): ?>
                            <div class="doc-preview"><a href="<?= htmlspecialchars($owner['cnic_image']) ?>" target="_blank">📎 View Current CNIC Document</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hostel Ownership Proof *</label>
                            <input type="file" name="hostel_proof_image" class="form-control" accept="image/*,.pdf" <?= $verification_status === 'approved' ? 'disabled' : '' ?>>
                            <div style="font-size:11px;color:var(--ink-60);margin-top:4px;">Property deed, rental agreement, or legal document</div>
                            <?php if (!empty($owner['hostel_proof_image'])): ?>
                            <div class="doc-preview"><a href="<?= htmlspecialchars($owner['hostel_proof_image']) ?>" target="_blank">📎 View Current Hostel Proof</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Business License (Optional)</label>
                            <input type="file" name="business_license" class="form-control" accept="image/*,.pdf" <?= $verification_status === 'approved' ? 'disabled' : '' ?>>
                            <?php if (!empty($owner['business_license'])): ?>
                            <div class="doc-preview"><a href="<?= htmlspecialchars($owner['business_license']) ?>" target="_blank">📎 View Current Business License</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="alert alert-info">📌 Verification usually takes 24-48 hours.</div>
                        <?php if ($verification_status !== 'approved'): ?>
                        <button type="submit" name="submit_verification" class="btn btn-primary btn-full">📤 Submit for Verification</button>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card">
                    <div class="card-head"><div class="card-title"><span class="card-icon">📋</span> Verification Status</div></div>
                    <div style="text-align:center;padding:20px;">
                        <?php if ($verification_status === 'pending'): ?>
                        <div style="font-size:48px;margin-bottom:10px;">⏳</div>
                        <div style="font-size:16px;font-weight:600;margin-bottom:5px;">Pending Review</div>
                        <div style="font-size:12px;color:var(--ink-60);">Your documents are being reviewed by admin.</div>
                        <?php elseif ($verification_status === 'approved'): ?>
                        <div style="font-size:48px;margin-bottom:10px;">✅</div>
                        <div style="font-size:16px;font-weight:600;margin-bottom:5px;color:var(--accent-green);">Verified Account</div>
                        <div style="font-size:12px;color:var(--ink-60);">You can now add and manage hostels.</div>
                        <?php elseif ($verification_status === 'rejected'): ?>
                        <div style="font-size:48px;margin-bottom:10px;">❌</div>
                        <div style="font-size:16px;font-weight:600;margin-bottom:5px;color:var(--accent-red);">Verification Failed</div>
                        <div style="font-size:12px;color:var(--ink-60);"><?= htmlspecialchars($verification_message ?: 'Please upload clear documents.') ?></div>
                        <?php else: ?>
                        <div style="font-size:48px;margin-bottom:10px;">📄</div>
                        <div style="font-size:16px;font-weight:600;margin-bottom:5px;">Not Submitted</div>
                        <div style="font-size:12px;color:var(--ink-60);">Upload your documents to get verified.</div>
                        <?php endif; ?>
                    </div>
                    <div style="background:var(--bg-page);border-radius:8px;padding:12px;margin-top:10px;">
                        <div style="font-size:11px;font-weight:600;color:var(--ink-60);margin-bottom:8px;">Required Documents:</div>
                        <ul style="margin-left:20px;font-size:12px;color:var(--ink-60);line-height:1.6;">
                            <li>✓ Valid CNIC / National ID Card</li>
                            <li>✓ Hostel ownership proof (deed/agreement)</li>
                            <li>✓ Business license (if applicable)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- ════════════ NOTIFICATIONS PANEL ════════════ -->
        <div class="panel <?= $active_panel==='notifications'?'active':'' ?>" id="panel-notifications">
    <div class="card">
        <div class="card-head">
            <div class="card-title"><div class="card-icon">🔔</div> Notifications & Announcements</div>
            <?php if (!empty($notifs)): ?>
            <form method="POST" style="display:inline;">
                <button name="mark_all_read" class="btn btn-outline btn-sm">✅ Mark All Read</button>
            </form>
            <?php endif; ?>
        </div>
        
        <?php if (empty($notifs)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔔</div>
            <div class="empty-text">No notifications yet.</div>
        </div>
        <?php else: ?>
        <?php foreach ($notifs as $n): ?>
        <div style="display:flex;gap:12px;padding:12px;border-radius:9px;background:<?= $n['is_read'] ? 'var(--bg-page)' : '#f0f9ff' ?>;border:1px solid <?= $n['is_read'] ? 'var(--border)' : '#bfdbfe' ?>;margin-bottom:8px;">
            <span style="font-size:20px;"><?= $n['is_read'] ? '📩' : '🔔' ?></span>
            <div style="flex:1;">
                <div style="font-size:13px;color:var(--ink);"><?= htmlspecialchars($n['message']) ?></div>
                <div style="font-size:10.5px;color:var(--ink-30);margin-top:3px;"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
            </div>
            <?php if (!$n['is_read']): ?><span style="width:8px;height:8px;border-radius:50%;background:var(--accent-blue);flex-shrink:0;margin-top:6px;"></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
        <!-- ════════════ PROFILE PANEL ════════════ -->
        <div class="panel <?= $active_panel==='profile'?'active':'' ?>" id="panel-profile">
            <div class="profile-info-card">
                <div class="profile-avatar"><?= strtoupper(substr($owner['full_name'] ?? 'O', 0, 1)) ?></div>
                <div>
                    <div class="profile-name"><?= htmlspecialchars($owner['full_name'] ?? 'Owner') ?></div>
                    <div class="profile-email">📧 <?= htmlspecialchars($owner['email'] ?? '') ?></div>
                    <div class="profile-tags">
                        <span class="profile-tag">🏢 Hostel Owner</span>
                        <?php if (!empty($owner['reg_hostel_name'])): ?>
                        <span class="profile-tag">🏠 <?= htmlspecialchars($owner['reg_hostel_name']) ?></span>
                        <?php endif; ?>
                        <span class="profile-tag">📊 <?= $total_hostels ?> Listings</span>
                        <?php if ($verification_status === 'approved'): ?>
                        <span class="profile-tag" style="background:var(--accent-green);color:#fff;">✅ Verified</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="grid-2">
                <div class="card">
                    <div class="card-head"><div class="card-title"><div class="card-icon">✏️</div> Update Profile</div></div>
                    <form method="POST">
                        <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($owner['full_name'] ?? '') ?>" required></div>
                        <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($owner['phone'] ?? '') ?>"></div>
                        <div class="form-group"><label class="form-label">CNIC</label><input type="text" name="cnic" class="form-control" value="<?= htmlspecialchars($owner['cnic'] ?? '') ?>" placeholder="e.g. 42201-1234567-1"></div>
                        <div class="form-group"><label class="form-label">Registered Hostel Name</label><input type="text" name="hostel_name_reg" class="form-control" value="<?= htmlspecialchars($owner['reg_hostel_name'] ?? '') ?>"></div>
                        <div class="form-group"><label class="form-label">Email (Read-only)</label><input type="email" class="form-control" value="<?= htmlspecialchars($owner['email'] ?? '') ?>" disabled style="opacity:.6;cursor:not-allowed;"></div>
                        <button name="update_profile" class="btn btn-primary btn-full">💾 Save Changes</button>
                    </form>
                </div>
                <div class="card">
                    <div class="card-head"><div class="card-title"><div class="card-icon">🔐</div> Change Password</div></div>
                    <form method="POST">
                        <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="old_pass" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_pass" class="form-control" required minlength="6"></div>
                        <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_pass" class="form-control" required minlength="6"></div>
                        <div class="alert alert-info">🔒 Password must be at least 6 characters.</div>
                        <button name="update_password" class="btn btn-amber btn-full">🔐 Update Password</button>
                    </form>
                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);">
                        <div style="font-size:11px;font-weight:600;color:var(--ink-60);text-transform:uppercase;letter-spacing:.7px;margin-bottom:10px;">Account Info</div>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--ink-60);">Role</span><span style="font-weight:600;color:var(--accent-teal);">Hostel Owner</span></div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--ink-60);">Total Hostels</span><span style="font-weight:600;"><?= $total_hostels ?></span></div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--ink-60);">Verified Listings</span><span style="font-weight:600;color:var(--accent-green);"><?= $verified_hostels ?></span></div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--ink-60);">Total Staff</span><span style="font-weight:600;color:var(--accent-purple);"><?= $total_staff ?></span></div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--ink-60);">Total Revenue</span><span style="font-weight:600;color:var(--accent-teal);">Rs. <?= number_format($total_revenue) ?></span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->
</div><!-- /layout -->

<script>
// ══════════════════════════════════════════════════════════
//  PANEL NAVIGATION
// ══════════════════════════════════════════════════════════
const titles = {
    overview:      ['Dashboard Overview',   'Your hostel management hub'],
    my_hostels:    ['My Hostel Listings',   'Manage your properties'],
    maplocation:   ['View Location',         'View your hostel locations on the map'],
    rooms:         ['Rooms Management',     'Add & manage room types'],
    staff:         ['Staff Management',     'Add & manage hostel staff'],
    facilities:    ['Hostel Facilities',    'Manage amenities & services'],
    contacts:      ['Contact Information',  'Update hostel contact details'],
    bookings:      ['Booking Requests',     'Manage student bookings'],
    payments:      ['Payments',             'Track income & transactions'],
    complaints:    ['Student Complaints',   'Resolve tenant issues'],
    reviews:       ['Reviews & Ratings',    'Student feedback on your hostels'],
    verification:  ['Verification',         'Upload documents for account verification'],
    notifications: ['Notifications',        'Alerts & activity log'],
    profile:       ['My Profile',           'Manage your account settings'],
};

function showPanel(id, btn) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    const panel = document.getElementById('panel-' + id);
    if (panel) panel.classList.add('active');
    if (btn) btn.classList.add('active');
    if (titles[id]) {
        document.getElementById('pageTitle').textContent = titles[id][0];
        document.getElementById('pageSub').textContent   = titles[id][1];
    }
    document.getElementById('sidebar').classList.remove('open');
    if (window.innerWidth < 1000) closeSidebar();
    window.scrollTo({ top: 0, behavior: 'smooth' });

    // Init map when location panel is opened
    if (id === 'maplocation') {
        setTimeout(initOwnerMap, 200);
    }
}

// ══════════════════════════════════════════════════════════
//  MODAL HELPERS
// ══════════════════════════════════════════════════════════
function openModal(id) {
    document.getElementById(id).classList.add('open');
    document.getElementById('modalOverlay').classList.add('show');
    if (id === 'addHostelModal') {
        setTimeout(initAddHostelMap, 300);
    }
}
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(m => m.classList.remove('open'));
    document.getElementById('modalOverlay').classList.remove('show');
}
function openAddHostelModal() { openModal('addHostelModal'); }
function openEditModal(id, name, area, price, lat, lng, desc, img) {
    document.getElementById('editHid').value    = id;
    document.getElementById('editHname').value  = name;
    document.getElementById('editHarea').value  = area;
    document.getElementById('editHprice').value = price;
    document.getElementById('editHlat').value   = lat;
    document.getElementById('editHlng').value   = lng;
    document.getElementById('editHdesc').value  = desc;
    document.getElementById('editHimage').value = img;
    openModal('editHostelModal');
}
function openRoomModal()     { openModal('addRoomModal');     }
function openStaffModal()    { openModal('addStaffModal');    }
function openFacilityModal() { openModal('addFacilityModal'); }
document.getElementById('modalOverlay').addEventListener('click', closeAllModals);

// ══════════════════════════════════════════════════════════
//  BOOKING FILTER
// ══════════════════════════════════════════════════════════
function filterBookings(type, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#bookingTable tbody tr').forEach(row => {
        if (type === 'all') row.style.display = '';
        else if (type === 'visit' || type === 'room') row.style.display = row.dataset.type === type ? '' : 'none';
        else row.style.display = row.dataset.status === type ? '' : 'none';
    });
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').classList.remove('show');
}

// ══════════════════════════════════════════════════════════
//  GOOGLE MAP — SET LOCATION PANEL
// ══════════════════════════════════════════════════════════
// ══════════════════════════════════════════════════════════
//  GOOGLE MAP — VIEW ONLY LOCATION PANEL (No Save, No Drag)
// ══════════════════════════════════════════════════════════
const OWNER_HOSTELS = <?php
    $map_arr = [];
    foreach ($owner_map_hostels as $h) {
        $map_arr[] = [
            'id'          => (int)$h['id'],
            'name'        => addslashes($h['name']),
            'area'        => addslashes($h['area']),
            'latitude'    => (float)$h['latitude'],
            'longitude'   => (float)$h['longitude'],
            'is_verified' => (int)$h['is_verified']
        ];
    }
    echo json_encode($map_arr);
?>;

let ownerMap    = null;
let ownerMarker = null;
let ownerMapInit = false;

let currentOwnerLat = <?= ($first_map_hostel && $first_map_hostel['latitude'] && $first_map_hostel['latitude'] != 0) ? $first_map_hostel['latitude'] : '24.8607' ?>;
let currentOwnerLng = <?= ($first_map_hostel && $first_map_hostel['longitude'] && $first_map_hostel['longitude'] != 0) ? $first_map_hostel['longitude'] : '67.0011' ?>;

function initOwnerMap() {
    const container = document.getElementById('ownerEditableMap');
    if (!container || ownerMapInit) return;
    if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
        setTimeout(initOwnerMap, 500); return;
    }

    ownerMapInit = true;

    ownerMap = new google.maps.Map(container, {
        zoom: 15,
        center: { lat: parseFloat(currentOwnerLat), lng: parseFloat(currentOwnerLng) },
        mapTypeControl: true,
        streetViewControl: false,
        fullscreenControl: true,
        zoomControl: true,
        draggable: true,        // Map can still be dragged to view
        disableDoubleClickZoom: false,
        scrollwheel: true
    });

    // Create marker - NOT draggable for view-only mode
    ownerMarker = new google.maps.Marker({
        position : { lat: parseFloat(currentOwnerLat), lng: parseFloat(currentOwnerLng) },
        map      : ownerMap,
        draggable: false,       // ❌ Disabled - cannot drag
        title    : (currentOwnerLat != 0 && currentOwnerLat != '0') ? 'Hostel Location' : 'Location not set',
        animation: google.maps.Animation.DROP,
        icon: {
            path        : google.maps.SymbolPath.CIRCLE,
            scale       : 14,
            fillColor   : (currentOwnerLat != 0 && currentOwnerLat != '0') ? '#22c55e' : '#f59e0b',
            fillOpacity : 1,
            strokeColor : '#ffffff',
            strokeWeight: 3
        },
        cursor: 'default'       // ❌ No grab cursor
    });

    // ❌ Removed dragend and click listeners - map is view-only

    // Add reference markers for other hostels (view-only)
    OWNER_HOSTELS.forEach(function(h) {
        if (h.latitude && h.latitude !== 0) {
            const color  = h.is_verified === 1 ? '#22c55e' : '#f59e0b';
            const marker = new google.maps.Marker({
                position : { lat: h.latitude, lng: h.longitude },
                map      : ownerMap,
                title    : h.name,
                draggable: false,    // View-only
                icon     : { 
                    path: google.maps.SymbolPath.CIRCLE, 
                    scale: 8, 
                    fillColor: color, 
                    fillOpacity: 0.8, 
                    strokeColor: '#fff', 
                    strokeWeight: 2 
                },
                cursor: 'pointer'    // Only for info window
            });
            const iw = new google.maps.InfoWindow();
            marker.addListener('click', function() {
                iw.setContent('<div style="padding:5px;"><strong>' + h.name + '</strong><br>📍 ' + h.area + '</div>');
                iw.open(ownerMap, marker);
            });
        }
    });
}

// ❌ Removed updateOwnerCoords function - no saving allowed

function switchOwnerHostel() {
    const sel = document.getElementById('ownerMapHostelSelect');
    if (!sel) return;
    const opt    = sel.options[sel.selectedIndex];
    const newLat = parseFloat(opt.dataset.lat);
    const newLng = parseFloat(opt.dataset.lng);
    const hasLocation = (newLat !== 0 && !isNaN(newLat) && newLng !== 0 && !isNaN(newLng));
    
    document.getElementById('ownerCurrentCoords').textContent = hasLocation 
        ? 'Lat: ' + newLat + ' | Lng: ' + newLng 
        : 'No location set for this hostel';
    
    if (ownerMap && ownerMarker) {
        if (hasLocation) {
            const pos = { lat: newLat, lng: newLng };
            ownerMap.setCenter(pos);
            ownerMarker.setPosition(pos);
            ownerMarker.setTitle('Hostel Location');
            ownerMarker.setIcon({
                path: google.maps.SymbolPath.CIRCLE,
                scale: 14,
                fillColor: '#22c55e',
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 3
            });
        } else {
            // Show a default center but don't show marker at 0,0
            ownerMap.setCenter({ lat: 24.8607, lng: 67.0011 });
            ownerMarker.setMap(null);
            ownerMarker.setMap(ownerMap);
            ownerMarker.setPosition({ lat: 24.8607, lng: 67.0011 });
            ownerMarker.setIcon({
                path: google.maps.SymbolPath.CIRCLE,
                scale: 14,
                fillColor: '#f59e0b',
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 3
            });
        }
    }
    currentOwnerLat = newLat;
    currentOwnerLng = newLng;
}

// ══════════════════════════════════════════════════════════
//  GOOGLE MAP — ADD HOSTEL MODAL MAP PICKER
// ══════════════════════════════════════════════════════════
let addHostelMap    = null;
let addHostelMarker = null;
let addMapInit      = false;

// Default: Lahore / Pakistan center
const DEFAULT_LAT = 31.5204;
const DEFAULT_LNG = 74.3587;

function initAddHostelMap() {
    const container = document.getElementById('addHostelMap');
    if (!container) return;
    if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
        setTimeout(initAddHostelMap, 500); return;
    }
    if (addMapInit) {
        // Just trigger resize so map renders correctly inside modal
        google.maps.event.trigger(addHostelMap, 'resize');
        return;
    }
    addMapInit = true;

    addHostelMap = new google.maps.Map(container, {
        zoom             : 13,
        center           : { lat: DEFAULT_LAT, lng: DEFAULT_LNG },
        mapTypeControl   : false,
        streetViewControl: false,
        fullscreenControl: false,
        zoomControl      : true
    });

    addHostelMarker = new google.maps.Marker({
        position : { lat: DEFAULT_LAT, lng: DEFAULT_LNG },
        map      : addHostelMap,
        draggable: true,
        title    : 'Drag to set hostel location',
        animation: google.maps.Animation.DROP,
        icon: {
            path        : google.maps.SymbolPath.CIRCLE,
            scale       : 14,
            fillColor   : '#14b8a6',
            fillOpacity : 1,
            strokeColor : '#ffffff',
            strokeWeight : 3
        }
    });

    // Try to use browser geolocation to center map on owner's city
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            const loc = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            addHostelMap.setCenter(loc);
            addHostelMarker.setPosition(loc);
            updateAddHostelCoords(loc.lat, loc.lng);
        }, function() {/* ignore */}, { timeout: 5000 });
    }

    addHostelMarker.addListener('dragend', function(e) {
        updateAddHostelCoords(e.latLng.lat(), e.latLng.lng());
    });
    addHostelMap.addListener('click', function(e) {
        addHostelMarker.setPosition(e.latLng);
        updateAddHostelCoords(e.latLng.lat(), e.latLng.lng());
    });
}

function updateAddHostelCoords(lat, lng) {
    const latStr = lat.toFixed(7);
    const lngStr = lng.toFixed(7);
    document.getElementById('addHlat').value = latStr;
    document.getElementById('addHlng').value = lngStr;
    const display = document.getElementById('addMapCoordsDisplay');
    if (display) display.textContent = 'Lat: ' + latStr + ' | Lng: ' + lngStr;
}

// ══════════════════════════════════════════════════════════
//  INIT ON PAGE LOAD
// ══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();

    // If map location panel is active on page load (after POST redirect)
    const activePanel = '<?= $active_panel ?>';
    if (activePanel === 'maplocation') {
        setTimeout(initOwnerMap, 300);
    }

    // Set correct page title for active panel after POST
    if (titles[activePanel]) {
        document.getElementById('pageTitle').textContent = titles[activePanel][0];
        document.getElementById('pageSub').textContent   = titles[activePanel][1];
    }
});
</script>
</body>
</html>
<?php
// ══════════════════════════════════════════════════════════
//  HostelHunt — Student Dashboard
//  student_dashboard.php
// ══════════════════════════════════════════════════════════

session_start();

// ─── DB Config ────────────────────────────────────────────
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

// ─── Auth Check ───────────────────────────────────────────
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.php?msg=Please+login+first'); exit;
}
if ($_SESSION['role'] !== 'student') {
    header('Location: login.php?msg=Access+denied'); exit;
}
$student_id = $_SESSION['user_id'];

// ─── Fetch Student Data ────────────────────────────────────
$stmt = $pdo->prepare("SELECT u.id, u.full_name, u.email, u.phone, u.role, sd.university_name FROM users u LEFT JOIN student_details sd ON sd.user_id = u.id WHERE u.id = ? AND u.role = 'student'");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) { session_destroy(); header('Location: login.php?msg=Invalid+session'); exit; }

// ─── Handle Profile Update ────────────────────────────────
$profile_success = ''; $profile_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name  = trim($_POST['full_name']);
    $new_phone = trim($_POST['phone']);
    $new_uni   = trim($_POST['university_name']);
    $new_pass  = trim($_POST['new_password']);
    $conf_pass = trim($_POST['confirm_password']);

    if ($new_name && $new_phone) {
        $upd = $pdo->prepare("UPDATE users SET full_name=?, phone=? WHERE id=?");
        $upd->execute([$new_name, $new_phone, $student_id]);

        $chk = $pdo->prepare("SELECT id FROM student_details WHERE user_id=?");
        $chk->execute([$student_id]);
        if ($chk->fetch()) {
            $upd2 = $pdo->prepare("UPDATE student_details SET university_name=? WHERE user_id=?");
            $upd2->execute([$new_uni, $student_id]);
        } else {
            $ins2 = $pdo->prepare("INSERT INTO student_details (user_id, university_name) VALUES (?,?)");
            $ins2->execute([$student_id, $new_uni]);
        }

        if ($new_pass !== '') {
            if ($new_pass === $conf_pass) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $student_id]);
                $profile_success = 'Profile and password updated successfully!';
            } else {
                $profile_error = 'Passwords do not match.';
            }
        } else {
            $profile_success = 'Profile updated successfully!';
        }

        $stmt->execute([$student_id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $profile_error = 'Name and phone are required.';
    }
}

// ─── Handle Toggle Favourite ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_favourite'])) {
    $fav_hostel_id = intval($_POST['fav_hostel_id']);
    if ($fav_hostel_id) {
        $chk = $pdo->prepare("SELECT id FROM wishlist WHERE student_id=? AND hostel_id=?");
        $chk->execute([$student_id, $fav_hostel_id]);
        if ($chk->fetch()) {
            $pdo->prepare("DELETE FROM wishlist WHERE student_id=? AND hostel_id=?")->execute([$student_id, $fav_hostel_id]);
            echo json_encode(['status'=>'removed']); exit;
        } else {
            $pdo->prepare("INSERT INTO wishlist (student_id, hostel_id) VALUES (?,?)")->execute([$student_id, $fav_hostel_id]);
            echo json_encode(['status'=>'added']); exit;
        }
    }
    echo json_encode(['status'=>'error']); exit;
}

// ─── Handle Send Roommate Request ─────────────────────────
$rr_success = ''; $rr_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_rm_request'])) {
    $receiver_id = intval($_POST['receiver_id']);
    if ($receiver_id && $receiver_id !== $student_id) {
        $chk = $pdo->prepare("SELECT id FROM roommate_requests WHERE sender_id=? AND receiver_id=?");
        $chk->execute([$student_id, $receiver_id]);
        if ($chk->fetch()) {
            $rr_error = 'Request already sent to this student!';
        } else {
            $pdo->prepare("INSERT INTO roommate_requests (sender_id, receiver_id, status) VALUES (?,?,'pending')")->execute([$student_id, $receiver_id]);
            $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)")->execute([$receiver_id, '🤝 ' . $student['full_name'] . ' has sent you a roommate request! Go to your Dashboard to accept or reject it.']);
            $rr_success = 'Roommate request sent successfully!';
        }
    }
}

// ─── Handle Accept / Reject Roommate Request ──────────────
$rm_action_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['handle_rm_request'])) {
    $req_id = intval($_POST['req_id']);
    $action = in_array($_POST['action'], ['accept', 'reject']) ? $_POST['action'] : '';
    if ($req_id && $action) {
        $chk = $pdo->prepare("SELECT * FROM roommate_requests WHERE id=? AND receiver_id=? AND status='pending'");
        $chk->execute([$req_id, $student_id]);
        $req_row = $chk->fetch(PDO::FETCH_ASSOC);
        if ($req_row) {
            $new_status = $action === 'accept' ? 'accepted' : 'rejected';
            $pdo->prepare("UPDATE roommate_requests SET status=? WHERE id=?")->execute([$new_status, $req_id]);
            $notif_msg = $action === 'accept'
                ? '✅ ' . $student['full_name'] . ' has accepted your roommate request!'
                : '❌ ' . $student['full_name'] . ' has rejected your roommate request.';
            $pdo->prepare("INSERT INTO student_notifications (student_id, message) VALUES (?,?)")->execute([$req_row['sender_id'], $notif_msg]);
            $rm_action_msg = $action === 'accept' ? 'Request accepted!' : 'Request rejected.';
        }
    }
}

// ─── Handle Make Payment Submit ───────────────────────────
$payment_success = '';
$payment_error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $amt    = floatval($_POST['amount']);
    $b_id   = intval($_POST['booking_id']);
    $method = $_POST['method'];
    $trx    = trim($_POST['trx_id']);

    if ($amt > 0 && $b_id && $method && $trx) {
        $chk = $pdo->prepare("SELECT id FROM payments WHERE transaction_id = ?");
        $chk->execute([$trx]);
        if ($chk->fetch()) {
            $payment_error = 'This Transaction ID already exists. Please check again.';
        } else {
            $ins = $pdo->prepare("INSERT INTO payments (student_id, booking_id, amount, payment_method, transaction_id, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            if ($ins->execute([$student_id, $b_id, $amt, $method, $trx])) {
                $payment_success = 'Payment submitted! Owner will verify and confirm soon.';
            } else {
                $payment_error = 'Something went wrong. Please try again.';
            }
        }
    } else {
        $payment_error = 'Please fill all fields correctly.';
    }
}

// ─── Handle Mark Notifications as Read ────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $pdo->prepare("UPDATE student_notifications SET is_read = 1 WHERE student_id = ?")->execute([$student_id]);
    $profile_success = 'All notifications marked as read.';
}

// ─── Payment Stats ────────────────────────────────────────
$v_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as v_total FROM payments WHERE student_id = ? AND status = 'success'");
$v_stmt->execute([$student_id]);
$verified_payments = $v_stmt->fetch()['v_total'];

$p_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as p_total FROM payments WHERE student_id = ? AND status = 'pending'");
$p_stmt->execute([$student_id]);
$pending_payments = $p_stmt->fetch()['p_total'];

// ─── Fetch Bookings ───────────────────────────────────────
$bookings_stmt = $pdo->prepare("SELECT b.*, h.name AS hostel_name, h.area, r.room_name, r.price_night FROM bookings b LEFT JOIN hostels h ON h.id = b.hostel_id LEFT JOIN rooms r ON r.id = b.room_id WHERE b.student_id = ? ORDER BY b.id DESC LIMIT 10");
$bookings_stmt->execute([$student_id]);
$bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Payments ──────────────────────────────────────
$payments_stmt = $pdo->prepare("SELECT p.*, h.name AS hostel_name FROM payments p LEFT JOIN bookings b ON b.id = p.booking_id LEFT JOIN hostels h ON h.id = b.hostel_id WHERE p.student_id = ? ORDER BY p.paid_at DESC LIMIT 20");
$payments_stmt->execute([$student_id]);
$payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Complaints ─────────────────────────────────────
$complaints_stmt = $pdo->prepare("SELECT c.*, h.name AS hostel_name, c.reply, c.reply_at FROM complaints c LEFT JOIN hostels h ON h.id = c.hostel_id WHERE c.student_id = ? ORDER BY c.created_at DESC");
$complaints_stmt->execute([$student_id]);
$complaints = $complaints_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Reviews ────────────────────────────────────────
$reviews_stmt = $pdo->prepare("SELECT r.*, h.name AS hostel_name FROM reviews r LEFT JOIN hostels h ON h.id = r.hostel_id WHERE r.student_id = ? ORDER BY r.created_at DESC");
$reviews_stmt->execute([$student_id]);
$reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Wishlist ──────────────────────────────────────
$wishlist_stmt = $pdo->prepare("SELECT w.*, h.name AS hostel_name, h.area, h.min_price, h.rating, hi.image_url FROM wishlist w LEFT JOIN hostels h ON h.id = w.hostel_id LEFT JOIN hostel_images hi ON hi.hostel_id = h.id AND hi.is_main = 1 WHERE w.student_id = ? ORDER BY w.saved_at DESC");
$wishlist_stmt->execute([$student_id]);
$wishlist = $wishlist_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Build wishlist hostel IDs set ───────────────────────
$wishlist_ids = array_column($wishlist, 'hostel_id');

// ─── Fetch Roommate Profile ───────────────────────────────
$roommate_profile_stmt = $pdo->prepare("SELECT * FROM roommate_profiles WHERE student_id = ?");
$roommate_profile_stmt->execute([$student_id]);
$my_roommate_profile = $roommate_profile_stmt->fetch(PDO::FETCH_ASSOC);

// ─── Fetch Roommate Matches ───────────────────────────────
$roommate_matches = [];
if ($my_roommate_profile) {
    $already_req_stmt = $pdo->prepare("SELECT CASE WHEN sender_id=? THEN receiver_id ELSE sender_id END as other_id FROM roommate_requests WHERE sender_id=? OR receiver_id=?");
    $already_req_stmt->execute([$student_id, $student_id, $student_id]);
    $already_req_ids = array_column($already_req_stmt->fetchAll(PDO::FETCH_ASSOC), 'other_id');
    $already_req_ids[] = $student_id;
    $placeholders = implode(',', array_fill(0, count($already_req_ids), '?'));

    $rm_stmt = $pdo->prepare("SELECT rp.*, u.full_name, u.email, u.phone, sd.university_name FROM roommate_profiles rp LEFT JOIN users u ON u.id = rp.student_id LEFT JOIN student_details sd ON sd.user_id = rp.student_id WHERE rp.student_id NOT IN ($placeholders) AND rp.budget_range = ? AND rp.lifestyle = ? AND (rp.gender_preference = ? OR rp.gender_preference = 'any') LIMIT 6");
    $rm_params = array_merge($already_req_ids, [$my_roommate_profile['budget_range'], $my_roommate_profile['lifestyle'], $my_roommate_profile['gender_preference']]);
    $rm_stmt->execute($rm_params);
    $roommate_matches = $rm_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ─── Fetch Received Roommate Requests ─────────────────────
$received_requests_stmt = $pdo->prepare("
    SELECT rr.*, u.full_name AS sender_name, u.email AS sender_email, u.phone AS sender_phone,
           sd.university_name AS sender_uni, rp.budget_range, rp.lifestyle, rp.gender_preference, rp.bio
    FROM roommate_requests rr
    LEFT JOIN users u ON u.id = rr.sender_id
    LEFT JOIN student_details sd ON sd.user_id = rr.sender_id
    LEFT JOIN roommate_profiles rp ON rp.student_id = rr.sender_id
    WHERE rr.receiver_id = ? ORDER BY rr.created_at DESC
");
$received_requests_stmt->execute([$student_id]);
$received_requests = $received_requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Sent Roommate Requests ─────────────────────────
$sent_requests_stmt = $pdo->prepare("
    SELECT rr.*, u.full_name AS receiver_name, u.email AS receiver_email,
           rp.budget_range, rp.lifestyle, rp.gender_preference
    FROM roommate_requests rr
    LEFT JOIN users u ON u.id = rr.receiver_id
    LEFT JOIN roommate_profiles rp ON rp.student_id = rr.receiver_id
    WHERE rr.sender_id = ? ORDER BY rr.created_at DESC
");
$sent_requests_stmt->execute([$student_id]);
$sent_requests = $sent_requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Accepted Connections ───────────────────────────
$conn_stmt = $pdo->prepare("
    SELECT rr.*,
           CASE WHEN rr.sender_id=? THEN rr.receiver_id ELSE rr.sender_id END AS other_id,
           CASE WHEN rr.sender_id=? THEN u2.full_name ELSE u1.full_name END AS other_name,
           CASE WHEN rr.sender_id=? THEN u2.email ELSE u1.email END AS other_email
    FROM roommate_requests rr
    LEFT JOIN users u1 ON u1.id = rr.sender_id
    LEFT JOIN users u2 ON u2.id = rr.receiver_id
    WHERE (rr.sender_id=? OR rr.receiver_id=?) AND rr.status='accepted'
    ORDER BY rr.created_at DESC
");
$conn_stmt->execute([$student_id, $student_id, $student_id, $student_id, $student_id]);
$accepted_connections = $conn_stmt->fetchAll(PDO::FETCH_ASSOC);

$pending_received_count = count(array_filter($received_requests, fn($r) => $r['status'] === 'pending'));
$total_rm_requests = $pending_received_count;

// ─── Fetch Area Safety ───────────────────────────────────
$safety_stmt = $pdo->query("SELECT * FROM area_safety ORDER BY safety_score DESC");
$safety_data = $safety_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Hostels ────────────────────────────────────────
$hostels_stmt = $pdo->query("SELECT h.*, hi.image_url FROM hostels h LEFT JOIN hostel_images hi ON hi.hostel_id = h.id AND hi.is_main = 1 WHERE h.is_verified = 1 ORDER BY h.rating DESC LIMIT 12");
$hostels_browse = $hostels_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Fetch Student Notifications ──────────────────────────
$notif_stmt = $pdo->prepare("SELECT * FROM student_notifications WHERE student_id = ? ORDER BY created_at DESC LIMIT 30");
$notif_stmt->execute([$student_id]);
$student_notifs = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);
$unread_notif_count = count(array_filter($student_notifs, fn($n) => !$n['is_read']));

// ─── Fetch All Hostels for Map ────────────────────────────
$map_hostels_stmt = $pdo->query("SELECT id, name, area, min_price, latitude, longitude, is_verified, rating, reviews_count FROM hostels WHERE is_verified = 1 OR is_verified = 0 ORDER BY id DESC");
$map_hostels = $map_hostels_stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Stats ───────────────────────────────────────────────
$total_bookings   = count($bookings);
$total_payments   = array_sum(array_column($payments, 'amount'));
$total_complaints = count($complaints);
$total_reviews    = count($reviews);

// ─── Handle Complaint Submit ──────────────────────────────
$complaint_success = ''; $complaint_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_complaint'])) {
    $hostel_id = intval($_POST['hostel_id']); $subject = trim($_POST['subject']); $description = trim($_POST['description']);
    if ($hostel_id && $subject && $description) {
        $ins = $pdo->prepare("INSERT INTO complaints (student_id, hostel_id, subject, description) VALUES (?,?,?,?)");
        $ins->execute([$student_id, $hostel_id, $subject, $description]);
        $complaint_success = 'Complaint submitted successfully!';
        $complaints_stmt->execute([$student_id]); $complaints = $complaints_stmt->fetchAll(PDO::FETCH_ASSOC);
    } else { $complaint_error = 'Please fill all fields.'; }
}

// ─── Handle Review Submit ─────────────────────────────────
$review_success = ''; $review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $r_hostel_id = intval($_POST['r_hostel_id']); $rating = intval($_POST['rating']); $comment = trim($_POST['comment']); $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    if ($r_hostel_id && $rating >= 1 && $rating <= 5 && $comment) {
        $ins = $pdo->prepare("INSERT INTO reviews (student_id, hostel_id, rating, comment, is_anonymous) VALUES (?,?,?,?,?)");
        $ins->execute([$student_id, $r_hostel_id, $rating, $comment, $is_anonymous]);
        $review_success = 'Review submitted!';
    } else { $review_error = 'Please fill all fields correctly.'; }
}

// ─── Handle Roommate Profile Save ────────────────────────
$roommate_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_roommate'])) {
    $budget = $_POST['budget_range']; $lifestyle = $_POST['lifestyle']; $gender = $_POST['gender_preference']; $bio = trim($_POST['bio']);
    if ($my_roommate_profile) {
        $upd = $pdo->prepare("UPDATE roommate_profiles SET budget_range=?, lifestyle=?, gender_preference=?, bio=? WHERE student_id=?");
        $upd->execute([$budget, $lifestyle, $gender, $bio, $student_id]);
    } else {
        $ins = $pdo->prepare("INSERT INTO roommate_profiles (student_id, budget_range, lifestyle, gender_preference, bio) VALUES (?,?,?,?,?)");
        $ins->execute([$student_id, $budget, $lifestyle, $gender, $bio]);
    }
    $roommate_success = 'Profile saved!';
    $roommate_profile_stmt->execute([$student_id]); $my_roommate_profile = $roommate_profile_stmt->fetch(PDO::FETCH_ASSOC);
}

// ─── Handle Booking Visit ─────────────────────────────────
$booking_success = ''; $booking_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_visit'])) {
    $bh_id = intval($_POST['bh_id']); $visit_date = $_POST['visit_date']; $visit_time = $_POST['visit_time'];
    if ($bh_id && $visit_date && $visit_time) {
        $ins = $pdo->prepare("INSERT INTO bookings (student_id, hostel_id, visit_date, visit_time, booking_type, status) VALUES (?,?,?,?,'visit','pending')");
        $ins->execute([$student_id, $bh_id, $visit_date, $visit_time]);
        $booking_success = 'Visit booking submitted! Owner will confirm soon.';
    } else { $booking_error = 'Please fill all booking fields.'; }
}

function statusColor($s) {
    return match($s) {
        'confirmed'   => '#22c55e',
        'pending'     => '#f59e0b',
        'cancelled'   => '#ef4444',
        'completed'   => '#6366f1',
        'success'     => '#22c55e',
        'failed'      => '#ef4444',
        'open'        => '#f59e0b',
        'in-progress' => '#8b5cf6',
        'resolved'    => '#22c55e',
        'accepted'    => '#22c55e',
        'rejected'    => '#ef4444',
        default       => '#94a3b8',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="responsive.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HostelHunt — Student Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDXOq871XZ3_fvbWNPtJRU8dQBotqQdarM&libraries=places"></script>

<style>
:root {
    --sidebar-bg:    #0f1535;
    --sidebar-w:     220px;
    --accent-cyan:   #00c2e0;
    --accent-blue:   #4e8bff;
    --accent-green:  #22c55e;
    --accent-amber:  #f59e0b;
    --accent-purple: #8b5cf6;
    --accent-coral:  #f87171;
    --bg-page:       #f5f6fa;
    --bg-card:       #ffffff;
    --ink:           #1a1f36;
    --ink-60:        #6b7694;
    --ink-30:        #b0b8d3;
    --border:        #e8ebf5;
    --nav-text:      rgba(255,255,255,0.45);
    --nav-active:    #ffffff;
    --nav-hover:     rgba(255,255,255,0.08);
    --nav-active-bg: rgba(78,139,255,0.18);
    --radius:        14px;
    --radius-sm:     9px;
    --font:          'DM Sans', sans-serif;
    --font-serif:    'DM Serif Display', serif;
    --shadow-card:   0 1px 3px rgba(26,31,54,0.06),0 4px 16px rgba(26,31,54,0.04);
    --shadow-lg:     0 8px 32px rgba(26,31,54,0.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:var(--font);background:var(--bg-page);color:var(--ink);min-height:100vh;overflow-x:hidden;}
a{color:inherit;text-decoration:none;}

/* ══ SIDEBAR ══ */
.sidebar{width:var(--sidebar-w);background:var(--sidebar-bg);position:fixed;top:0;left:0;height:100vh;z-index:200;overflow-y:auto;overflow-x:hidden;display:flex;flex-direction:column;border-right:1px solid rgba(255,255,255,0.05);transition:transform .3s cubic-bezier(.4,0,.2,1);}
.sidebar::-webkit-scrollbar{width:0;}
.sidebar-user{padding:20px 16px;border-bottom:1px solid rgba(255,255,255,0.06);}
.sb-user-row{display:flex;align-items:center;gap:10px;}
.sb-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-family:var(--font-serif);font-size:16px;color:#fff;flex-shrink:0;position:relative;}
.sb-avatar-dot{width:9px;height:9px;background:var(--accent-green);border:2px solid var(--sidebar-bg);border-radius:50%;position:absolute;bottom:0;right:0;}
.sb-name{font-size:13px;font-weight:600;color:#fff;line-height:1.3;}
.sb-role{font-size:10.5px;color:var(--accent-cyan);font-weight:500;letter-spacing:.4px;margin-top:1px;}
.nav-section{padding:10px 10px 0;}
.nav-label{font-size:9.5px;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,0.2);padding:10px 8px 5px;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:all .18s ease;margin-bottom:1px;font-size:13px;color:var(--nav-text);font-weight:500;border:none;background:none;width:100%;text-align:left;font-family:var(--font);position:relative;letter-spacing:.1px;}
.nav-item:hover{background:var(--nav-hover);color:rgba(255,255,255,0.75);}
.nav-item.active{background:var(--nav-active-bg);color:var(--nav-active);}
.nav-item.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--accent-cyan);border-radius:0 3px 3px 0;}
.nav-icon-wrap{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.06);transition:all .18s ease;}
.nav-item:hover .nav-icon-wrap{background:rgba(255,255,255,0.1);border-color:rgba(255,255,255,0.12);}
.nav-item.active .nav-icon-wrap{background:rgba(78,139,255,0.22);border-color:rgba(78,139,255,0.35);}
.nav-icon-wrap svg{width:15px;height:15px;stroke-width:2;stroke:rgba(255,255,255,0.45);fill:none;transition:stroke .18s ease;display:block;}
.nav-item:hover .nav-icon-wrap svg{stroke:rgba(255,255,255,0.85);}
.nav-item.active .nav-icon-wrap svg{stroke:var(--accent-cyan);}
.nav-badge{margin-left:auto;background:var(--accent-blue);color:#fff;font-size:9.5px;font-weight:700;padding:2px 7px;border-radius:10px;min-width:18px;text-align:center;}
.nav-badge.red{background:#ef4444;}
.sidebar-footer{margin-top:auto;padding:14px 10px;border-top:1px solid rgba(255,255,255,0.05);}
.logout-btn{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:8px;background:rgba(239,68,68,0.08);color:#f87171;border:1px solid rgba(239,68,68,0.15);cursor:pointer;font-size:13px;font-weight:600;width:100%;transition:all .18s;font-family:var(--font);}
.logout-btn:hover{background:rgba(239,68,68,0.16);}
.logout-btn svg{width:14px;height:14px;stroke:#f87171;stroke-width:2;fill:none;flex-shrink:0;}

/* ══ LAYOUT ══ */
.layout{display:flex;min-height:100vh;}
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;}
.topbar{padding:14px 28px;background:#fff;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;box-shadow:0 1px 0 var(--border);}
.page-title{font-family:var(--font-serif);font-size:20px;color:var(--ink);}
.page-sub{font-size:12px;color:var(--ink-60);margin-top:1px;}
.topbar-pill{font-size:12px;color:var(--ink-60);background:var(--bg-page);padding:5px 12px;border-radius:6px;border:1px solid var(--border);font-weight:500;}
.header-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:600;color:#fff;cursor:pointer;font-family:var(--font-serif);box-shadow:0 2px 5px rgba(0,0,0,.1);}

/* Content */
.content{padding:24px 28px;flex:1;}
.panel{display:none;}
.panel.active{display:block;animation:fadeUp .28s ease;}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

/* ══ STAT CARDS ══ */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px;}
.stat-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:22px 20px;box-shadow:var(--shadow-card);transition:transform .2s,box-shadow .2s;}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-lg);}
.stat-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px;}
.stat-label{font-size:12.5px;color:var(--ink-60);font-weight:500;margin-bottom:6px;}
.stat-num{font-size:26px;font-weight:700;color:var(--ink);line-height:1;font-family:var(--font-serif);}
.stat-icon-box{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.stat-icon-box.yellow{background:#fef9c3;}.stat-icon-box.cyan{background:#cffafe;}.stat-icon-box.green{background:#dcfce7;}.stat-icon-box.red{background:#fee2e2;}.stat-icon-box.purple{background:#f3e8ff;}

/* ══ MAP CARD ══ */
.map-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:0;overflow:hidden;margin-bottom:20px;box-shadow:var(--shadow-card);}
.map-card .card-head{padding:18px 22px 10px 22px;}
.map-card .card-body{padding:0 22px 22px 22px;}
.map-legend{display:flex;gap:20px;margin-top:12px;padding:10px 0;flex-wrap:wrap;border-top:1px solid var(--border);}
.legend-dot{width:12px;height:12px;border-radius:50%;display:inline-block;margin-right:6px;}
.legend-text{font-size:11px;color:var(--ink-60);}

/* ══ CARDS ══ */
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:22px 24px;box-shadow:var(--shadow-card);margin-bottom:20px;}
.card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;}
.card-title{font-family:var(--font-serif);font-size:16px;color:var(--ink);display:flex;align-items:center;gap:8px;}
.card-icon{width:30px;height:30px;border-radius:8px;background:var(--bg-page);display:flex;align-items:center;justify-content:center;font-size:14px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.section-gap{margin-bottom:20px;}

/* ══ TABLE ══ */
.data-table{width:100%;border-collapse:collapse;font-size:13px;}
.data-table th{background:var(--bg-page);color:var(--ink-60);font-size:10.5px;text-transform:uppercase;letter-spacing:1px;padding:10px 14px;text-align:left;font-weight:600;border-bottom:1px solid var(--border);}
.data-table td{padding:12px 14px;border-bottom:1px solid var(--border);color:var(--ink);vertical-align:middle;}
.data-table tr:last-child td{border-bottom:none;}
.data-table tr:hover td{background:var(--bg-page);}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize;}

/* Hostel cards */
.hostel-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.hostel-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow-card);transition:transform .2s,border-color .2s,box-shadow .2s;}
.hostel-card:hover{transform:translateY(-3px);border-color:var(--accent-blue);box-shadow:var(--shadow-lg);}
.hostel-img{width:100%;height:155px;background:#eef0f8;display:flex;align-items:center;justify-content:center;font-size:40px;color:var(--ink-30);overflow:hidden;position:relative;}
.hostel-img img{width:100%;height:100%;object-fit:cover;}
.hostel-fav-btn{position:absolute;top:10px;right:10px;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.92);border:none;cursor:pointer;font-size:17px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.15);transition:transform .2s,background .18s;z-index:2;}
.hostel-fav-btn:hover{transform:scale(1.15);background:#fff;}
.hostel-info{padding:14px 16px;}
.hostel-name{font-family:var(--font-serif);font-size:15px;color:var(--ink);margin-bottom:3px;}
.hostel-area{font-size:12px;color:var(--ink-60);margin-bottom:10px;}
.hostel-footer{display:flex;justify-content:space-between;align-items:center;}
.hostel-price{font-weight:700;color:var(--accent-blue);font-size:14px;}
.hostel-rating{font-size:12px;color:var(--ink-60);}
.star{color:var(--accent-amber);}

/* Roommate */
.roommate-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px;box-shadow:var(--shadow-card);transition:border-color .2s,transform .2s;}
.roommate-card:hover{border-color:var(--accent-blue);transform:translateY(-2px);}
.rm-av{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-family:var(--font-serif);font-size:18px;color:#fff;margin-bottom:10px;}
.rm-name{font-family:var(--font-serif);font-size:14px;color:var(--ink);}
.rm-detail{font-size:12px;color:var(--ink-60);margin:2px 0;}
.rm-tag{display:inline-block;font-size:11px;padding:2px 9px;border-radius:8px;background:#eff6ff;color:var(--accent-blue);border:1px solid #dbeafe;margin:4px 3px 0 0;font-weight:600;}

/* Wishlist */
.wish-card{display:flex;gap:14px;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:14px;box-shadow:var(--shadow-card);transition:border-color .2s,transform .2s;align-items:center;}
.wish-card:hover{border-color:var(--accent-blue);transform:translateY(-2px);}
.wish-img{width:74px;height:74px;border-radius:10px;background:var(--bg-page);overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:26px;}
.wish-img img{width:100%;height:100%;object-fit:cover;}
.wish-name{font-family:var(--font-serif);font-size:14px;color:var(--ink);margin-bottom:2px;}
.wish-area{font-size:12px;color:var(--ink-60);}
.wish-price{font-size:14px;font-weight:700;color:var(--accent-blue);margin-top:4px;}

/* Safety */
.safety-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;box-shadow:var(--shadow-card);transition:border-color .2s,transform .2s;}
.safety-card:hover{border-color:var(--accent-blue);transform:translateY(-2px);}
.safety-area-name{font-family:var(--font-serif);font-size:15px;color:var(--ink);margin-bottom:14px;}
.safety-score-big{font-family:var(--font-serif);font-size:36px;color:var(--ink);text-align:center;margin-bottom:2px;line-height:1;}
.safety-label{display:flex;justify-content:space-between;font-size:12px;color:var(--ink-60);margin-bottom:5px;font-weight:500;}
.safety-bar{height:5px;background:var(--border);border-radius:3px;overflow:hidden;margin-bottom:12px;}
.safety-fill{height:100%;border-radius:3px;}
.fill-green{background:var(--accent-green);}.fill-blue{background:var(--accent-blue);}.fill-amber{background:var(--accent-amber);}

/* Forms */
.form-group{display:flex;flex-direction:column;gap:5px;margin-bottom:14px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.form-label{font-size:11px;color:var(--ink-60);font-weight:600;text-transform:uppercase;letter-spacing:.8px;}
.form-control{background:var(--bg-page);border:1.5px solid var(--border);border-radius:var(--radius-sm);color:var(--ink);padding:9px 13px;font-size:13.5px;font-family:var(--font);outline:none;transition:border-color .18s,box-shadow .18s;width:100%;}
.form-control:focus{border-color:var(--accent-blue);box-shadow:0 0 0 3px rgba(78,139,255,.12);background:#fff;}
textarea.form-control{min-height:88px;resize:vertical;}
input[type="checkbox"]{accent-color:var(--accent-blue);width:14px;height:14px;}
.checkbox-row{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ink-60);}

/* Buttons */
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 20px;border-radius:var(--radius-sm);font-family:var(--font);font-size:13px;font-weight:600;cursor:pointer;border:none;transition:all .18s;letter-spacing:.1px;}
.btn-primary{background:var(--accent-blue);color:#fff;box-shadow:0 2px 8px rgba(78,139,255,.3);}
.btn-primary:hover{background:#3a7ef5;transform:translateY(-1px);}
.btn-outline{background:transparent;border:1.5px solid var(--border);color:var(--ink-60);}
.btn-outline:hover{border-color:var(--accent-blue);color:var(--accent-blue);background:#eff6ff;}
.btn-cyan{background:var(--accent-cyan);color:#fff;box-shadow:0 2px 8px rgba(0,194,224,.3);}
.btn-cyan:hover{background:#00aece;transform:translateY(-1px);}
.btn-green{background:var(--accent-green);color:#fff;box-shadow:0 2px 8px rgba(34,197,94,.3);}
.btn-green:hover{background:#16a34a;transform:translateY(-1px);}
.btn-red{background:#ef4444;color:#fff;box-shadow:0 2px 8px rgba(239,68,68,.25);}
.btn-red:hover{background:#dc2626;transform:translateY(-1px);}
.btn-sm{padding:6px 14px;font-size:12px;}
.btn-full{width:100%;justify-content:center;}

/* Alerts */
.alert{padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:13px;display:flex;align-items:center;gap:8px;font-weight:500;}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#16a34a;}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;}
.alert-warning{background:#fffbeb;border:1px solid #fef3c7;color:#92400e;}
.alert-info{background:#eff6ff;border:1px solid #dbeafe;color:#1d4ed8;}

/* Empty */
.empty-state{text-align:center;padding:44px 20px;}
.empty-icon{font-size:44px;margin-bottom:12px;opacity:.4;}
.empty-text{font-size:13.5px;color:var(--ink-60);}

/* Profile */
.profile-field{display:flex;gap:12px;align-items:center;padding:12px 14px;background:var(--bg-page);border:1px solid var(--border);border-radius:10px;margin-bottom:10px;transition:border-color .18s;}
.profile-field:hover{border-color:var(--accent-blue);}
.profile-field-emoji{font-size:18px;width:24px;text-align:center;}
.profile-field-label{font-size:10px;text-transform:uppercase;letter-spacing:.8px;color:var(--ink-30);font-weight:600;}
.profile-field-val{font-size:13.5px;color:var(--ink);font-weight:500;}

/* Overlay */
.overlay{display:none;position:fixed;inset:0;background:rgba(15,21,53,.55);z-index:90;backdrop-filter:blur(2px);}

/* Complaint */
.complaint-item{background:var(--bg-page);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:10px;transition:border-color .18s;}
.complaint-item:hover{border-color:var(--accent-blue);}
.complaint-reply{background:#f0fdf4;border-left:3px solid var(--accent-green);padding:10px 12px;margin-top:10px;border-radius:6px;font-size:12px;color:#166534;}
.complaint-reply-label{font-weight:600;margin-bottom:4px;color:var(--accent-green);}

/* Steps */
.step-card{display:flex;gap:14px;align-items:flex-start;margin-bottom:16px;}
.step-num{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#fff;flex-shrink:0;font-family:var(--font-serif);}
.step-text{padding-top:6px;font-size:13.5px;color:var(--ink-60);line-height:1.55;}

/* Stars */
.stars-display{color:var(--accent-amber);font-size:14px;}
.star-picker{display:flex;gap:6px;}
.star-picker label{cursor:pointer;font-size:24px;}
.star-picker input{display:none;}

/* ══ Payment Summary Boxes ══ */
.pay-summary-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:22px;}

/* ══ Payment Hero Banner ══ */
.pay-hero{background:linear-gradient(135deg,#0f1535 0%,#1a2755 50%,#0d2444 100%);border-radius:var(--radius);padding:28px 32px;margin-bottom:24px;position:relative;overflow:hidden;border:1px solid rgba(78,139,255,0.2);}
.pay-hero::before{content:'';position:absolute;top:-60px;right:-60px;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(0,194,224,0.15) 0%,transparent 70%);}
.pay-hero::after{content:'';position:absolute;bottom:-40px;left:30%;width:160px;height:160px;border-radius:50%;background:radial-gradient(circle,rgba(78,139,255,0.12) 0%,transparent 70%);}
.pay-hero-inner{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;}
.pay-hero-text h2{font-family:var(--font-serif);font-size:22px;color:#fff;margin-bottom:5px;}
.pay-hero-text p{font-size:13px;color:rgba(255,255,255,0.55);line-height:1.6;}
.pay-hero-stats{display:flex;gap:28px;}
.pay-hero-stat{text-align:center;}
.pay-hero-stat-val{font-family:var(--font-serif);font-size:24px;font-weight:700;color:#fff;line-height:1;}
.pay-hero-stat-label{font-size:10px;color:rgba(255,255,255,0.4);text-transform:uppercase;letter-spacing:1px;margin-top:4px;}
.pay-hero-divider{width:1px;height:44px;background:rgba(255,255,255,0.12);align-self:center;}
.pay-stat-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px;}
.pay-stat-card{background:#fff;border-radius:var(--radius);padding:20px;border:1px solid var(--border);box-shadow:var(--shadow-card);position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s;}
.pay-stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-lg);}
.pay-stat-card-bar{position:absolute;top:0;left:0;right:0;height:3px;}
.bar-green{background:linear-gradient(90deg,#22c55e,#86efac);}.bar-amber{background:linear-gradient(90deg,#f59e0b,#fcd34d);}.bar-blue{background:linear-gradient(90deg,#4e8bff,#93c5fd);}
.pay-stat-card-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:14px;}
.psc-green{background:#f0fdf4;}.psc-amber{background:#fffbeb;}.psc-blue{background:#eff6ff;}
.pay-stat-card-val{font-family:var(--font-serif);font-size:26px;font-weight:700;color:var(--ink);line-height:1;margin-bottom:4px;}
.pay-stat-card-label{font-size:12px;color:var(--ink-60);font-weight:500;}
.pay-stat-card-sub{font-size:11px;margin-top:8px;padding:4px 10px;border-radius:20px;display:inline-block;font-weight:600;}
.sub-green{background:#dcfce7;color:#16a34a;}.sub-amber{background:#fef3c7;color:#a16207;}.sub-blue{background:#dbeafe;color:#1d4ed8;}
.pay-form-card{background:#fff;border-radius:var(--radius);border:1px solid var(--border);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:0;}
.pay-form-header{background:linear-gradient(135deg,#4e8bff 0%,#00c2e0 100%);padding:20px 24px;display:flex;align-items:center;gap:14px;}
.pay-form-header-icon{width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;font-size:22px;}
.pay-form-header-text h3{font-family:var(--font-serif);font-size:18px;color:#fff;margin-bottom:2px;}
.pay-form-header-text p{font-size:12px;color:rgba(255,255,255,0.7);}
.pay-form-body{padding:24px;}
.method-picker{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:14px;}
.method-pill{display:flex;align-items:center;gap:10px;padding:11px 14px;border:2px solid var(--border);border-radius:10px;cursor:pointer;transition:all .18s;background:var(--bg-page);font-size:13px;font-weight:600;color:var(--ink-60);user-select:none;}
.method-pill:hover{border-color:var(--accent-blue);background:#eff6ff;color:var(--accent-blue);}
.method-pill.selected{border-color:var(--accent-blue);background:#eff6ff;color:var(--accent-blue);box-shadow:0 0 0 3px rgba(78,139,255,0.12);}
.method-pill input{display:none;}
.method-pill-icon{font-size:20px;flex-shrink:0;}
.amount-display{background:linear-gradient(135deg,#0f1535,#1e2d5e);border-radius:12px;padding:18px 20px;text-align:center;margin-bottom:14px;border:1px solid rgba(78,139,255,0.2);}
.amount-display-label{font-size:11px;color:rgba(255,255,255,0.45);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;}
.amount-display-val{font-family:var(--font-serif);font-size:36px;color:#fff;line-height:1;}
.amount-display-cur{font-size:16px;color:rgba(255,255,255,0.6);font-weight:400;}
.trx-field-wrap{position:relative;}
.trx-field-wrap .form-control{padding-right:44px;font-family:monospace;font-size:13.5px;letter-spacing:.5px;}
.trx-copy-hint{position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:18px;pointer-events:none;}
.pay-submit-btn{width:100%;padding:14px;background:linear-gradient(135deg,#22c55e,#16a34a);border:none;border-radius:10px;color:#fff;font-family:var(--font);font-size:15px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;box-shadow:0 4px 14px rgba(34,197,94,0.35);transition:all .2s;letter-spacing:.2px;}
.pay-submit-btn:hover{background:linear-gradient(135deg,#16a34a,#15803d);transform:translateY(-1px);box-shadow:0 6px 20px rgba(34,197,94,0.4);}
.pay-submit-btn:disabled{background:#94a3b8;box-shadow:none;cursor:not-allowed;transform:none;}
.pay-steps-timeline{display:flex;flex-direction:column;gap:0;}
.pay-timeline-step{display:flex;gap:14px;position:relative;}
.pay-timeline-step:not(:last-child)::before{content:'';position:absolute;left:17px;top:36px;width:2px;height:calc(100% - 4px);background:var(--border);z-index:0;}
.pay-tl-dot{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0;z-index:1;font-family:var(--font-serif);box-shadow:0 2px 8px rgba(0,0,0,0.15);}
.pay-tl-content{padding:6px 0 22px;}
.pay-tl-title{font-size:13.5px;font-weight:600;color:var(--ink);margin-bottom:2px;}
.pay-tl-desc{font-size:12px;color:var(--ink-60);line-height:1.55;}
.pay-info-box{background:linear-gradient(135deg,#eff6ff,#f0f9ff);border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;margin-bottom:16px;display:flex;gap:12px;align-items:flex-start;}
.pay-info-box-icon{font-size:20px;flex-shrink:0;margin-top:1px;}
.pay-info-box-text{font-size:12.5px;color:#1d4ed8;line-height:1.6;}
.pay-info-box-text strong{font-weight:700;}
.pay-hist-card{background:#fff;border-radius:var(--radius);border:1px solid var(--border);box-shadow:var(--shadow-card);overflow:hidden;}
.pay-hist-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.pay-hist-title{font-family:var(--font-serif);font-size:16px;color:var(--ink);}
.pay-hist-count{font-size:12px;background:var(--bg-page);border:1px solid var(--border);color:var(--ink-60);padding:4px 12px;border-radius:20px;font-weight:600;}
.pay-hist-table{width:100%;border-collapse:collapse;}
.pay-hist-table th{background:#f8f9fd;color:var(--ink-60);font-size:10.5px;text-transform:uppercase;letter-spacing:1px;padding:11px 16px;text-align:left;font-weight:700;border-bottom:1px solid var(--border);}
.pay-hist-table td{padding:13px 16px;border-bottom:1px solid var(--border);color:var(--ink);vertical-align:middle;font-size:13px;}
.pay-hist-table tr:last-child td{border-bottom:none;}
.pay-hist-table tr:hover td{background:#f8f9fd;}
.pay-hostel-cell{display:flex;align-items:center;gap:9px;}
.pay-hostel-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
.pay-method-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:6px;font-size:11.5px;font-weight:600;background:#f1f3f9;color:var(--ink-60);}
.pay-trx-code{font-family:monospace;font-size:11.5px;color:var(--ink-60);background:#f8f9fd;padding:3px 8px;border-radius:5px;border:1px solid var(--border);}
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;}
.status-pill-dot{width:6px;height:6px;border-radius:50%;}
.sp-success{background:#dcfce7;color:#16a34a;}.sp-success .status-pill-dot{background:#22c55e;}
.sp-pending{background:#fef9c3;color:#a16207;}.sp-pending .status-pill-dot{background:#f59e0b;}
.sp-failed{background:#fee2e2;color:#dc2626;}.sp-failed .status-pill-dot{background:#ef4444;}
.pay-hist-footer{padding:14px 20px;border-top:1px solid var(--border);background:#f8f9fd;display:flex;gap:20px;flex-wrap:wrap;}
.pay-legend-item{display:flex;align-items:center;gap:6px;font-size:11.5px;font-weight:600;}

/* ══ DETAIL HERO ══ */
.detail-hero{width:100%;height:260px;background:#eef0f8;border-radius:var(--radius);overflow:hidden;display:flex;align-items:center;justify-content:center;font-size:60px;color:var(--ink-30);margin-bottom:22px;position:relative;}
.detail-hero img{width:100%;height:100%;object-fit:cover;}
.detail-hero-back{position:absolute;top:16px;left:16px;background:rgba(255,255,255,0.92);border:none;border-radius:8px;padding:7px 14px;cursor:pointer;font-size:13px;font-weight:600;font-family:var(--font);display:flex;align-items:center;gap:6px;box-shadow:0 2px 8px rgba(0,0,0,0.12);transition:background .18s;}
.detail-hero-back:hover{background:#fff;}
.detail-hero-fav{position:absolute;top:16px;right:16px;width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.92);border:none;cursor:pointer;font-size:22px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.15);transition:transform .2s;z-index:2;}
.detail-hero-fav:hover{transform:scale(1.1);}
.detail-title{font-family:var(--font-serif);font-size:24px;color:var(--ink);margin-bottom:4px;}
.detail-area{font-size:14px;color:var(--ink-60);margin-bottom:18px;}
.detail-tags{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;}
.detail-tag{padding:5px 13px;border-radius:20px;font-size:12px;font-weight:600;background:var(--bg-page);border:1px solid var(--border);color:var(--ink-60);}
.detail-section-title{font-family:var(--font-serif);font-size:15px;color:var(--ink);margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid var(--border);}
.amenity-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;margin-bottom:18px;}
.amenity-item{background:var(--bg-page);border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-size:12.5px;color:var(--ink-60);display:flex;align-items:center;gap:7px;}

/* Notifications */
.notif-item{display:flex;gap:12px;padding:12px;border-radius:9px;margin-bottom:8px;transition:all .2s;}
.notif-unread{background:#f0f9ff;border:1px solid #bfdbfe;}
.notif-read{background:var(--bg-page);border:1px solid var(--border);}
.notif-icon{font-size:18px;flex-shrink:0;}
.notif-content{flex:1;}
.notif-message{font-size:13px;color:var(--ink);line-height:1.5;}
.notif-time{font-size:10.5px;color:var(--ink-30);margin-top:3px;}
.notif-dot-badge{width:8px;height:8px;border-radius:50%;background:var(--accent-blue);flex-shrink:0;margin-top:6px;}

/* ══ ROOMMATE REQUESTS PANEL STYLES ══ */
.rm-tab-bar{display:flex;gap:4px;background:var(--bg-page);border:1px solid var(--border);border-radius:10px;padding:5px;margin-bottom:22px;}
.rm-tab{flex:1;text-align:center;padding:9px 16px;border-radius:7px;border:none;background:transparent;font-family:var(--font);font-size:13px;font-weight:600;color:var(--ink-60);cursor:pointer;transition:all .18s;display:flex;align-items:center;justify-content:center;gap:7px;}
.rm-tab:hover{background:#fff;color:var(--ink);}
.rm-tab.active{background:#fff;color:var(--accent-blue);box-shadow:0 1px 4px rgba(0,0,0,0.08);}
.rm-tab-count{background:var(--accent-blue);color:#fff;font-size:10px;padding:1px 7px;border-radius:10px;font-weight:700;}
.rm-tab-count.orange{background:var(--accent-amber);}
.rm-tab-count.green{background:var(--accent-green);}
.rm-tab-content{display:none;}
.rm-tab-content.active{display:block;animation:fadeUp .22s ease;}

/* Request Card (Received) */
.rq-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:18px 20px;box-shadow:var(--shadow-card);margin-bottom:14px;transition:border-color .2s,transform .2s;}
.rq-card:hover{border-color:var(--accent-blue);transform:translateY(-2px);}
.rq-card-header{display:flex;align-items:flex-start;gap:14px;margin-bottom:14px;}
.rq-avatar{width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-blue));display:flex;align-items:center;justify-content:center;font-family:var(--font-serif);font-size:20px;color:#fff;flex-shrink:0;}
.rq-info{flex:1;}
.rq-name{font-family:var(--font-serif);font-size:15px;color:var(--ink);margin-bottom:2px;}
.rq-sub{font-size:12px;color:var(--ink-60);line-height:1.5;}
.rq-status{font-size:11px;padding:3px 10px;border-radius:20px;font-weight:700;align-self:flex-start;}
.rq-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;}
.rq-tag{font-size:11px;padding:3px 10px;border-radius:8px;font-weight:600;}
.rq-tag.blue{background:#eff6ff;color:var(--accent-blue);border:1px solid #dbeafe;}
.rq-tag.purple{background:#f3e8ff;color:var(--accent-purple);border:1px solid #e9d5ff;}
.rq-tag.green{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;}
.rq-bio{font-size:12.5px;color:var(--ink-60);line-height:1.6;background:var(--bg-page);border-radius:8px;padding:10px 12px;margin-bottom:12px;border:1px solid var(--border);}
.rq-actions{display:flex;gap:10px;}
.rq-time{font-size:11px;color:var(--ink-30);margin-top:6px;}

/* Sent Request Card */
.sq-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:16px 18px;box-shadow:var(--shadow-card);margin-bottom:12px;display:flex;align-items:center;gap:14px;transition:border-color .2s;}
.sq-card:hover{border-color:var(--accent-blue);}
.sq-avatar{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-family:var(--font-serif);font-size:18px;color:#fff;flex-shrink:0;}
.sq-info{flex:1;}
.sq-name{font-family:var(--font-serif);font-size:14px;color:var(--ink);margin-bottom:2px;}
.sq-sub{font-size:12px;color:var(--ink-60);}
.sq-status-accepted{background:#dcfce7;color:#16a34a;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;}
.sq-status-pending{background:#fef9c3;color:#a16207;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;}
.sq-status-rejected{background:#fee2e2;color:#dc2626;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;}

/* Request Hero Banner */
.rq-hero{background:linear-gradient(135deg,#1e1b4b 0%,#312e81 50%,#1e1b4b 100%);border-radius:var(--radius);padding:24px 28px;margin-bottom:22px;position:relative;overflow:hidden;border:1px solid rgba(139,92,246,0.3);}
.rq-hero::before{content:'';position:absolute;top:-50px;right:-50px;width:180px;height:180px;border-radius:50%;background:radial-gradient(circle,rgba(139,92,246,0.2) 0%,transparent 70%);}
.rq-hero-inner{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;}
.rq-hero-text h2{font-family:var(--font-serif);font-size:20px;color:#fff;margin-bottom:4px;}
.rq-hero-text p{font-size:12.5px;color:rgba(255,255,255,0.5);line-height:1.6;}
.rq-hero-stats{display:flex;gap:24px;}
.rq-hero-stat{text-align:center;}
.rq-hero-stat-val{font-family:var(--font-serif);font-size:22px;color:#fff;line-height:1;}
.rq-hero-stat-label{font-size:10px;color:rgba(255,255,255,0.4);text-transform:uppercase;letter-spacing:.8px;margin-top:3px;}
.rq-hero-divider{width:1px;height:38px;background:rgba(255,255,255,0.12);align-self:center;}

/* Responsive */
@media(max-width:1000px){
    .sidebar{transform:translateX(-100%);}
    .sidebar.open{transform:translateX(0);}
    .main{margin-left:0;}
    .overlay.show{display:block;}
    .stats-row{grid-template-columns:repeat(2,1fr);}
    .hostel-grid{grid-template-columns:repeat(2,1fr);}
    .grid-3{grid-template-columns:repeat(2,1fr);}
    .pay-summary-grid{grid-template-columns:1fr 1fr;}
    .pay-stat-cards{grid-template-columns:1fr 1fr;}
    .pay-hero-stats{gap:16px;}
}
@media(max-width:640px){
    .content{padding:16px;}
    .topbar{padding:12px 16px;}
    .stats-row{grid-template-columns:1fr 1fr;}
    .hostel-grid{grid-template-columns:1fr;}
    .grid-2{grid-template-columns:1fr;}
    .grid-3{grid-template-columns:1fr;}
    .form-row{grid-template-columns:1fr;}
    .pay-summary-grid{grid-template-columns:1fr;}
    .pay-stat-cards{grid-template-columns:1fr;}
    .pay-hero{padding:20px;}
    .pay-hero-inner{flex-direction:column;align-items:flex-start;}
    .pay-hero-stats{gap:12px;}
    .method-picker{grid-template-columns:1fr 1fr;}
    .rm-tab-bar{flex-direction:column;}
    .rq-hero-inner{flex-direction:column;}
}
</style>
</head>
<body>

<div class="layout">

<!-- ══════ SIDEBAR ══════ -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-user">
        <div class="sb-user-row">
            <div class="sb-avatar">
                <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                <div class="sb-avatar-dot"></div>
            </div>
            <div>
                <div class="sb-name"><?= htmlspecialchars(explode(' ', $student['full_name'])[0]) ?></div>
                <div class="sb-role">Student Portal</div>
            </div>
        </div>
    </div>

    <nav class="nav-section">
        <div class="nav-label">Main</div>
        <button class="nav-item active" onclick="showPanel('overview',this)">
            <span class="nav-icon-wrap"><i data-lucide="layout-dashboard"></i></span> Overview
        </button>
        <button class="nav-item" onclick="showPanel('hostels',this)">
            <span class="nav-icon-wrap"><i data-lucide="building-2"></i></span> Browse Hostels
        </button>
        <button class="nav-item" onclick="showPanel('bookings',this)">
            <span class="nav-icon-wrap"><i data-lucide="calendar"></i></span> My Bookings
            <?php if ($total_bookings > 0): ?><span class="nav-badge"><?= $total_bookings ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('book_visit',this)">
            <span class="nav-icon-wrap"><i data-lucide="calendar-check"></i></span> Book a Visit
        </button>
        <button class="nav-item" onclick="showPanel('make_payment',this)">
            <span class="nav-icon-wrap"><i data-lucide="banknote"></i></span> Make Payment
            <?php if ($pending_payments > 0): ?><span class="nav-badge">!</span><?php endif; ?>
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Discover</div>
        <button class="nav-item" onclick="showPanel('roommate',this)">
            <span class="nav-icon-wrap"><i data-lucide="users"></i></span> Roommate Finder
        </button>
        <button class="nav-item" onclick="showPanel('roommate_requests',this)">
            <span class="nav-icon-wrap"><i data-lucide="user-check"></i></span> Roommate Requests
            <?php if ($pending_received_count > 0): ?>
            <span class="nav-badge red"><?= $pending_received_count ?></span>
            <?php elseif (count($accepted_connections) > 0): ?>
            <span class="nav-badge" style="background:var(--accent-green)"><?= count($accepted_connections) ?></span>
            <?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('wishlist',this)">
            <span class="nav-icon-wrap"><i data-lucide="heart"></i></span> Saved / Wishlist
            <?php if (count($wishlist) > 0): ?><span class="nav-badge"><?= count($wishlist) ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('safety',this)">
            <span class="nav-icon-wrap"><i data-lucide="shield-check"></i></span> Safety Score
        </button>
    </nav>

    <nav class="nav-section">
        <div class="nav-label">Manage</div>
        <button class="nav-item" onclick="showPanel('payments',this)">
            <span class="nav-icon-wrap"><i data-lucide="credit-card"></i></span> Payment History
        </button>
        <button class="nav-item" onclick="showPanel('complaints',this)">
            <span class="nav-icon-wrap"><i data-lucide="megaphone"></i></span> Complaints
            <?php if ($total_complaints > 0): ?><span class="nav-badge"><?= $total_complaints ?></span><?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('reviews',this)">
            <span class="nav-icon-wrap"><i data-lucide="star"></i></span> My Reviews
        </button>
        <button class="nav-item" onclick="showPanel('notifications',this)">
            <span class="nav-icon-wrap"><i data-lucide="bell"></i></span> Notifications
            <?php if ($unread_notif_count > 0): ?>
            <span class="nav-badge"><?= $unread_notif_count ?></span>
            <?php endif; ?>
        </button>
        <button class="nav-item" onclick="showPanel('profile',this)">
            <span class="nav-icon-wrap"><i data-lucide="user-circle"></i></span> Profile Settings
        </button>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php">
            <button class="logout-btn">
                <i data-lucide="log-out"></i> Logout
            </button>
        </a>
    </div>
</aside>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<!-- ══════ MAIN ══════ -->
<div class="main">
    <div class="topbar">
        <div>
            <div class="page-title" id="pageTitle">Student Dashboard</div>
            <div class="page-sub" id="pageSubtitle">Welcome back, <?= htmlspecialchars(explode(' ', $student['full_name'])[0]) ?>!</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="topbar-pill"><?= date('d M Y') ?></div>
            <div class="header-avatar"><?= strtoupper(substr($student['full_name'], 0, 1)) ?></div>
        </div>
    </div>

    <div class="content">

    <!-- ══════ PANEL: OVERVIEW ══════ -->
    <div class="panel active" id="panel-overview">
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-top">
                    <div><div class="stat-label">Total Bookings</div><div class="stat-num"><?= $total_bookings ?></div></div>
                    <div class="stat-icon-box cyan">🏨</div>
                </div>
                <div style="margin-top:10px;">
                    <?php $ls = isset($bookings[0]) ? $bookings[0]['status'] : 'none'; ?>
                    <span style="font-size:11px;padding:2px 9px;border-radius:5px;font-weight:600;background:<?= $ls==='confirmed'?'#dcfce7':'#fef9c3' ?>;color:<?= $ls==='confirmed'?'#16a34a':'#a16207' ?>">
                        Latest: <?= ucfirst($ls) ?>
                    </span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <div><div class="stat-label">Verified Paid</div><div class="stat-num" style="font-size:20px">Rs <?= number_format($verified_payments) ?></div></div>
                    <div class="stat-icon-box green">✅</div>
                </div>
                <?php if ($pending_payments > 0): ?>
                <div style="margin-top:10px;padding:6px 10px;background:#fffbeb;border-radius:6px;border:1px solid #fef3c7;">
                    <span style="font-size:11px;color:#92400e;font-weight:600;">⏳ Pending: Rs <?= number_format($pending_payments) ?></span>
                </div>
                <?php else: ?>
                <div style="margin-top:10px;font-size:11px;color:var(--accent-green);font-weight:600;">✓ All payments verified</div>
                <?php endif; ?>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <div><div class="stat-label">My Complaints</div><div class="stat-num"><?= $total_complaints ?></div></div>
                    <div class="stat-icon-box red">🛠️</div>
                </div>
                <div style="margin-top:10px;">
                    <span style="font-size:11px;padding:2px 9px;border-radius:5px;font-weight:600;background:#f1f5f9;color:var(--ink-60);">
                        <?= $total_complaints > 0 ? 'Action Required' : 'All Clear' ?>
                    </span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <div><div class="stat-label">Reviews Posted</div><div class="stat-num"><?= $total_reviews ?></div></div>
                    <div class="stat-icon-box yellow">⭐</div>
                </div>
                <div style="margin-top:10px;color:var(--accent-amber);font-size:14px;">
                    <?= $total_reviews > 0 ? '★ ★ ★ ★ ☆' : '<span style="font-size:12px;color:var(--ink-30)">No ratings yet</span>' ?>
                </div>
            </div>
        </div>

        <!-- === GOOGLE MAP SECTION === -->
        <div class="map-card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">📍</span> Explore Hostels Near You</div>
                <span class="badge" style="background:#dcfce7; color:#16a34a;">View Only</span>
            </div>
            <div class="card-body">
                <div id="studentGoogleMap" style="height:450px;width:100%;border-radius:14px;overflow:hidden;border:1px solid var(--border);"></div>
                <div class="map-legend">
                    <div><span class="legend-dot" style="background:#22c55e;"></span><span class="legend-text">Verified Hostel</span></div>
                    <div><span class="legend-dot" style="background:#f59e0b;"></span><span class="legend-text">Pending Hostel</span></div>
                    <div><span class="legend-dot" style="background:#4e8bff;"></span><span class="legend-text">Location Not Set</span></div>
                    <div><span class="legend-dot" style="background:#ef4444;"></span><span class="legend-text">Flagged / Suspicious</span></div>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><span class="card-icon">📅</span> Recent Bookings</div>
                    <button class="btn btn-outline btn-sm" onclick="showPanel('bookings',null)">View All</button>
                </div>
                <?php if ($bookings): ?>
                <table class="data-table">
                    <thead><tr><th>Hostel</th><th>Type</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($bookings,0,4) as $b): ?>
                    <tr>
                        <td style="font-weight:600"><?= htmlspecialchars($b['hostel_name'] ?? '—') ?></td>
                        <td style="color:var(--ink-60)"><?= ucfirst($b['booking_type']) ?></td>
                        <td><span class="badge" style="background:<?= statusColor($b['status']) ?>18;color:<?= statusColor($b['status']) ?>"><?= ucfirst($b['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings yet</div></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-head">
                    <div class="card-title"><span class="card-icon">❤️</span> Saved Hostels</div>
                    <button class="btn btn-outline btn-sm" onclick="showPanel('wishlist',null)">View All</button>
                </div>
                <?php if ($wishlist): ?>
                <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach (array_slice($wishlist,0,3) as $w): ?>
                <div class="wish-card">
                    <div class="wish-img"><?php if ($w['image_url']): ?><img src="<?= htmlspecialchars($w['image_url']) ?>" alt=""><?php else: ?>🏨<?php endif; ?></div>
                    <div>
                        <div class="wish-name"><?= htmlspecialchars($w['hostel_name']) ?></div>
                        <div class="wish-area">📍 <?= htmlspecialchars($w['area']) ?></div>
                        <div class="wish-price">Rs <?= number_format($w['min_price']) ?>/mo</div>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon">❤️</div><div class="empty-text">No saved hostels</div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══════ PANEL: BROWSE HOSTELS ══════ -->
    <div class="panel" id="panel-hostels">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">🏨</span> Verified Hostels</div>
                <input type="text" class="form-control" id="hostelSearch" placeholder="Search..." style="width:180px" onkeyup="filterHostels()">
            </div>
            <?php if ($hostels_browse): ?>
            <div class="hostel-grid" id="hostelGrid">
            <?php foreach ($hostels_browse as $h):
                $is_fav = in_array($h['id'], $wishlist_ids);
            ?>
            <div class="hostel-card" data-name="<?= strtolower($h['name']) ?>">
                <div class="hostel-img">
                    <?php if ($h['image_url']): ?><img src="<?= htmlspecialchars($h['image_url']) ?>" alt=""><?php else: ?>🏠<?php endif; ?>
                    <button class="hostel-fav-btn" data-id="<?= $h['id'] ?>" onclick="toggleFav(this,<?= $h['id'] ?>)" title="<?= $is_fav ? 'Remove from favourites' : 'Add to favourites' ?>">
                        <?= $is_fav ? '❤️' : '🤍' ?>
                    </button>
                </div>
                <div class="hostel-info">
                    <div class="hostel-name"><?= htmlspecialchars($h['name']) ?></div>
                    <div class="hostel-area">📍 <?= htmlspecialchars($h['area']) ?></div>
                    <div class="hostel-footer">
                        <div class="hostel-price">Rs <?= number_format($h['min_price']) ?>/mo</div>
                        <div class="hostel-rating"><span class="star">★</span> <?= number_format($h['rating'],1) ?> <span style="color:var(--ink-30)">(<?= $h['reviews_count'] ?>)</span></div>
                    </div>
                    <div style="margin-top:12px;display:flex;gap:8px;">
                        <button class="btn btn-outline btn-sm" onclick="showHostelDetail(<?= $h['id'] ?>)">📋 Details</button>
                        <button class="btn btn-primary btn-sm" onclick="quickBookVisit(<?= $h['id'] ?>)">Book Visit</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">🏨</div><div class="empty-text">No hostels found</div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: HOSTEL DETAIL ══════ -->
    <div class="panel" id="panel-hostel_detail">
        <div id="hostelDetailContent">
            <div class="empty-state"><div class="empty-icon">🏨</div><div class="empty-text">Select a hostel to view details.</div></div>
        </div>
    </div>

    <!-- ══════ PANEL: BOOKINGS ══════ -->
    <div class="panel" id="panel-bookings">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">📅</span> All Bookings</div></div>
            <?php if ($bookings): ?>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Hostel</th><th>Area</th><th>Room</th><th>Visit Date</th><th>Time</th><th>Type</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $i => $b): ?>
                <tr>
                    <td style="color:var(--ink-30);font-size:12px"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($b['hostel_name'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($b['area'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($b['room_name'] ?? '—') ?></td>
                    <td><?= $b['visit_date'] ? date('d M Y', strtotime($b['visit_date'])) : '—' ?></td>
                    <td><?= $b['visit_time'] ?? '—' ?></td>
                    <td><?= ucfirst($b['booking_type']) ?></td>
                    <td><span class="badge" style="background:<?= statusColor($b['status']) ?>18;color:<?= statusColor($b['status']) ?>"><?= ucfirst($b['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">📅</div><div class="empty-text">No bookings yet. <button class="btn btn-primary btn-sm" style="margin-top:10px" onclick="showPanel('book_visit',null)">Book a Visit</button></div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: BOOK VISIT ══════ -->
    <div class="panel" id="panel-book_visit">
        <div class="grid-2">
        <div class="card">
            <div class="card-head"><div class="card-title"><span class="card-icon">🗓️</span> Schedule a Visit</div></div>
            <?php if ($booking_success): ?><div class="alert alert-success">✅ <?= $booking_success ?></div><?php endif; ?>
            <?php if ($booking_error): ?><div class="alert alert-error">⚠️ <?= $booking_error ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Select Hostel</label>
                    <select class="form-control" name="bh_id" id="visitHostelSelect" required>
                        <option value="">— Choose Hostel —</option>
                        <?php foreach ($hostels_browse as $h): ?>
                        <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?> (<?= $h['area'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Visit Date</label>
                        <input type="date" class="form-control" name="visit_date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Preferred Time</label>
                        <select class="form-control" name="visit_time" required>
                            <option value="">— Select —</option>
                            <option value="10:00:00">10:00 AM</option>
                            <option value="11:00:00">11:00 AM</option>
                            <option value="12:00:00">12:00 PM</option>
                            <option value="14:00:00">2:00 PM</option>
                            <option value="15:00:00">3:00 PM</option>
                            <option value="16:00:00">4:00 PM</option>
                            <option value="17:00:00">5:00 PM</option>
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit" name="book_visit">🗓️ Confirm Booking</button>
            </form>
        </div>
        <div class="card">
            <div class="card-title" style="margin-bottom:20px"><span class="card-icon">ℹ️</span> How It Works</div>
            <?php foreach ([['1','Select your preferred hostel from the dropdown.','var(--accent-blue)'],['2','Choose a date and time slot that suits you.','var(--accent-cyan)'],['3','Submit — owner receives your request instantly.','var(--accent-green)'],['4','Owner confirms and you get notified.','var(--accent-amber)']] as $s): ?>
            <div class="step-card"><div class="step-num" style="background:<?= $s[2] ?>"><?= $s[0] ?></div><div class="step-text"><?= $s[1] ?></div></div>
            <?php endforeach; ?>
        </div>
        </div>
    </div>

    <!-- ══════ PANEL: MAKE PAYMENT ══════ -->
    <div class="panel" id="panel-make_payment">
        <div class="pay-hero">
            <div class="pay-hero-inner">
                <div class="pay-hero-text">
                    <h2>💸 Payment Center</h2>
                    <p>Submit your rent payments via Easypaisa or JazzCash.<br>Owner will verify and mark them confirmed.</p>
                </div>
                <div class="pay-hero-stats">
                    <div class="pay-hero-stat">
                        <div class="pay-hero-stat-val" style="color:#22c55e;">Rs <?= number_format($verified_payments) ?></div>
                        <div class="pay-hero-stat-label">Verified Paid</div>
                    </div>
                    <div class="pay-hero-divider"></div>
                    <div class="pay-hero-stat">
                        <div class="pay-hero-stat-val" style="color:#f59e0b;">Rs <?= number_format($pending_payments) ?></div>
                        <div class="pay-hero-stat-label">Pending</div>
                    </div>
                    <div class="pay-hero-divider"></div>
                    <div class="pay-hero-stat">
                        <div class="pay-hero-stat-val"><?= count($payments) ?></div>
                        <div class="pay-hero-stat-label">Total Txns</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pay-stat-cards">
            <div class="pay-stat-card">
                <div class="pay-stat-card-bar bar-green"></div>
                <div class="pay-stat-card-icon psc-green">✅</div>
                <div class="pay-stat-card-val" style="color:#16a34a;">Rs <?= number_format($verified_payments) ?></div>
                <div class="pay-stat-card-label">Total Verified Payments</div>
                <span class="pay-stat-card-sub sub-green">Confirmed by Owner</span>
            </div>
            <div class="pay-stat-card">
                <div class="pay-stat-card-bar bar-amber"></div>
                <div class="pay-stat-card-icon psc-amber">⏳</div>
                <div class="pay-stat-card-val" style="color:#d97706;">Rs <?= number_format($pending_payments) ?></div>
                <div class="pay-stat-card-label">Awaiting Verification</div>
                <span class="pay-stat-card-sub sub-amber">Owner will verify soon</span>
            </div>
            <div class="pay-stat-card">
                <div class="pay-stat-card-bar bar-blue"></div>
                <div class="pay-stat-card-icon psc-blue">📋</div>
                <div class="pay-stat-card-val" style="color:var(--accent-blue);"><?= count($payments) ?></div>
                <div class="pay-stat-card-label">Total Transactions</div>
                <span class="pay-stat-card-sub sub-blue">All time records</span>
            </div>
        </div>

        <div class="grid-2" style="align-items:start;">
            <div>
                <?php if ($payment_success): ?><div class="alert alert-success" style="margin-bottom:16px;">✅ <?= htmlspecialchars($payment_success) ?></div><?php endif; ?>
                <?php if ($payment_error): ?><div class="alert alert-error" style="margin-bottom:16px;">⚠️ <?= htmlspecialchars($payment_error) ?></div><?php endif; ?>
                <div class="pay-form-card">
                    <div class="pay-form-header">
                        <div class="pay-form-header-icon">💸</div>
                        <div class="pay-form-header-text">
                            <h3>Submit a Payment</h3>
                            <p>Fill in all fields — owner verifies manually</p>
                        </div>
                    </div>
                    <div class="pay-form-body">
                        <div class="pay-info-box">
                            <div class="pay-info-box-icon">ℹ️</div>
                            <div class="pay-info-box-text">
                                Send rent via <strong>Easypaisa or JazzCash</strong> to owner's number, then enter your <strong>Transaction ID</strong> from the SMS confirmation below.
                            </div>
                        </div>
                        <form method="POST" id="paymentForm">
                            <div class="form-group">
                                <label class="form-label">📋 Select Booking</label>
                                <select name="booking_id" class="form-control" required>
                                    <option value="">— Choose a Booking —</option>
                                    <?php foreach ($bookings as $b): ?>
                                    <option value="<?= $b['id'] ?>">#<?= $b['id'] ?> — <?= htmlspecialchars($b['hostel_name'] ?? 'Unknown') ?> (<?= ucfirst($b['booking_type']) ?> · <?= ucfirst($b['status']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($bookings)): ?><small style="color:var(--accent-coral);font-size:12px;margin-top:4px;display:block;">⚠️ No bookings found. Book a hostel first.</small><?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">💳 Payment Method</label>
                                <div class="method-picker" id="methodPicker">
                                    <label class="method-pill" onclick="pickMethod(this,'easypaisa')"><input type="radio" name="method" value="easypaisa" required><span class="method-pill-icon">📱</span><span>Easypaisa</span></label>
                                    <label class="method-pill" onclick="pickMethod(this,'jazzcash')"><input type="radio" name="method" value="jazzcash"><span class="method-pill-icon">📱</span><span>JazzCash</span></label>
                                    <label class="method-pill" onclick="pickMethod(this,'card')"><input type="radio" name="method" value="card"><span class="method-pill-icon">💳</span><span>Card</span></label>
                                    <label class="method-pill" onclick="pickMethod(this,'bank_transfer')"><input type="radio" name="method" value="bank_transfer"><span class="method-pill-icon">🏦</span><span>Bank Transfer</span></label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">💰 Amount (Rs.)</label>
                                <input type="number" name="amount" id="amountInput" class="form-control" placeholder="e.g. 5000" min="1" step="1" required oninput="updateAmountDisplay(this.value)">
                                <div class="amount-display" style="margin-top:10px;">
                                    <div class="amount-display-label">You are paying</div>
                                    <div class="amount-display-val"><span class="amount-display-cur">Rs </span><span id="amountNum">0</span></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">🔑 Transaction ID</label>
                                <div class="trx-field-wrap">
                                    <input type="text" name="trx_id" class="form-control" placeholder="Copy from SMS / App e.g. TRX123456789" required>
                                    <span class="trx-copy-hint">📋</span>
                                </div>
                                <small style="font-size:11px;color:var(--ink-30);margin-top:4px;display:block;">Found in your Easypaisa / JazzCash SMS confirmation</small>
                            </div>
                            <button type="submit" name="submit_payment" class="pay-submit-btn" <?= empty($bookings) ? 'disabled' : '' ?>>
                                <span>✅</span><span>Submit for Verification</span>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card" style="margin-top:18px;">
                    <div class="card-head" style="margin-bottom:16px;"><div class="card-title"><span class="card-icon">🗺️</span> How It Works</div></div>
                    <div class="pay-steps-timeline">
                        <?php foreach ([['#4e8bff','Select Booking','Choose the hostel booking you are making payment for.'],['#00c2e0','Send Money','Transfer rent via Easypaisa or JazzCash to the owner\'s registered number.'],['#f59e0b','Copy Transaction ID','After payment, copy the Transaction ID from your SMS or mobile app.'],['#22c55e','Submit & Wait','Owner receives a notification, verifies, and marks it Verified.']] as $i => $s): ?>
                        <div class="pay-timeline-step">
                            <div class="pay-tl-dot" style="background:<?= $s[0] ?>;"><?= $i+1 ?></div>
                            <div class="pay-tl-content"><div class="pay-tl-title"><?= $s[1] ?></div><div class="pay-tl-desc"><?= $s[2] ?></div></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div>
                <div class="pay-hist-card">
                    <div class="pay-hist-header">
                        <div class="pay-hist-title">📋 My Payment Records</div>
                        <span class="pay-hist-count"><?= count($payments) ?> records</span>
                    </div>
                    <?php if ($payments): ?>
                    <div style="overflow-x:auto;">
                    <table class="pay-hist-table">
                        <thead><tr><th>#</th><th>Hostel</th><th>Amount</th><th>Method</th><th>Trx ID</th><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $i => $p):
                            $st   = $p['status'];
                            $sc   = $st==='success' ? 'sp-success' : ($st==='pending' ? 'sp-pending' : 'sp-failed');
                            $slbl = $st==='success' ? 'Verified' : ($st==='pending' ? 'Pending' : 'Failed');
                            $dotc = $st==='success' ? '#22c55e' : ($st==='pending' ? '#f59e0b' : '#ef4444');
                            $icons= ['easypaisa'=>'📱','jazzcash'=>'📱','card'=>'💳','bank_transfer'=>'🏦'];
                            $mico = $icons[$p['payment_method']] ?? '💳';
                            $mlbl = ucfirst(str_replace('_',' ',$p['payment_method']));
                        ?>
                        <tr>
                            <td style="color:var(--ink-30);font-size:12px;font-weight:600;"><?= $i+1 ?></td>
                            <td><div class="pay-hostel-cell"><div class="pay-hostel-dot" style="background:<?= $dotc ?>;"></div><span style="font-weight:600;font-size:13px;"><?= htmlspecialchars($p['hostel_name'] ?? '—') ?></span></div></td>
                            <td style="font-weight:800;color:var(--accent-blue);font-family:var(--font-serif);font-size:14px;">Rs <?= number_format($p['amount'],0) ?></td>
                            <td><span class="pay-method-badge"><?= $mico ?> <?= $mlbl ?></span></td>
                            <td><span class="pay-trx-code"><?= htmlspecialchars(substr($p['transaction_id'] ?? '—', 0, 14)) ?><?= strlen($p['transaction_id'] ?? '') > 14 ? '…' : '' ?></span></td>
                            <td style="font-size:12px;white-space:nowrap;color:var(--ink-60);"><?= date('d M Y', strtotime($p['paid_at'])) ?></td>
                            <td><span class="status-pill <?= $sc ?>"><span class="status-pill-dot"></span><?= $slbl ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <div class="pay-hist-footer">
                        <div class="pay-legend-item" style="color:#16a34a;"><span style="width:8px;height:8px;border-radius:50%;background:#22c55e;display:inline-block;"></span>Verified — Owner confirmed</div>
                        <div class="pay-legend-item" style="color:#a16207;"><span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;"></span>Pending — Awaiting owner</div>
                        <div class="pay-legend-item" style="color:#dc2626;"><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;"></span>Failed — Rejected</div>
                    </div>
                    <?php else: ?>
                    <div class="empty-state" style="padding:60px 20px;"><div class="empty-icon">💳</div><div class="empty-text">No payments yet.<br><span style="font-size:12px;">Submit your first payment using the form.</span></div></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════ PANEL: ROOMMATE FINDER ══════ -->
    <div class="panel" id="panel-roommate">
        <div class="grid-2 section-gap">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">👤</span> My Roommate Profile</div></div>
                <?php if ($roommate_success): ?><div class="alert alert-success">✅ <?= $roommate_success ?></div><?php endif; ?>
                <?php if ($rr_success): ?><div class="alert alert-success">✅ <?= $rr_success ?></div><?php endif; ?>
                <?php if ($rr_error): ?><div class="alert alert-error">⚠️ <?= $rr_error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Budget Range</label>
                        <select class="form-control" name="budget_range" required>
                            <option value="">— Select —</option>
                            <?php foreach (['5000-8000','8000-12000','12000-18000','18000-25000','25000+'] as $b): ?>
                            <option value="<?= $b ?>" <?= ($my_roommate_profile && $my_roommate_profile['budget_range']==$b)?'selected':'' ?>>Rs <?= $b ?>/mo</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Lifestyle</label>
                            <select class="form-control" name="lifestyle" required>
                                <option value="">— Select —</option>
                                <?php foreach (['quiet','social','non-smoker','studious'] as $l): ?>
                                <option value="<?= $l ?>" <?= ($my_roommate_profile && $my_roommate_profile['lifestyle']==$l)?'selected':'' ?>><?= ucfirst($l) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender Preference</label>
                            <select class="form-control" name="gender_preference" required>
                                <option value="">— Select —</option>
                                <?php foreach (['male','female','any'] as $g): ?>
                                <option value="<?= $g ?>" <?= ($my_roommate_profile && $my_roommate_profile['gender_preference']==$g)?'selected':'' ?>><?= ucfirst($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bio (About You)</label>
                        <textarea class="form-control" name="bio" placeholder="Tell potential roommates about yourself..."><?= htmlspecialchars($my_roommate_profile['bio'] ?? '') ?></textarea>
                    </div>
                    <button class="btn btn-cyan" type="submit" name="save_roommate">💾 Save Profile</button>
                </form>
            </div>
            <div class="card">
                <div class="card-title" style="margin-bottom:16px"><span class="card-icon">✨</span> Matching Tips</div>
                <?php foreach ([['#eff6ff','var(--accent-blue)','💰 Budget match is the #1 factor.'],['#f0fdf4','var(--accent-green)','🤝 Lifestyle compatibility reduces conflicts.'],['#fefce8','var(--accent-amber)','📝 A good bio increases match rate by 3x.'],['#faf5ff','var(--accent-purple)','✅ Matches appear once profile is saved.']] as $t): ?>
                <div style="background:<?= $t[0] ?>;border-left:3px solid <?= $t[1] ?>;border-radius:0 8px 8px 0;padding:10px 14px;margin-bottom:10px;font-size:13px;color:var(--ink-60);line-height:1.55"><?= $t[2] ?></div>
                <?php endforeach; ?>
                <?php if (!$my_roommate_profile): ?><div class="alert alert-error" style="margin-top:10px">⚠️ Fill your profile to see matches!</div><?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">👥</span> Compatible Roommates</div>
                <span style="font-size:12px;color:var(--ink-60)"><?= count($roommate_matches) ?> found</span>
            </div>
            <?php if ($roommate_matches): ?>
            <div class="grid-3">
            <?php foreach ($roommate_matches as $rm): ?>
            <div class="roommate-card">
                <div class="rm-av"><?= strtoupper(substr($rm['full_name'],0,1)) ?></div>
                <div class="rm-name"><?= htmlspecialchars($rm['full_name']) ?></div>
                <div class="rm-detail">🎓 <?= htmlspecialchars($rm['university_name'] ?? 'Student') ?></div>
                <div class="rm-detail">💰 Rs <?= htmlspecialchars($rm['budget_range']) ?>/mo</div>
                <?php if ($rm['bio']): ?><div style="font-size:12px;color:var(--ink-60);margin-top:6px;line-height:1.5"><?= htmlspecialchars(substr($rm['bio'],0,75)) ?>...</div><?php endif; ?>
                <div style="margin-top:8px"><span class="rm-tag"><?= ucfirst($rm['lifestyle']) ?></span><span class="rm-tag"><?= ucfirst($rm['gender_preference']) ?></span></div>
                <form method="POST" style="margin-top:10px;">
                    <input type="hidden" name="receiver_id" value="<?= $rm['student_id'] ?>">
                    <button type="submit" name="send_rm_request" class="btn btn-primary btn-sm" style="width:100%">🤝 Send Request</button>
                </form>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">👥</div><div class="empty-text"><?= $my_roommate_profile ? 'No new compatible roommates. All compatible ones may already have requests.' : 'Save your profile to see matches.' ?></div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: ROOMMATE REQUESTS ══════ -->
    <div class="panel" id="panel-roommate_requests">

        <!-- Hero Banner -->
        <div class="rq-hero">
            <div class="rq-hero-inner">
                <div class="rq-hero-text">
                    <h2>🤝 Roommate Requests</h2>
                    <p>Manage your roommate requests and accept or reject connections.</p>
                </div>
                <div class="rq-hero-stats">
                    <div class="rq-hero-stat">
                        <div class="rq-hero-stat-val" style="color:#f59e0b;"><?= $pending_received_count ?></div>
                        <div class="rq-hero-stat-label">Pending</div>
                    </div>
                    <div class="rq-hero-divider"></div>
                    <div class="rq-hero-stat">
                        <div class="rq-hero-stat-val" style="color:#22c55e;"><?= count($accepted_connections) ?></div>
                        <div class="rq-hero-stat-label">Connected</div>
                    </div>
                    <div class="rq-hero-divider"></div>
                    <div class="rq-hero-stat">
                        <div class="rq-hero-stat-val"><?= count($sent_requests) ?></div>
                        <div class="rq-hero-stat-label">Sent</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($rm_action_msg): ?><div class="alert alert-success" style="margin-bottom:16px;">✅ <?= htmlspecialchars($rm_action_msg) ?></div><?php endif; ?>

        <!-- Tab Bar -->
        <div class="rm-tab-bar">
            <button class="rm-tab active" id="rmtab-received" onclick="switchRmTab('received')">
                📬 Received
                <?php if ($pending_received_count > 0): ?>
                <span class="rm-tab-count orange"><?= $pending_received_count ?></span>
                <?php else: ?>
                <span class="rm-tab-count"><?= count($received_requests) ?></span>
                <?php endif; ?>
            </button>
            <button class="rm-tab" id="rmtab-sent" onclick="switchRmTab('sent')">
                📤 Sent
                <span class="rm-tab-count"><?= count($sent_requests) ?></span>
            </button>
        </div>

        <!-- ── TAB: RECEIVED REQUESTS ── -->
        <div class="rm-tab-content active" id="rmtab-content-received">
            <?php if (empty($received_requests)): ?>
            <div class="empty-state" style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);"><div class="empty-icon">📬</div><div class="empty-text">No requests received yet.<br>Other students will send you requests when your profile matches.</div></div>
            <?php else: ?>
            <?php foreach ($received_requests as $rq): ?>
            <div class="rq-card">
                <div class="rq-card-header">
                    <div class="rq-avatar"><?= strtoupper(substr($rq['sender_name'] ?? 'S', 0, 1)) ?></div>
                    <div class="rq-info">
                        <div class="rq-name"><?= htmlspecialchars($rq['sender_name'] ?? 'Unknown') ?></div>
                        <div class="rq-sub">
                            📧 <?= htmlspecialchars($rq['sender_email'] ?? '') ?>
                            <?php if (!empty($rq['sender_phone'])): ?> · 📱 <?= htmlspecialchars($rq['sender_phone']) ?><?php endif; ?>
                            <?php if (!empty($rq['sender_uni'])): ?><br>🎓 <?= htmlspecialchars($rq['sender_uni']) ?><?php endif; ?>
                        </div>
                    </div>
                    <span class="rq-status" style="background:<?= statusColor($rq['status']) ?>18;color:<?= statusColor($rq['status']) ?>">
                        <?php
                        if ($rq['status'] === 'pending') echo '⏳ Pending';
                        elseif ($rq['status'] === 'accepted') echo '✅ Accepted';
                        else echo '❌ Rejected';
                        ?>
                    </span>
                </div>

                <div class="rq-tags">
                    <?php if (!empty($rq['budget_range'])): ?><span class="rq-tag blue">💰 Rs <?= htmlspecialchars($rq['budget_range']) ?>/mo</span><?php endif; ?>
                    <?php if (!empty($rq['lifestyle'])): ?><span class="rq-tag purple">🌿 <?= ucfirst($rq['lifestyle']) ?></span><?php endif; ?>
                    <?php if (!empty($rq['gender_preference'])): ?><span class="rq-tag green">👤 <?= ucfirst($rq['gender_preference']) ?></span><?php endif; ?>
                </div>

                <?php if (!empty($rq['bio'])): ?>
                <div class="rq-bio">"<?= htmlspecialchars($rq['bio']) ?>"</div>
                <?php endif; ?>

                <?php if ($rq['status'] === 'pending'): ?>
                <div class="rq-actions">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="req_id" value="<?= $rq['id'] ?>">
                        <input type="hidden" name="action" value="accept">
                        <button type="submit" name="handle_rm_request" class="btn btn-green btn-sm">✅ Accept</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="req_id" value="<?= $rq['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" name="handle_rm_request" class="btn btn-red btn-sm">❌ Reject</button>
                    </form>
                </div>
                <?php elseif ($rq['status'] === 'accepted'): ?>
                <div class="rq-actions">
                    <span style="font-size:12px;color:#16a34a;font-weight:600;padding:6px 10px;">✅ Connected!</span>
                </div>
                <?php endif; ?>
                <div class="rq-time">Received: <?= date('d M Y, h:i A', strtotime($rq['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ── TAB: SENT REQUESTS ── -->
        <div class="rm-tab-content" id="rmtab-content-sent">
            <?php if (empty($sent_requests)): ?>
            <div class="empty-state" style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);"><div class="empty-icon">📤</div><div class="empty-text">No requests sent yet.<br>Go to Roommate Finder to send requests to compatible students.</div>
                <button class="btn btn-primary btn-sm" style="margin-top:12px;" onclick="showPanel('roommate',null)">🔍 Find Roommates</button>
            </div>
            <?php else: ?>
            <?php foreach ($sent_requests as $sq): ?>
            <div class="sq-card">
                <div class="sq-avatar"><?= strtoupper(substr($sq['receiver_name'] ?? 'R', 0, 1)) ?></div>
                <div class="sq-info">
                    <div class="sq-name"><?= htmlspecialchars($sq['receiver_name'] ?? 'Unknown') ?></div>
                    <div class="sq-sub">
                        📧 <?= htmlspecialchars($sq['receiver_email'] ?? '') ?>
                        <?php if (!empty($sq['budget_range'])): ?> · 💰 Rs <?= htmlspecialchars($sq['budget_range']) ?>/mo<?php endif; ?>
                        <?php if (!empty($sq['lifestyle'])): ?> · 🌿 <?= ucfirst($sq['lifestyle']) ?><?php endif; ?>
                    </div>
                    <div style="font-size:11px;color:var(--ink-30);margin-top:4px;">Sent: <?= date('d M Y', strtotime($sq['created_at'])) ?></div>
                </div>
                <div>
                    <?php
                    if ($sq['status'] === 'pending') echo '<span class="sq-status-pending">⏳ Awaiting Response</span>';
                    elseif ($sq['status'] === 'accepted') echo '<span class="sq-status-accepted">✅ Accepted</span>';
                    else echo '<span class="sq-status-rejected">❌ Rejected</span>';
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
    <!-- ══ END ROOMMATE REQUESTS PANEL ══ -->

    <!-- ══════ PANEL: WISHLIST ══════ -->
    <div class="panel" id="panel-wishlist">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">❤️</span> Saved Hostels</div>
                <span style="font-size:13px;color:var(--ink-60)"><?= count($wishlist) ?> saved</span>
            </div>
            <?php if ($wishlist): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;" id="wishlistGrid">
            <?php foreach ($wishlist as $w): ?>
            <div class="wish-card" id="wish-<?= $w['hostel_id'] ?>">
                <div class="wish-img"><?php if ($w['image_url']): ?><img src="<?= htmlspecialchars($w['image_url']) ?>" alt=""><?php else: ?>🏠<?php endif; ?></div>
                <div style="flex:1">
                    <div class="wish-name"><?= htmlspecialchars($w['hostel_name']) ?></div>
                    <div class="wish-area">📍 <?= htmlspecialchars($w['area']) ?></div>
                    <div class="wish-price">Rs <?= number_format($w['min_price']) ?>/mo</div>
                    <div style="display:flex;gap:7px;margin-top:10px">
                        <button class="btn btn-outline btn-sm" onclick="showHostelDetail(<?= $w['hostel_id'] ?>)">View</button>
                        <button class="btn btn-primary btn-sm" onclick="quickBookVisit(<?= $w['hostel_id'] ?>)">Book Visit</button>
                        <button class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none;" onclick="toggleFavFromWishlist(<?= $w['hostel_id'] ?>)">🗑️</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state" id="wishlistEmpty"><div class="empty-icon">❤️</div><div class="empty-text">No saved hostels. Browse and save!</div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: SAFETY SCORE ══════ -->
    <div class="panel" id="panel-safety">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">🛡️</span> Area Safety Scores</div>
                <span style="font-size:12px;color:var(--ink-60)">Updated by admin</span>
            </div>
            <?php if ($safety_data): ?>
            <div class="grid-3">
            <?php foreach ($safety_data as $s): ?>
            <div class="safety-card">
                <div class="safety-area-name">📍 <?= htmlspecialchars($s['area_name']) ?></div>
                <div class="safety-score-big"><?= number_format($s['safety_score'],1) ?></div>
                <div style="text-align:center;font-size:11px;color:var(--ink-30);margin-bottom:14px;text-transform:uppercase;letter-spacing:1px">Overall Safety</div>
                <div class="safety-label"><span>Crime Rate</span><span style="font-weight:600"><?= ucfirst($s['crime_rate_level']) ?></span></div>
                <div class="safety-bar"><div class="safety-fill fill-amber" style="width:<?= $s['crime_rate_level']==='low'?85:($s['crime_rate_level']==='medium'?50:25) ?>%"></div></div>
                <div class="safety-label"><span>Street Lighting</span><span style="font-weight:600"><?= $s['lighting_score'] ?>/10</span></div>
                <div class="safety-bar"><div class="safety-fill fill-blue" style="width:<?= $s['lighting_score']*10 ?>%"></div></div>
                <div class="safety-label"><span>Female Friendly</span><span style="font-weight:600"><?= $s['female_friendly_score'] ?>/10</span></div>
                <div class="safety-bar"><div class="safety-fill fill-green" style="width:<?= $s['female_friendly_score']*10 ?>%"></div></div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">🛡️</div><div class="empty-text">Safety data will be updated by admin soon.</div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: PAYMENT HISTORY ══════ -->
    <div class="panel" id="panel-payments">
        <div class="card">
            <div class="card-head">
                <div class="card-title"><span class="card-icon">💳</span> Payment History</div>
                <div style="font-size:15px;font-weight:700;color:var(--accent-green);font-family:var(--font-serif)">Verified: Rs <?= number_format($verified_payments,2) ?></div>
            </div>
            <?php if ($payments): ?>
            <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Hostel</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $i => $p):
                    $st     = $p['status'];
                    $st_bg  = $st==='success' ? '#dcfce7' : ($st==='pending' ? '#fef9c3' : '#fee2e2');
                    $st_clr = $st==='success' ? '#16a34a' : ($st==='pending' ? '#a16207' : '#dc2626');
                    $st_lbl = $st==='success' ? '✅ Verified' : ($st==='pending' ? '⏳ Pending' : '❌ Failed');
                ?>
                <tr>
                    <td style="color:var(--ink-30);font-size:12px"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($p['hostel_name'] ?? '—') ?></td>
                    <td style="color:var(--accent-blue);font-weight:700">Rs <?= number_format($p['amount'],0) ?></td>
                    <td><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></td>
                    <td style="font-family:monospace;font-size:12px;color:var(--ink-60)"><?= htmlspecialchars($p['transaction_id'] ?? '—') ?></td>
                    <td><?= date('d M Y', strtotime($p['paid_at'])) ?></td>
                    <td><span class="badge" style="background:<?= $st_bg ?>;color:<?= $st_clr ?>"><?= $st_lbl ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">💳</div><div class="empty-text">No payment records yet.</div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════ PANEL: COMPLAINTS ══════ -->
    <div class="panel" id="panel-complaints">
        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">📢</span> Raise a Ticket</div></div>
                <?php if ($complaint_success): ?><div class="alert alert-success">✅ <?= $complaint_success ?></div><?php endif; ?>
                <?php if ($complaint_error): ?><div class="alert alert-error">⚠️ <?= $complaint_error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Select Hostel</label>
                        <select class="form-control" name="hostel_id" required>
                            <option value="">— Choose Hostel —</option>
                            <?php foreach ($hostels_browse as $h): ?><option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" name="subject" placeholder="e.g. Water supply issue" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" placeholder="Describe your issue..." required></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit" name="submit_complaint">📢 Submit Complaint</button>
                </form>
            </div>
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><span class="card-icon">📋</span> My Complaints</div>
                    <span style="font-size:12px;color:var(--ink-60)"><?= count($complaints) ?> total</span>
                </div>
                <?php if ($complaints): ?>
                <?php foreach ($complaints as $c): ?>
                <div class="complaint-item">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:5px">
                        <div style="font-weight:600;font-size:13.5px"><?= htmlspecialchars($c['subject']) ?></div>
                        <span class="badge" style="background:<?= statusColor($c['status']) ?>18;color:<?= statusColor($c['status']) ?>"><?= ucfirst($c['status']) ?></span>
                    </div>
                    <div style="font-size:12px;color:var(--ink-60)"><?= htmlspecialchars($c['hostel_name'] ?? '—') ?></div>
                    <div style="font-size:12.5px;color:var(--ink-60);margin-top:5px;line-height:1.5"><?= htmlspecialchars(substr($c['description'],0,80)) ?>...</div>
                    <?php if (!empty($c['reply'])): ?>
                    <div class="complaint-reply">
                        <div class="complaint-reply-label">📝 Owner's Reply:</div>
                        <div style="font-size:12px;"><?= htmlspecialchars($c['reply']) ?></div>
                        <div style="font-size:10px;color:var(--ink-30);margin-top:3px;"><?= date('d M Y', strtotime($c['reply_at'] ?? $c['created_at'])) ?></div>
                    </div>
                    <?php endif; ?>
                    <div style="font-size:11px;color:var(--ink-30);margin-top:5px"><?= date('d M Y', strtotime($c['created_at'])) ?></div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon">📢</div><div class="empty-text">No complaints raised.</div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══════ PANEL: REVIEWS ══════ -->
    <div class="panel" id="panel-reviews">
        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">✍️</span> Write a Review</div></div>
                <?php if ($review_success): ?><div class="alert alert-success">✅ <?= $review_success ?></div><?php endif; ?>
                <?php if ($review_error): ?><div class="alert alert-error">⚠️ <?= $review_error ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Select Hostel</label>
                        <select class="form-control" name="r_hostel_id" required>
                            <option value="">— Choose Hostel —</option>
                            <?php foreach ($hostels_browse as $h): ?><option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rating</label>
                        <div class="star-picker">
                            <?php for ($i=1;$i<=5;$i++): ?>
                            <label title="<?= $i ?> star"><input type="radio" name="rating" value="<?= $i ?>"><span class="star-btn" data-val="<?= $i ?>">☆</span></label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Comment</label>
                        <textarea class="form-control" name="comment" placeholder="Share your honest experience..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-row"><input type="checkbox" name="is_anonymous" value="1"> Post anonymously</label>
                    </div>
                    <button class="btn btn-primary" type="submit" name="submit_review">⭐ Submit Review</button>
                </form>
            </div>
            <div class="card">
                <div class="card-head">
                    <div class="card-title"><span class="card-icon">⭐</span> My Reviews</div>
                    <span style="font-size:12px;color:var(--ink-60)"><?= count($reviews) ?> total</span>
                </div>
                <?php if ($reviews): ?>
                <div style="display:flex;flex-direction:column;gap:12px">
                <?php foreach ($reviews as $r): ?>
                <div style="background:var(--bg-page);border:1px solid var(--border);border-radius:10px;padding:14px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                        <div style="font-weight:600;font-size:13.5px"><?= htmlspecialchars($r['hostel_name'] ?? '—') ?></div>
                        <div class="stars-display"><?= str_repeat('★',$r['rating']).str_repeat('☆',5-$r['rating']) ?></div>
                    </div>
                    <div style="font-size:13px;color:var(--ink-60);line-height:1.55"><?= htmlspecialchars($r['comment']) ?></div>
                    <div style="display:flex;justify-content:space-between;margin-top:8px">
                        <span style="font-size:11px;color:var(--ink-30)"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                        <?php if ($r['is_anonymous']): ?><span style="font-size:11px;color:var(--accent-blue)">🕵️ Anonymous</span><?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon">⭐</div><div class="empty-text">No reviews yet.</div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══════ PANEL: NOTIFICATIONS ══════ -->
<div class="panel" id="panel-notifications">
    <div class="card">
        <div class="card-head">
            <div class="card-title"><span class="card-icon">🔔</span> Notifications</div>
            <?php if (!empty($student_notifs)): ?>
            <form method="POST" style="display:inline;">
                <button name="mark_all_read" class="btn btn-outline btn-sm">✅ Mark All Read</button>
            </form>
            <?php endif; ?>
        </div>
        
        <?php if (empty($student_notifs)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔔</div>
            <div class="empty-text">No notifications yet.</div>
        </div>
        <?php else: ?>
        <?php foreach ($student_notifs as $n): ?>
        <div class="notif-item <?= $n['is_read'] ? 'notif-read' : 'notif-unread' ?>">
            <div class="notif-icon"><?= $n['is_read'] ? '📩' : '🔔' ?></div>
            <div class="notif-content">
                <div class="notif-message"><?= htmlspecialchars($n['message']) ?></div>
                <div class="notif-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
            </div>
            <?php if (!$n['is_read']): ?><div class="notif-dot-badge"></div><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

    <!-- ══════ PANEL: PROFILE ══════ -->
    <div class="panel" id="panel-profile">
        <div class="grid-2">
            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">👤</span> My Profile</div></div>
                <div style="text-align:center;margin-bottom:22px;padding:20px;background:linear-gradient(135deg,#eff6ff,#f0fdf4);border-radius:12px;border:1px solid var(--border)">
                    <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--accent-blue),var(--accent-cyan));display:flex;align-items:center;justify-content:center;font-family:var(--font-serif);font-size:28px;color:#fff;margin:0 auto 12px">
                        <?= strtoupper(substr($student['full_name'],0,1)) ?>
                    </div>
                    <div style="font-family:var(--font-serif);font-size:18px;color:var(--ink)"><?= htmlspecialchars($student['full_name']) ?></div>
                    <div style="font-size:11px;color:var(--accent-blue);margin-top:4px;font-weight:600;text-transform:uppercase;letter-spacing:1.2px">✦ Verified Student</div>
                </div>
                <?php foreach ([['📧','Email',$student['email']],['📱','Phone',$student['phone']],['🎓','University',$student['university_name']??'Not set'],['🔑','Role',ucfirst($student['role'])]] as $f): ?>
                <div class="profile-field">
                    <div class="profile-field-emoji"><?= $f[0] ?></div>
                    <div>
                        <div class="profile-field-label"><?= $f[1] ?></div>
                        <div class="profile-field-val"><?= htmlspecialchars($f[2]) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title"><span class="card-icon">✏️</span> Update Profile</div></div>
                <?php if ($profile_success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($profile_success) ?></div><?php endif; ?>
                <?php if ($profile_error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($profile_error) ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($student['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($student['phone'] ?? '') ?>" placeholder="+92 3XX XXXXXXX" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">University Name</label>
                        <input type="text" name="university_name" class="form-control" value="<?= htmlspecialchars($student['university_name'] ?? '') ?>" placeholder="e.g. University of Punjab">
                    </div>
                    <div style="background:var(--bg-page);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:14px;">
                        <div style="font-size:11px;font-weight:600;color:var(--ink-60);text-transform:uppercase;letter-spacing:.8px;margin-bottom:10px;">🔒 Change Password (optional)</div>
                        <div class="form-group" style="margin-bottom:10px">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current">
                        </div>
                        <div class="form-group" style="margin-bottom:0">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-full" type="submit" name="update_profile">💾 Save Changes</button>
                </form>
                <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border);">
                    <div style="font-size:11px;font-weight:600;color:var(--ink-60);text-transform:uppercase;letter-spacing:.8px;margin-bottom:10px;">📊 Activity Summary</div>
                    <?php foreach ([['Hostels Saved',count($wishlist),'var(--accent-amber)'],['Visits Booked',$total_bookings,'var(--accent-blue)'],['Reviews Given',$total_reviews,'var(--accent-cyan)'],['Complaints Filed',$total_complaints,'var(--accent-coral)'],['Verified Paid','Rs '.number_format($verified_payments,0),'var(--accent-green)'],['Roommate Connections',count($accepted_connections),'var(--accent-purple)']] as $a): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border)">
                        <span style="font-size:13px;color:var(--ink-60)"><?= $a[0] ?></span>
                        <span style="font-weight:700;font-family:var(--font-serif);font-size:15px;color:<?= $a[2] ?>"><?= $a[1] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    </div><!-- .content -->
</div><!-- .main -->
</div><!-- .layout -->

<script>
// ── Google Maps Data ─────────────────────────────────────
const MAP_HOSTELS = <?php
    $map_data = [];
    foreach ($map_hostels as $mh) {
        $map_data[] = [
            'id'            => $mh['id'],
            'name'          => $mh['name'],
            'area'          => $mh['area'],
            'min_price'     => (int)$mh['min_price'],
            'latitude'      => $mh['latitude'] ? (float)$mh['latitude'] : 0,
            'longitude'     => $mh['longitude'] ? (float)$mh['longitude'] : 0,
            'is_verified'   => (int)$mh['is_verified'],
            'rating'        => (float)$mh['rating'],
            'reviews_count' => (int)$mh['reviews_count']
        ];
    }
    echo json_encode($map_data);
?>;

// ── Initialize Google Map ─────────────────────────────────
function initStudentGoogleMap() {
    const mapContainer = document.getElementById('studentGoogleMap');
    if (!mapContainer) return;
    const map = new google.maps.Map(mapContainer, {
        zoom: 12, center: { lat: 24.8607, lng: 67.0011 },
        mapTypeControl: true, streetViewControl: false, fullscreenControl: true, zoomControl: true
    });
    const infoWindow = new google.maps.InfoWindow();
    const bounds = new google.maps.LatLngBounds();
    let hasMarkers = false;
    MAP_HOSTELS.forEach(hostel => {
        let lat = parseFloat(hostel.latitude);
        let lng = parseFloat(hostel.longitude);
        const hasCoords = lat && lng && lat != 0 && lng != 0;
        if (!hasCoords) { lat = 24.8607 + (Math.random() - 0.5) * 0.1; lng = 67.0011 + (Math.random() - 0.5) * 0.1; }
        let markerColor = '#4e8bff';
        if (hasCoords && hostel.is_verified == 1) markerColor = '#22c55e';
        else if (hasCoords && hostel.is_verified == 0) markerColor = '#f59e0b';
        if (hostel.min_price < 800) markerColor = '#ef4444';
        const marker = new google.maps.Marker({
            position: { lat, lng }, map, title: hostel.name,
            icon: { path: google.maps.SymbolPath.CIRCLE, scale: 10, fillColor: markerColor, fillOpacity: 1, strokeColor: '#ffffff', strokeWeight: 2.5 }
        });
        const verifiedBadge = hostel.is_verified == 1
            ? '<span style="background:#dcfce7;color:#16a34a;padding:2px 8px;border-radius:10px;font-size:11px;">✓ Verified</span>'
            : '<span style="background:#fef9c3;color:#a16207;padding:2px 8px;border-radius:10px;font-size:11px;">⏳ Pending</span>';
        marker.addListener('click', () => {
            infoWindow.setContent(`<div style="font-family:'DM Sans',sans-serif;padding:8px;min-width:200px;"><strong style="font-size:15px;display:block;margin-bottom:8px;">🏠 ${hostel.name}</strong><div style="font-size:12px;color:#5a6580;margin-bottom:5px;">📍 ${hostel.area}</div><div style="font-size:13px;font-weight:700;color:#4e8bff;margin-bottom:5px;">💰 PKR ${hostel.min_price.toLocaleString()}/month</div><div style="font-size:12px;margin-bottom:8px;">⭐ ${hostel.rating.toFixed(1)} (${hostel.reviews_count} reviews)</div><div style="margin-bottom:8px;">${verifiedBadge}</div></div>`);
            infoWindow.open(map, marker);
        });
        if (hasCoords) { bounds.extend({ lat, lng }); hasMarkers = true; }
    });
    if (hasMarkers) { map.fitBounds(bounds); if (MAP_HOSTELS.length === 1) map.setZoom(14); }
}
window.addEventListener('load', function() {
    if (typeof google !== 'undefined' && google.maps) initStudentGoogleMap();
    else setTimeout(() => { if (typeof google !== 'undefined' && google.maps) initStudentGoogleMap(); }, 1000);
});

// ── Hostel Data for JS ────────────────────────────────────
const HOSTEL_DATA = <?php
    $hostel_map = [];
    foreach ($hostels_browse as $h) {
        $hostel_map[$h['id']] = [
            'id'            => $h['id'],
            'name'          => $h['name'],
            'area'          => $h['area'],
            'min_price'     => $h['min_price'],
            'rating'        => $h['rating'],
            'reviews_count' => $h['reviews_count'],
            'description'   => $h['description'] ?? '',
            'address'       => $h['address'] ?? '',
            'gender_type'   => $h['gender_type'] ?? '',
            'total_rooms'   => $h['total_rooms'] ?? '',
            'image_url'     => $h['image_url'] ?? '',
            'amenities'     => $h['amenities'] ?? '',
            'phone'         => $h['contact_phone'] ?? ($h['phone'] ?? ''),
            'is_fav'        => in_array($h['id'], $wishlist_ids),
        ];
    }
    echo json_encode($hostel_map);
?>;

const pageTitles = {
    overview:           ['Dashboard Overview',    'Welcome back, <?= addslashes(explode(' ',$student['full_name'])[0]) ?>!'],
    hostels:            ['Browse Hostels',         'Find your perfect hostel'],
    hostel_detail:      ['Hostel Detail',          'Full information about this hostel'],
    bookings:           ['My Bookings',            'Track your visit & room bookings'],
    book_visit:         ['Book a Visit',           'Schedule a hostel visit online'],
    make_payment:       ['Payment Center',         'Manage your rent payments securely'],
    roommate:           ['Roommate Finder',        'Find compatible roommates near you'],
    roommate_requests:  ['Roommate Requests',      'Manage your connections'],
    wishlist:           ['Saved Hostels',          'Your favourite listings'],
    safety:             ['Safety Score',           'Area-wise safety analysis'],
    payments:           ['Payment History',        'Track your rent & booking payments'],
    complaints:         ['Complaints & Tickets',   'Raise and track your issues'],
    reviews:            ['My Reviews',             'Manage your hostel reviews'],
    notifications:      ['Notifications',          'Your alerts and updates'],
    profile:            ['Profile Settings',       'Your personal account details'],
};

// ── Show/Hide Panels ──────────────────────────────────────
function showPanel(id, btn) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    const panel = document.getElementById('panel-' + id);
    if (panel) panel.classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (pageTitles[id]) {
        document.getElementById('pageTitle').textContent    = pageTitles[id][0];
        document.getElementById('pageSubtitle').textContent = pageTitles[id][1];
    }
    if (window.innerWidth < 1000) closeSidebar();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').classList.remove('show');
}

// ── Quick Book Visit ──────────────────────────────────────
function quickBookVisit(hostelId) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    showPanel('book_visit', null);
    setTimeout(() => { const s = document.getElementById('visitHostelSelect'); if(s) s.value = hostelId; }, 100);
}

// ── Filter Hostels ────────────────────────────────────────
function filterHostels() {
    const q = document.getElementById('hostelSearch').value.toLowerCase();
    document.querySelectorAll('.hostel-card').forEach(c => { c.style.display = c.dataset.name.includes(q) ? '' : 'none'; });
}

// ── Toggle Favourite (AJAX) ───────────────────────────────
function toggleFav(btn, hostelId) {
    const fd = new FormData();
    fd.append('toggle_favourite', '1');
    fd.append('fav_hostel_id', hostelId);
    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'added') {
                btn.textContent = '❤️'; btn.title = 'Remove from favourites';
                if (HOSTEL_DATA[hostelId]) HOSTEL_DATA[hostelId].is_fav = true;
            } else if (data.status === 'removed') {
                btn.textContent = '🤍'; btn.title = 'Add to favourites';
                if (HOSTEL_DATA[hostelId]) HOSTEL_DATA[hostelId].is_fav = false;
                const wishEl = document.getElementById('wish-' + hostelId);
                if (wishEl) wishEl.remove();
            }
            const detailFav = document.getElementById('detailFavBtn');
            if (detailFav && parseInt(detailFav.dataset.id) === hostelId) {
                detailFav.textContent = data.status === 'added' ? '❤️' : '🤍';
            }
        })
        .catch(() => alert('Could not update favourite. Please try again.'));
}

function toggleFavFromWishlist(hostelId) {
    const fd = new FormData();
    fd.append('toggle_favourite', '1');
    fd.append('fav_hostel_id', hostelId);
    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'removed') {
                const wishEl = document.getElementById('wish-' + hostelId);
                if (wishEl) { wishEl.style.transition = 'opacity .3s'; wishEl.style.opacity = '0'; setTimeout(() => wishEl.remove(), 300); }
                const browseBtn = document.querySelector('.hostel-fav-btn[data-id="' + hostelId + '"]');
                if (browseBtn) browseBtn.textContent = '🤍';
            }
        });
}

function toggleFavFromDetail(btn, hostelId) {
    const browsBtn = document.querySelector('.hostel-fav-btn[data-id="' + hostelId + '"]');
    toggleFav(btn, hostelId);
    setTimeout(() => {
        if (browsBtn && HOSTEL_DATA[hostelId]) browsBtn.textContent = HOSTEL_DATA[hostelId].is_fav ? '❤️' : '🤍';
    }, 300);
}

// ── Show Hostel Detail ─────────────────────────────────────
function showHostelDetail(hostelId) {
    const h = HOSTEL_DATA[hostelId];
    if (!h) return;
    const stars = '★'.repeat(Math.round(h.rating)) + '☆'.repeat(5 - Math.round(h.rating));
    const amenityList = h.amenities
        ? h.amenities.split(',').map(a => `<div class="amenity-item">✔ ${a.trim()}</div>`).join('')
        : '<div class="amenity-item" style="color:var(--ink-30)">No amenities listed</div>';
    const imgHtml = h.image_url ? `<img src="${h.image_url}" alt="${h.name}">` : '🏠';
    const isFav = h.is_fav;
    document.getElementById('hostelDetailContent').innerHTML = `
        <div style="position:relative;">
            <div class="detail-hero">
                ${imgHtml}
                <button class="detail-hero-back" onclick="showPanel('hostels',null)">← Back to Hostels</button>
                <button class="detail-hero-fav" id="detailFavBtn" data-id="${hostelId}"
                    onclick="toggleFavFromDetail(this, ${hostelId})">${isFav ? '❤️' : '🤍'}</button>
            </div>
        </div>
        <div class="grid-2" style="align-items:start;">
            <div>
                <div class="card">
                    <div class="detail-title">${h.name}</div>
                    <div class="detail-area">📍 ${h.area}${h.address ? ' — ' + h.address : ''}</div>
                    <div class="detail-tags">
                        <span class="detail-tag">💰 Rs ${Number(h.min_price).toLocaleString()}/mo</span>
                        <span class="detail-tag">⭐ ${parseFloat(h.rating).toFixed(1)} (${h.reviews_count} reviews)</span>
                        ${h.gender_type ? `<span class="detail-tag">👤 ${h.gender_type}</span>` : ''}
                        ${h.total_rooms ? `<span class="detail-tag">🛏 ${h.total_rooms} rooms</span>` : ''}
                        ${h.phone ? `<span class="detail-tag">📞 ${h.phone}</span>` : ''}
                    </div>
                    ${h.description ? `<div class="detail-section-title">About this Hostel</div><p style="font-size:13.5px;color:var(--ink-60);line-height:1.7;margin-bottom:18px;">${h.description}</p>` : ''}
                    <div class="detail-section-title">Amenities</div>
                    <div class="amenity-grid">${amenityList}</div>
                    <div style="display:flex;gap:10px;margin-top:6px;">
                        <button class="btn btn-primary" onclick="quickBookVisit(${hostelId})">🗓️ Book a Visit</button>
                        <button class="btn btn-outline" onclick="toggleFavFromDetail(document.getElementById('detailFavBtn'), ${hostelId})">${isFav ? '❤️ Saved' : '🤍 Save to Wishlist'}</button>
                    </div>
                </div>
            </div>
            <div>
                <div class="card" style="margin-bottom:16px;">
                    <div class="detail-section-title">Rating Overview</div>
                    <div style="text-align:center;padding:20px 0;">
                        <div style="font-family:var(--font-serif);font-size:48px;color:var(--ink);line-height:1;">${parseFloat(h.rating).toFixed(1)}</div>
                        <div style="color:var(--accent-amber);font-size:22px;margin:6px 0;">${stars}</div>
                        <div style="font-size:13px;color:var(--ink-60);">${h.reviews_count} student reviews</div>
                    </div>
                </div>
                <div class="card">
                    <div class="detail-section-title">Quick Actions</div>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <button class="btn btn-primary btn-full" onclick="quickBookVisit(${hostelId})">🗓️ Schedule a Visit</button>
                        <button class="btn btn-outline btn-full" onclick="showPanel('make_payment',null)">💸 Make a Payment</button>
                        <button class="btn btn-outline btn-full" onclick="showPanel('complaints',null)">📢 File a Complaint</button>
                        <button class="btn btn-outline btn-full" onclick="showPanel('reviews',null)">⭐ Write a Review</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    showPanel('hostel_detail', null);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ── Payment Method Picker ─────────────────────────────────
function pickMethod(label, method) {
    document.querySelectorAll('.method-pill').forEach(p => p.classList.remove('selected'));
    label.classList.add('selected');
    label.querySelector('input').checked = true;
}

// ── Live Amount Display ───────────────────────────────────
function updateAmountDisplay(val) {
    const num = parseInt(val) || 0;
    document.getElementById('amountNum').textContent = num.toLocaleString('en-PK');
}

// ── Star Rating Picker ────────────────────────────────────
document.querySelectorAll('.star-btn').forEach(star => {
    star.addEventListener('click', () => {
        const val = parseInt(star.dataset.val);
        const all = star.closest('.star-picker').querySelectorAll('.star-btn');
        all.forEach((s, i) => { s.textContent = i < val ? '★' : '☆'; s.style.color = i < val ? 'var(--accent-amber)' : 'var(--ink-30)'; });
        star.closest('.star-picker').querySelectorAll('input[type=radio]')[val - 1].checked = true;
    });
});

// ── Switch Roommate Tab ───────────────────────────────────
function switchRmTab(tabName) {
    document.querySelectorAll('.rm-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.rm-tab-content').forEach(c => c.classList.remove('active'));
    const tabBtn = document.getElementById('rmtab-' + tabName);
    const tabContent = document.getElementById('rmtab-content-' + tabName);
    if (tabBtn) tabBtn.classList.add('active');
    if (tabContent) tabContent.classList.add('active');
}

// ── Initialize Lucide Icons ───────────────────────────────
lucide.createIcons();
</script>
</body>
</html>
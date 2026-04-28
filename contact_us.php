<?php
include('db_connection.php');

// 🔐 XSS security helper
include('security.php');

// 1. Contact Form Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['first_name'])) {

    // 🔐 XSS input clean
    $first_name = cleanInput($_POST['first_name']);
    $last_name  = cleanInput($_POST['last_name']);
    $email      = cleanInput($_POST['email']);
    $phone      = cleanInput($_POST['phone']);
    $subject    = cleanInput($_POST['subject']);
    $message    = cleanInput($_POST['message']);

    // 🔐 SQL Injection safe (prepared statement)
    $stmt = $conn->prepare("INSERT INTO contact_messages (first_name, last_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $subject, $message);

    if ($stmt->execute()) {

        // 🔐 XSS safe output
        echo "<script>alert('" . escape('Message Sent Successfully!') . "'); window.location.href='contact_us.php';</script>";

    } else {
        echo "<script>alert('" . escape($conn->error) . "');</script>";
    }
}

// 2. Newsletter Subscription Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subscribe_now'])) {

    // 🔐 XSS input clean
    $news_email = cleanInput($_POST['newsletter_email']);

    // 🔐 SQL Injection safe check
    $check_stmt = $conn->prepare("SELECT * FROM subscribers WHERE email = ?");
    $check_stmt->bind_param("s", $news_email);
    $check_stmt->execute();
    $run_check = $check_stmt->get_result();

    if ($run_check->num_rows > 0) {

        // 🔐 XSS safe output
        echo "<script>alert('" . escape('This email is already on our subscription list.') . "');</script>";

    } else {

        // 🔐 INSERT safe query
        $insert_stmt = $conn->prepare("INSERT INTO subscribers (email) VALUES (?)");
        $insert_stmt->bind_param("s", $news_email);

        if ($insert_stmt->execute()) {

            echo "<script>alert('" . escape('Thank you for subscribing!') . "'); window.location.href='contact_us.php';</script>";

        } else {
            echo "<script>alert('" . escape($conn->error) . "');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="responsive.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HostelHunt</title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Teko:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="http://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="contact_us.css">
</head>
<body>

    <div class="top-bar">
        <div class="container">
            <div class="top-left">
                <div class="social-icons">
                    <a href="https://www.facebook.com"><i class="fab fa-facebook-f"></i></a>
                    <a href="http://www.linkedin.com/"><i class="fab fa-linkedin-in"></i></a>
                    <a href="https://www.google.com"><i class="fab fa-google-plus-g"></i></a>
                </div>
                <span class="v-divider">|</span>
                <a href="https://mail.google.com" class="email">contact@pkhostels.com</a>
            </div>
            <div class="top-right">
                <a href="login.php" class="auth-btn">Login</a>
                <a href="signup.php" class="auth-btn">Sign Up</a>
            </div>
        </div>
    </div>

    <nav class="nav-bar">
        <div class="container">
            <div class="logo">
                <a href="#" class="logo-text">
                    <img src="images\logo-removebg-preview.png" alt="Hostel Logo" class="logo-icon-img"> 
                    HostelHunt
                </a>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">HOME</a></li>
                <li><a href="hostel-listing.php">HOSTEL LISTING</a></li>
                <li><a href="contact_us.php">CONTACT US</a></li>
                <li><a href="about_us.php">ABOUT US</a></li>
            </ul>
        </div>
        <hr class="header-bottom-line">
    </nav>

    <section class="about-hero">
        <img src="images\modern-living-room-with-large-windows-comfortable-furniture.jpg" alt="About Us Banner" class="hero-img">
        <div class="hero-overlay">
            <div class="hero-content">
                <nav class="breadcrumb">
                    <a href="#">Home</a> <span>&gt;</span> <a href="#" class="active">Contact Us</a>
                </nav>
                <h1>Contact Us</h1>
                <p>Have questions or need help finding the perfect hostel? Our team is here to assist you 24/7. Reach out to us anytime!</p>
            </div>
        </div>
    </section>

    <section class="services-cards">
        <div class="container-cards">
            <div class="card">
                <div class="icon-wrapper"><i class="fa-solid fa-mobile-screen-button"></i></div>
                <h3 class="card-title">Phone Detail</h3>
                <hr class="card-divider">
                <p>+1 323-913-4688</p>
                <p>+1 323-888-4554</p>
            </div>
            <div class="card">
                <div class="icon-wrapper"><i class="fa-solid fa-hotel"></i></div>
                <h3 class="card-title">Address Detail</h3>
                <hr class="card-divider">
                <p>Plot # 12-C, 4th Commercial Lane,</p>
                <p>Phase 5, DHA, Karachi, Pakistan</p>
            </div>
            <div class="card">
                <div class="icon-wrapper"><i class="fa-solid fa-comments"></i></div>
                <h3 class="card-title">Email Detail</h3>
                <hr class="card-divider">
                <p>mail@demolink.org</p>
                <p>info@demolink.org</p>
            </div>
        </div>
    </section>

    <section class="contact-section">
        <div class="contact-wrapper">
            <div class="contact-header">
                <p class="contact-tagline">GET IN TOUCH</p>
                <h2 class="contact-title">Send Us A Message</h2>
                <div class="title-underline"></div>
            </div>

            <div class="contact-container">
                <div class="contact-info-panel">
                    <div>
                        <h3>Let's Talk</h3>
                        <p class="panel-desc">We're here to help you find the perfect hostel. Fill out the form and we'll get back to you shortly.</p>
                    </div>
                    <div class="info-items">
                        <div class="info-item">
                            <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                            <div>
                                <span class="info-label">Phone</span>
                                <span class="info-value">+92 300 1234567</span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                            <div>
                                <span class="info-label">Email</span>
                                <span class="info-value">contact@hostelhunt.com</span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                            <div>
                                <span class="info-label">Address</span>
                                <span class="info-value">DHA Phase 5, Karachi, Pakistan</span>
                            </div>
                        </div>
                    </div>
                    <div class="panel-socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>

                <div class="contact-form-side">
                    <form class="contact-form" action="" method="POST">
                        <div class="form-row">
                            <div class="input-group">
                                <label>First Name</label>
                                <div class="field-wrapper">
                                    <i class="fa-solid fa-user field-icon"></i>
                                    <input type="text" name="first_name" placeholder="Enter first name">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Last Name</label>
                                <div class="field-wrapper">
                                    <i class="fa-solid fa-user field-icon"></i>
                                    <input type="text" name="last_name" placeholder="Enter last name">
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label>Email Address</label>
                                <div class="field-wrapper">
                                    <i class="fa-solid fa-envelope field-icon"></i>
                                    <input type="email" name="email" placeholder="Enter your email">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Phone Number</label>
                                <div class="field-wrapper">
                                    <i class="fa-solid fa-phone field-icon"></i>
                                    <input type="tel" name="phone" placeholder="Enter phone number">
                                </div>
                            </div>
                        </div>
                        <div class="input-group full-width">
                            <label>Subject</label>
                            <div class="field-wrapper">
                                <i class="fa-solid fa-tag field-icon"></i>
                                <input type="text" name="subject" placeholder="How can we help you?">
                            </div>
                        </div>
                        <div class="input-group full-width">
                            <label>Your Message</label>
                            <div class="field-wrapper textarea-wrapper">
                                <i class="fa-solid fa-message field-icon textarea-icon"></i>
                                <textarea name="message" placeholder="Write your message here..."></textarea>
                            </div>
                        </div>
                        <button type="submit" class="form-submit-btn">
                            Send Message &nbsp;<i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="newsletter-section">
        <div class="newsletter-wrapper">
            <div class="newsletter-left">
                <p class="newsletter-tagline">STAY UPDATED</p>
                <h2 class="newsletter-title">Never Miss a Perfect Hostel Deal</h2>
                <p class="newsletter-desc">Get the latest hostel deals, new listings, and updates delivered straight to your inbox.</p>
            </div>
            <div class="newsletter-right">
                <form class="newsletter-form" id="newsletterForm" method="POST" action="">
    <div class="newsletter-input-wrapper">
        <i class="fa-solid fa-envelope newsletter-icon"></i>
        <input type="email" name="newsletter_email" id="newsletterEmail" placeholder="Enter your email address" required>
        <button type="submit" name="subscribe_now">Subscribe <i class="fa-solid fa-arrow-right"></i></button>
    </div>
    <span class="newsletter-error" id="newsletterError"></span>
</form>
            </div>
        </div>
    </section>

     <footer>
        <svg class="footer-curve" viewBox="0 0 1200 60" preserveAspectRatio="none">
            <path d="M0,60 Q600,0 1200,60 L1200,60 L0,60 Z" fill="#00204a"/>
        </svg>
        <div class="footer-body">
            <div class="footer-main">
                <div class="footer-col">
                    <h4>Browse Hostels</h4>
                    <ul>
                        <li><a href="signup.php">Starter Kits</a></li>
                        <li><a href="hostel-listing.php">Budget Stays</a></li>
                        <li><a href="about_us.php">Premium PG</a></li>
                        <li><a href="hostel-listing.php">Hostel Essentials</a></li>
                        <li><a href="hostel-listing.php">View All</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Learn</h4>
                    <ul>
                        <li><a href="about_us.php">Our Story</a></li>
                        <li><a href="hostel-listing.php">Hostel Living Guide</a></li>
                        <li><a href="about_us.php">Safety Tips</a></li>
                        <li><a href="about_us.php">Health &amp; Wellbeing</a></li>
                        <li><a href="about_us.php">FAQs</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>More from Hostel Hunt</h4>
                    <ul>
                        <li><a href="login.php">Sign In</a></li>
                        <li><a href="hostel-listing.php">Affiliate Program</a></li>
                        <li><a href="contact_us.php">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Follow Us</h4>
                    <div class="social-media-icons">
                        <a href="https://www.facebook.com"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.youtube.com"><i class="fab fa-youtube"></i></a>
                        <a href="https://www.whatsapp.com"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://twitter.com"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <hr class="footer-divider" />
            <div class="footer-bottom">
                <span class="copy">2026 hostelhunt.co</span>
                <div class="bottom-links">
                    <a href="about_us.php">Terms of Service</a>
                    <a href="about_us.php">Privacy Policy</a>
                    <a href="about_us.php">Refund Policy</a>
                    <a href="about_us.php">Accessibility Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        const form = document.querySelector('.contact-form');
        form.addEventListener('submit', function(e) {
            let isValid = true;
            document.querySelectorAll('.error-msg').forEach(el => el.remove());
            document.querySelectorAll('.field-wrapper input, .field-wrapper textarea').forEach(el => {
                el.style.borderColor = '#e4e9f0';
            });

            const firstName = document.querySelector('input[name="first_name"]');
            const lastName  = document.querySelector('input[name="last_name"]');
            const email     = document.querySelector('input[name="email"]');
            const phone     = document.querySelector('input[name="phone"]');
            const subject   = document.querySelector('input[name="subject"]');
            const message   = document.querySelector('textarea[name="message"]');

            function showError(field, msg) {
                field.style.borderColor = '#e24b4a';
                const err = document.createElement('span');
                err.className = 'error-msg';
                err.innerText = msg;
                field.closest('.input-group').appendChild(err);
                isValid = false;
            }

            if (firstName.value.trim() === '') showError(firstName, 'First name is required');
            if (lastName.value.trim() === '') showError(lastName, 'Last name is required');
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (email.value.trim() === '') showError(email, 'Email is required');
            else if (!emailRegex.test(email.value.trim())) showError(email, 'Please enter a valid email address');

            const phoneRegex = /^[0-9]{10,13}$/;
            if (phone.value.trim() === '') showError(phone, 'Phone number is required');
            else if (!phoneRegex.test(phone.value.trim())) showError(phone, 'Please enter a valid phone number (10-13 digits)');

            if (subject.value.trim() === '') showError(subject, 'Subject is required');
            if (message.value.trim() === '') showError(message, 'Message is required');
            else if (message.value.trim().length < 20) showError(message, 'Message must be at least 20 characters long');

            if (!isValid) {
                e.preventDefault(); // Stop submission if JS validation fails
            }
        });

  
    </script>
</body>
</html>
<?php
// 1. Database connection include karein
include('db_connection.php');

// 🔐 XSS security file include
include('security.php');

// 2. Newsletter logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subscribe_now'])) {

    // 🔐 XSS protection (input clean)
    $email = cleanInput($_POST['newsletter_email']);

    // 🔐 SQL Injection protection (prepared statement)
    $check_stmt = $conn->prepare("SELECT * FROM subscribers WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {

        // 🔐 XSS safe output
        echo "<script>alert('" . escape('You are already subscribed!') . "');</script>";

    } else {

        // 🔐 INSERT safe query
        $stmt = $conn->prepare("INSERT INTO subscribers (email) VALUES (?)");
        $stmt->bind_param("s", $email);

        if ($stmt->execute()) {

            // 🔐 XSS safe output
            echo "<script>alert('" . escape('Thank you for subscribing!') . "');</script>";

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .reviews-section { background: #f5f5f0; padding: 3rem 1rem 2.5rem; min-height: 460px; }
        .reviews-section .section-title { text-align: center; font-size: 20px; font-weight: 500; letter-spacing: 3px; text-transform: uppercase; color: #1a1a1a; margin-bottom: 2.5rem; }
        .carousel { position: relative; height: 320px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .review-card { position: absolute; width: 280px; background: #ffffff; border: 0.5px solid rgba(0,0,0,0.12); border-radius: 14px; padding: 1.5rem 1.25rem 1.25rem; display: flex; flex-direction: column; align-items: center; text-align: center; transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
        .avatar { width: 68px; height: 68px; border-radius: 50%; object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.12); margin-bottom: 1rem; background: #ddd; }
        .review-text { font-size: 13px; color: #555; line-height: 1.7; margin-bottom: 1rem; }
        .reviewer-name { font-size: 11px; font-weight: 500; letter-spacing: 2px; text-transform: uppercase; color: #c8960c; }
        .dots { display: flex; justify-content: center; gap: 8px; margin-top: 1.5rem; }
        .dot { width: 8px; height: 8px; border-radius: 50%; background: #ccc; border: none; cursor: pointer; }
        .dot.active { background: #c8960c; }
    </style>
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

    <div class="slider-container">
        <div class="slider-wrapper">
            <div class="slide">
                <img src="images\3d-rendering-loft-luxury-living-room-with-bookshelf-with-pouf.jpg" alt="Hostel 3"> 
                <div class="slide-content">
                    <p class="subtitle">SECURE AND CLEAN ENVIRONMENT</p>
                    <h1>MODERN LIVING SPACES<br>FOR STUDENTS</h1>
                    <a href="hostel-listing.php" class="book-btn">VIEW HOSTELS</a>
                </div>
            </div>
            <div class="slide">
                <img src="images\3d-rendering-white-wood-living-room-near-bedroom-upstair.jpg" alt="Hostel 1"> 
                <div class="slide-content">
                    <p class="subtitle">MODERN FACILITIES & COMFORT</p>
                    <h1>EXPERIENCE A HOME<br>AWAY FROM HOME</h1>
                    <a href="signup.php" class="book-btn">BOOK NOW</a>
                </div>
            </div>
            <div class="slide">
                <img src="images\3d-rendering-loft-luxury-living-room-with-shelf-near-dining-table.jpg" alt="Hostel 2"> 
                <div class="slide-content">
                    <p class="subtitle">SECURE & CENTRAL LOCATION</p>
                    <h1>SAFE ENVIRONMENT<br>NEAR YOUR UNIVERSITY</h1>
                    <a href="about_us.php" class="book-btn">EXPLORE NOW</a>
                </div>
            </div>
            <div class="slide">
                <img src="images\3d-rendering-loft-luxury-living-room-with-bookshelf-with-pouf.jpg" alt="Hostel 3"> 
                <div class="slide-content">
                    <p class="subtitle">SECURE AND CLEAN ENVIRONMENT</p>
                    <h1>MODERN LIVING SPACES<br>FOR STUDENTS</h1>
                    <a href="hostel-listing.php" class="book-btn">VIEW ROOMS</a>
                </div>
            </div>
        </div>
    </div>

    <section class="services-cards">
        <div class="container-cards">
            <div class="card">
                <div class="icon-wrapper"><i class="fas fa-map-marked-alt"></i></div>
                <h3 class="card-title">MAP & DIRECTIONS</h3>
                <hr class="card-divider">
                <p class="card-text">Our hostel is located in the downtown and not too far from airport and bus station so it is quite easy to find us wherever you come from.</p>
            </div>
            <div class="card">
                <div class="icon-wrapper"><i class="fas fa-bed"></i></div>
                <h3 class="card-title">ACCOMMODATION SERVICES</h3>
                <hr class="card-divider">
                <p class="card-text">Visit Hostel provides high-quality accommodation services to clients that come to our city from all over the world throughout the year.</p>
            </div>
            <div class="card">
                <div class="icon-wrapper"><i class="fas fa-star"></i></div>
                <h3 class="card-title">GREAT EXPERIENCE</h3>
                <hr class="card-divider">
                <p class="card-text">With qualified and friendly staff and high level of comfort, we are sure you will have a great experience with us. Feel free to contact.</p>
            </div>
        </div>
    </section>

    <section class="about-us-section">
        <div class="container-about">
            <div class="about-image-wrapper">
                <img src="images\option.jpg" alt="Hostel Network" class="about-image">
                <div class="image-frame-border"></div>
            </div>
            <div class="about-content">
                <h2 class="section-title">PAKISTAN'S LARGEST HOSTEL NETWORK</h2>
                <div class="tab-links">
                    <button class="tab-btn active" onclick="openTab(event, 'aboutUs')">ABOUT US</button>
                    <button class="tab-btn" onclick="openTab(event, 'whyChooseUs')">WHY CHOOSE US</button>
                    <button class="tab-btn" onclick="openTab(event, 'ourMission')">OUR MISSION</button>
                </div>
                <div id="aboutUs" class="tab-content" style="display: block;">
                    <p>HostelHunt is a premium aggregator connecting students and professionals with top-rated hostels across the city. Since 2018, we have helped thousands find safe, verified, and affordable living spaces that feel like home.</p>
                </div>
                <div id="whyChooseUs" class="tab-content" style="display: none;">
                    <p>We offer a wide range of verified properties with standardized facilities. From high-speed internet and 24/7 security to prime locations near major universities, we ensure your stay is productive and comfortable.</p>
                </div>
                <div id="ourMission" class="tab-content" style="display: none;">
                    <p>Our mission is to revolutionize the student housing industry by providing a transparent, easy-to-use platform where quality and safety are never compromised. We aim to be your first choice for urban living.</p>
                </div>
                <div class="about-actions">
                    <a href="hostel-listing.php" class="btn-yellow">EXPLORE HOSTELS</a>
                    <a href="contact_us.php" class="btn-outline">CONTACT NETWORK</a>
                </div>
            </div>
        </div>
    </section>

    <section class="reviews-section">
        <h2 class="section-title">What people say</h2>
        <div class="carousel" id="carousel"></div>
        <div class="dots" id="dots"></div>
    </section>

    <script>
        const wrapper = document.querySelector('.slider-wrapper');
        const slides = document.querySelectorAll('.slide');
        let currentSlide = 0;
        const totalSlides = slides.length;

        function moveSlider() {
            currentSlide++;
            wrapper.style.transition = "transform 1s ease-in-out";
            wrapper.style.transform = `translateX(-${currentSlide * 100}%)`;
            if (currentSlide === totalSlides - 1) {
                setTimeout(() => {
                    wrapper.style.transition = "none";
                    currentSlide = 0;
                    wrapper.style.transform = `translateX(0)`;
                }, 1000);
            }
        }
        setInterval(moveSlider, 4000);

        const reviews = [
            { name: "Ayesha Khan", text: "Hostel Hunt made my search incredibly easy. I found the perfect hostel within minutes without any hassle.", avatar: "images/images.jfif" },
            { name: "Fatima Ahmed", text: "An excellent platform for finding hostels. The listings are clear, detailed, and make decision-making very simple.", avatar: "images/abs.jpg" },
            { name: "Zainab Ali", text: "I was quite confused at first, but Hostel Hunt made everything so much easier. I found safe and reliable options quickly.", avatar: "images/download (1).jfif" },
            { name: "Hafsa Malik", text: "The design is clean and the experience is smooth. I was able to find a great hostel within my budget without any stress.", avatar: "images/download.webp" },
            { name: "Maryam Siddiqui", text: "Perfect platform for students. Comparing locations, prices, and facilities is very easy here.", avatar: "images/images (2).jfif" },
            { name: "Amina Farooq", text: "What I liked most was the transparency. Everything shown is exactly what you get, which builds trust.", avatar: "images/download (5).jfif" },
            { name: "Noor-ul-Huda", text: "If you are moving to a new city, Hostel Hunt is a must-use. It saves time and removes all the stress.", avatar: "images/download (4).jfif" },
        ];

        const carousel = document.getElementById('carousel');
        const dotsEl = document.getElementById('dots');
        let current = 0;
        const n = reviews.length;
        let timer;

        const cards = reviews.map((r, i) => {
            const card = document.createElement('div');
            card.className = 'review-card';
            card.innerHTML = `<img class="avatar" src="${r.avatar}" alt="${r.name}"/><p class="review-text">${r.text}</p><span class="reviewer-name">${r.name}</span>`;
            carousel.appendChild(card);
            const dot = document.createElement('button');
            dot.className = 'dot';
            dot.onclick = () => { goTo(i); resetTimer(); };
            dotsEl.appendChild(dot);
            return card;
        });

        function getPos(i) {
            const diff = ((i - current) % n + n) % n;
            return diff <= n / 2 ? diff : diff - n;
        }

        function render() {
            cards.forEach((card, i) => {
                const pos = getPos(i);
                if (pos === 0) {
                    card.style.transform = 'translateX(0px) scale(1)';
                    card.style.zIndex = '3';
                    card.style.opacity = '1';
                    card.style.top = '0px';
                    card.style.boxShadow = '0 8px 32px rgba(0,0,0,0.13)';
                } else if (pos === 1 || pos === -1) {
                    const dir = pos === 1 ? 1 : -1;
                    card.style.transform = `translateX(${dir * 285}px) scale(0.82)`;
                    card.style.zIndex = '2';
                    card.style.opacity = '0.85';
                    card.style.top = '32px';
                } else {
                    const dir = pos > 0 ? 1 : -1;
                    card.style.transform = `translateX(${dir * 520}px) scale(0.68)`;
                    card.style.zIndex = '1';
                    card.style.opacity = '0';
                    card.style.top = '55px';
                }
            });
            document.querySelectorAll('.dot').forEach((d, i) => d.classList.toggle('active', i === current));
        }

        function goTo(idx) { current = ((idx % n) + n) % n; render(); }
        function resetTimer() { clearInterval(timer); timer = setInterval(() => goTo(current + 1), 2500); }
        render(); resetTimer();

        function openTab(evt, tabName) {
            var tabcontent = document.getElementsByClassName("tab-content");
            for (var i = 0; i < tabcontent.length; i++) tabcontent[i].style.display = "none";
            var tablinks = document.getElementsByClassName("tab-btn");
            for (var i = 0; i < tablinks.length; i++) tablinks[i].className = tablinks[i].className.replace(" active", "");
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }
    </script>

    <section style="background:#f8f8f8; padding: 40px 40px; display: flex; align-items: center; gap: 40px; flex-wrap: wrap; border-top: 1px solid #e5e5e5; border-bottom: 1px solid #e5e5e5;">
        <div style="display: flex; align-items: center; gap: 14px; flex: 1; min-width: 200px;">
            <svg width="64" height="64" viewBox="0 0 48 48" fill="none">
                <ellipse cx="30" cy="38" rx="10" ry="3" fill="#1a2b3c" opacity="0.15"/>
                <rect x="28" y="22" width="3" height="16" rx="1.5" fill="#1a2b3c"/>
                <path d="M29.5 22 Q26 10 20 8 Q24 14 22 20 Q25 17 29.5 22Z" fill="#1a2b3c"/>
                <path d="M29.5 22 Q35 12 40 13 Q36 18 32 21 Q31 19 29.5 22Z" fill="#1a2b3c"/>
            </svg>
            <div>
                <p style="margin:0; font-size:17px; font-weight:600; color:#1a2b3c; font-family:sans-serif;">Get Updates & More</p>
                <p style="margin:4px 0 0; font-size:13px; color:#8a9aa8; font-family:sans-serif;">Get the latest hostel deals, new listings, and updates delivered straight to your inbox.</p>
            </div>
        </div>

        <form method="POST" action="" onsubmit="return validateEmail()" style="display:flex; flex-direction:column; align-items:flex-start; flex: 1; min-width: 260px; max-width: 400px; gap: 6px;">
            <div style="display:flex; align-items:center; width: 100%;">
                <input type="email" name="newsletter_email" id="emailInput" placeholder="Your Email" required 
                    style="flex:1; padding: 10px 16px; font-size:14px; border: 1px solid #dde2e7; border-right: none; border-radius: 4px 0 0 4px; outline:none; background:#fff; color:#333; font-family:sans-serif;" />
                <button type="submit" name="subscribe_now" 
                    style="padding: 10px 20px; background:#1a2b3c; color:#fff; border:none; border-radius: 0 4px 4px 0; font-size:12px; font-weight:600; letter-spacing:0.8px; cursor:pointer; font-family:sans-serif;">
                    SUBSCRIBE
                </button>
            </div>
            <span id="emailError" style="font-size:12px; color:#e74c3c; display:none; margin-left: 6px;">Email must contain @gmail.com</span>
        </form>

        <script>
            function validateEmail() {
                const emailInput = document.getElementById('emailInput');
                const emailError = document.getElementById('emailError');
                if (!emailInput.value.includes('@gmail.com')) {
                    emailError.style.display = 'block';
                    emailInput.style.borderColor = '#e74c3c';
                    return false;
                }
                return true;
            }
        </script>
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
</body>
</html>
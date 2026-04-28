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
    <link rel="stylesheet" href="about_us.css">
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
</a>            </div>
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
                <a href="#">Home</a> <span>&gt;</span> <a href="#" class="active">About Us</a>
            </nav>
            <h1>About Us</h1>
            <p>HostelHunt is Pakistan's dedicated platform for finding quality student housing. We simplify your search for a safe and comfortable home away from home.</p>
        </div>
    </div>
</section>


<section class="why-choose-section">
    <div class="container-tabs">
        <div class="tabs-layout">
            
            <div class="tabs-image">
                <img src="images\s1.jpg" alt="Why Choose Us">
            </div>

            <div class="tabs-content-area">
                <h2 class="bg-text">WHY CHOOSE US</h2>
                
                <div class="tab-navigation">
                    <button class="tab-link active" onclick="openWhyTab(event, 'experience')">EXPERIENCE</button>
                    <button class="tab-link" onclick="openWhyTab(event, 'skills')">SKILLS</button>
                    <button class="tab-link" onclick="openWhyTab(event, 'mission')">MISSION</button>
                </div>

                <div id="experience" class="why-tab-content" style="display: block;">
    <p class="tab-desc">
        With years of dedicated research in Pakistan's student housing sector, we understand the challenges students face. Our experience allows us to bridge the gap between students and hostel owners.
    </p>
   
                    
                    <div class="skill-bar">
                        <div class="skill-info"><span>PROFESSIONALISM</span> <span>79%</span></div>
                        <div class="bar-bg"><div class="bar-fill" style="width: 79%; background: #4b545c;"></div></div>
                    </div>
                    <div class="skill-bar">
                        <div class="skill-info"><span>COMMITMENT</span> <span>72%</span></div>
                        <div class="bar-bg"><div class="bar-fill" style="width: 72%; background: #fbd63c;"></div></div>
                    </div>
                    <div class="skill-bar">
                        <div class="skill-info"><span>ARCHITECTURE</span> <span>88%</span></div>
                        <div class="bar-bg"><div class="bar-fill" style="width: 88%; background: #fbd63c;"></div></div>
                    </div>
                </div>

                <div id="skills" class="why-tab-content" style="display: none;">
                    <div class="circles-container">
                        <div class="circle-box">
                            <div class="circle" style="--perc: 87; --clr: #f27070;"><span>87%</span></div>
                            <p>PROFESSIONALISM</p>
                        </div>
                        <div class="circle-box">
                            <div class="circle" style="--perc: 74; --clr: #e0980a;"><span>74%</span></div>
                            <p>COMMITMENT</p>
                        </div>
                        <div class="circle-box">
                            <div class="circle" style="--perc: 99; --clr: #5cc28e;"><span>99%</span></div>
                            <p>ARCHITECTURE</p>
                        </div>
                    </div>
                </div>

                <div id="mission" class="why-tab-content" style="display: none;">
                    <p class="tab-desc">Our mission is to revolutionize student living with high-standard facilities and verified hostels.</p>
                    <ul class="mission-list">
                        <li>Experience</li>
                        <li>Personal Approach</li>
                        <li>Enthusiasm</li>
                        <li>Customer Service</li>
                        <li>Dedication</li>
                    </ul>
                </div>

                <div class="tab-footer-btns">
                    <a href="contact_us.php" class="btn-fill">GET IN TOUCH</a>
<a href="#team-section" class="btn-border">VIEW OUR TEAM</a>                </div>
            </div>
        </div>
    </div>
</section>




<section class="services-section">
    <div class="container services-wrapper">
        <div class="services-heading">
            <span class="sub-title">OUR EXPERTISE</span>
            <h2 class="main-title">Exquisite Services</h2>
        </div>

        <div class="services-grid">
            <div class="service-box">
                <div class="icon-wrapper"><i class="fas fa-layer-group"></i></div>
                <div class="service-text">
                    <h3>Exclusive Design</h3>
                    <p>A mixture of imagination, experience, and professionalism is the secret behind our unique designs.</p>
                </div>
            </div>

            <div class="service-box">
                <div class="icon-wrapper"><i class="fas fa-user-tie"></i></div>
                <div class="service-text">
                    <h3>Professional Team</h3>
                    <p>We take pride in our amicable, highly skilled, and always-evolving team of industry experts.</p>
                </div>
            </div>

            <div class="service-box">
    <div class="icon-wrapper">
        <i class="fas fa-user-check"></i> </div>
    <div class="service-text">
        <h3>Physical Verification</h3>
        <p>Our dedicated team personally visits and inspects every hostel before listing it to ensure your safety and comfort.</p>
    </div>
</div>

            <div class="service-box">
                <div class="icon-wrapper"><i class="fas fa-laptop-code"></i></div>
                <div class="service-text">
                    <h3>Responsive Layout</h3>
                    <p>Our platforms are built to provide a seamless user experience across all devices and screen sizes.</p>
                </div>
            </div>

            <div class="service-box">
                <div class="icon-wrapper"><i class="fas fa-user-shield"></i></div>
                <div class="service-text">
                    <h3>Powerful Admin</h3>
                    <p>Take full control with a granular, easy-to-use management system designed for maximum efficiency.</p>
                </div>
            </div>

            <div class="service-box">
                <div class="icon-wrapper"><i class="fas fa-headset"></i></div>
                <div class="service-text">
                    <h3>Free Support</h3>
                    <p>We offer sustainable and dedicated support to ensure your experience remains smooth and worry-free.</p>
                </div>
            </div>
        </div>
    </div>
</section>



<section class="history-section">
    <div class="container">
        <div class="history-layout">
            
            <div class="history-content">
                <h2 class="history-title">OUR HISTORY</h2>
                
                <div id="history-data">
                    <h3 id="hist-heading">Offering an Extended Range of Services</h3>
                    <p id="hist-desc">HostelHunt now offers an extended range of services to enhance the overall user experience.
From verified hostels to seamless booking and customer support, everything is available in one place.
This ensures students can find safe and reliable accommodation with ease.</p>
                </div>

                <div class="timeline-wrapper">
                    <div class="timeline-line"></div>
                    <div class="timeline-items">
                        <div class="time-node active" onclick="updateHistory(0, this)">
                            <div class="node-circle"></div>
                            <span class="year-text">2023</span>
                        </div>
                        <div class="time-node" onclick="updateHistory(1, this)">
                            <div class="node-circle"></div>
                            <span class="year-text">2024</span>
                        </div>
                        <div class="time-node" onclick="updateHistory(2, this)">
                            <div class="node-circle"></div>
                            <span class="year-text">2025</span>
                        </div>
                        <div class="time-node" onclick="updateHistory(3, this)">
                            <div class="node-circle"></div>
                            <span class="year-text">2026</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="history-media">
                <div class="media-container">
                    <img id="hist-img" src="images\h1.jfif" alt="History Image">
                    
                </div>
            </div>

        </div>
    </div>
</section>


 <!--5. our team section-->


<section class="team-section" id="team-section">
    <h2 class="section-title" style="text-align: center; margin-bottom: 80px;">OUR TEAM</h2>
    
    <div class="container-team">
        <div class="team-card">
            <div class="member-img"><img src="images\download.jfif" alt="Founder"></div>
            <div class="member-info">
                <h3>ASMA SHEIKH</h3>
                <p class="role">Founder & CEO</p>
                <p class="phone">+92 300-1234567</p>
            </div>
        </div>

        <div class="team-card">
            <div class="member-img"><img src="images\download (3).jfif" alt="Operations"></div>
            <div class="member-info">
                <h3>AYESHA KHAN</h3>
                <p class="role">Head of Operations</p>
                <p class="phone">+92 300-1234567</p>
            </div>
        </div>

        <div class="team-card">
            <div class="member-img"><img src="images\images (1).jfif" alt="Support"></div>
            <div class="member-info">
                <h3>AQSA MUZAMIL</h3>
                <p class="role">Student Relations</p>
                <p class="phone">+92 300-1234567</p>
            </div>
        </div>

        <div class="team-card">
            <div class="member-img"><img src="images\images (7).jfif" alt="Marketing"></div>
            <div class="member-info">
                <h3>LARAIB AHMED</h3>
                <p class="role">Digital Strategy</p>
                <p class="phone">+92 300-1234567</p>
            </div>
        </div>
    </div>
</section>


<script>

    function openWhyTab(evt, tabId) {
    var i, tabcontent, tablinks;
    
    // Hide all tab contents
    tabcontent = document.getElementsByClassName("why-tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
    }

    // Remove active class from all buttons
    tablinks = document.getElementsByClassName("tab-link");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace(" active", "");
    }

    // Show current tab and add active class
    document.getElementById(tabId).style.display = "block";
    evt.currentTarget.className += " active";
}


const historyData = [
    {
        year: "2023",
        title: "The Vision & Idea",
        desc: "HostelHunt started as a research project to identify the difficulties students face in finding safe housing across Pakistan.This research highlighted major gaps in accessibility, trust, and affordability for students.",
        img: "images/h5.jfif"
    },
    {
        year: "2024",
        title: "Platform Development",
        desc: "We built our first prototype using Flutter and Web technologies, focusing on secure login and hostel owner dashboards.The platform was designed to be user-friendly, scalable, and accessible across multiple devices.",
        img: "images/h3.jfif"
    },
    {
        year: "2025",
        title: "Launch in Karachi",
        desc: "Successfully launched HostelHunt and SafeStay features, helping hundreds of students find their first home away from home.The launch received positive feedback and quickly gained trust among both students and hostel owners.",
        img: "images/h4.jfif"
    },
   {
    year: "2026",
    title: "Real-Time Inventory Tracker",
    desc: "In 2026, we launched a live room tracking system. Students can now see real-time bed availability in any hostel, ensuring they never face booking disappointments again.This feature improved transparency and made the booking process faster and more reliable.",
    img: "images/h6.jfif" 
}
];

function updateHistory(index, element) {
    // Content update karein
    document.getElementById('hist-heading').innerText = historyData[index].title;
    document.getElementById('hist-desc').innerText = historyData[index].desc;
    document.getElementById('hist-img').src = historyData[index].img;

    // Active class hatayein sabse
    let nodes = document.getElementsByClassName('time-node');
    for (let node of nodes) {
        node.classList.remove('active');
    }

    // Is wale node ko active karein
    element.classList.add('active');
}
</script>

<!-- Footer Section -->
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
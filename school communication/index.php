```php
<?php
// Precious Moments Schools
// School Communication System

// Database connection
require_once 'database.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Precious Moments Schools | School Communication System</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f7f9fc;
            color: #1b2a41;
            line-height: 1.6;
        }

        /* =========================
           NAVIGATION BAR
        ========================== */

        header {
            background: #102a43;
            color: white;
            padding: 15px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 3px 15px rgba(0,0,0,0.15);
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .school-badge {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: #d4a72c;
            color: #102a43;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: bold;
            border: 3px solid white;
        }

        .school-name {
            line-height: 1.2;
        }

        .school-name h2 {
            font-size: 19px;
            color: white;
        }

        .school-name span {
            font-size: 12px;
            color: #e7c85c;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }

        nav a:hover {
            color: #e7c85c;
        }

        .login-btn {
            background: #d4a72c;
            color: #102a43 !important;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold !important;
        }

        .login-btn:hover {
            background: white;
        }

        /* =========================
           HERO SECTION
        ========================== */

        .hero {
            min-height: 610px;
            background:
                linear-gradient(
                    rgba(16,42,67,0.88),
                    rgba(16,42,67,0.88)
                ),
                linear-gradient(135deg, #102a43, #1d4e89);

            display: flex;
            align-items: center;
            padding: 70px 7%;
            color: white;
        }

        .hero-content {
            max-width: 750px;
        }

        .welcome-text {
            color: #e7c85c;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .hero h1 {
            font-size: 52px;
            line-height: 1.15;
            margin-bottom: 20px;
        }

        .hero h1 span {
            color: #e7c85c;
        }

        .hero p {
            font-size: 18px;
            max-width: 650px;
            color: #e7edf5;
            margin-bottom: 30px;
        }

        .hero-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .primary-btn {
            background: #d4a72c;
            color: #102a43;
            padding: 14px 27px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: 0.3s;
        }

        .primary-btn:hover {
            background: white;
            transform: translateY(-2px);
        }

        .secondary-btn {
            border: 2px solid white;
            color: white;
            padding: 12px 27px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: 0.3s;
        }

        .secondary-btn:hover {
            background: white;
            color: #102a43;
        }

        /* =========================
           ABOUT SECTION
        ========================== */

        .section {
            padding: 80px 7%;
        }

        .section-title {
            text-align: center;
            margin-bottom: 45px;
        }

        .section-title span {
            color: #d4a72c;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 2px;
        }

        .section-title h2 {
            font-size: 34px;
            color: #102a43;
            margin-top: 8px;
        }

        .section-title p {
            max-width: 650px;
            margin: 12px auto 0;
            color: #667085;
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }

        .about-box {
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(16,42,67,0.08);
        }

        .about-box h3 {
            color: #102a43;
            font-size: 25px;
            margin-bottom: 15px;
        }

        .about-box p {
            color: #667085;
            margin-bottom: 15px;
        }

        .about-highlight {
            background: #102a43;
            color: white;
            padding: 40px;
            border-radius: 18px;
            position: relative;
            overflow: hidden;
        }

        .about-highlight::after {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: rgba(212,167,44,0.12);
            right: -60px;
            top: -60px;
        }

        .about-highlight h3 {
            color: #e7c85c;
            font-size: 26px;
            margin-bottom: 15px;
        }

        .about-highlight p {
            color: #e8edf3;
        }

        /* =========================
           FEATURES
        ========================== */

        .features {
            background: #eef3f8;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        .feature-card {
            background: white;
            padding: 30px 22px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 6px 25px rgba(16,42,67,0.07);
            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 12px 30px rgba(16,42,67,0.13);
        }

        .feature-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #fff4cf;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .feature-card h3 {
            color: #102a43;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .feature-card p {
            color: #667085;
            font-size: 14px;
        }

        /* =========================
           HOW IT WORKS
        ========================== */

        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .step {
            text-align: center;
            padding: 25px;
        }

        .step-number {
            width: 55px;
            height: 55px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #102a43;
            color: #e7c85c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
        }

        .step h3 {
            color: #102a43;
            margin-bottom: 8px;
        }

        .step p {
            color: #667085;
            font-size: 14px;
        }

        /* =========================
           LOGIN CTA
        ========================== */

        .cta {
            margin: 0 7% 80px;
            background: #102a43;
            border-radius: 22px;
            padding: 55px;
            text-align: center;
            color: white;
        }

        .cta h2 {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .cta p {
            color: #dce5ee;
            max-width: 650px;
            margin: 0 auto 25px;
        }

        /* =========================
           FOOTER
        ========================== */

        footer {
            background: #0b1f33;
            color: white;
            padding: 45px 7% 20px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 40px;
            margin-bottom: 30px;
        }

        footer h3 {
            color: #e7c85c;
            margin-bottom: 15px;
        }

        footer p,
        footer a {
            color: #b9c6d4;
            font-size: 14px;
            text-decoration: none;
        }

        footer a {
            display: block;
            margin-bottom: 8px;
        }

        footer a:hover {
            color: white;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 18px;
            text-align: center;
            color: #8fa1b5;
            font-size: 13px;
        }

        /* =========================
           MOBILE RESPONSIVENESS
        ========================== */

        @media (max-width: 900px) {

            nav {
                gap: 12px;
            }

            nav a:not(.login-btn) {
                display: none;
            }

            .hero h1 {
                font-size: 40px;
            }

            .feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .about-content {
                grid-template-columns: 1fr;
            }

            .footer-content {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 600px) {

            header {
                padding: 12px 5%;
            }

            .school-name h2 {
                font-size: 15px;
            }

            .school-name span {
                font-size: 10px;
            }

            .school-badge {
                width: 45px;
                height: 45px;
            }

            .hero {
                padding: 60px 6%;
            }

            .hero h1 {
                font-size: 34px;
            }

            .hero p {
                font-size: 16px;
            }

            .feature-grid,
            .steps {
                grid-template-columns: 1fr;
            }

            .section {
                padding: 60px 6%;
            }

            .cta {
                margin: 0 6% 60px;
                padding: 40px 25px;
            }

            .cta h2 {
                font-size: 26px;
            }

            .footer-content {
                grid-template-columns: 1fr;
            }
        }

    </style>
</head>

<body>

<!-- =========================
     NAVIGATION
========================== -->

<header>

    <div class="logo-area">

        <!-- Temporary school badge -->
        <div class="school-badge">
            PM
        </div>

        <div class="school-name">
            <h2>Precious Moments</h2>
            <span>PRIMARY SCHOOL</span>
        </div>

    </div>

    <nav>
        <a href="#home">Home</a>
        <a href="#about">About</a>
        <a href="#features">Features</a>
        <a href="#contact">Contact</a>

        <a href="login.php" class="login-btn">
            Login
        </a>
    </nav>

</header>


<!-- =========================
     HERO
========================== -->

<section class="hero" id="home">

    <div class="hero-content">

        <div class="welcome-text">
            Welcome to Precious Moments Schools
        </div>

        <h1>
            Connecting Our
            <span>School Community</span>
        </h1>

        <p>
            The Precious Moments School Communication System makes
            communication between the school, teachers, parents and
            other members of the school community easier, faster and
            more organized.
        </p>

        <div class="hero-buttons">

            <a href="login.php" class="primary-btn">
                Login to System →
            </a>

            <a href="#features" class="secondary-btn">
                Explore Features
            </a>

        </div>

    </div>

</section>


<!-- =========================
     ABOUT
========================== -->

<section class="section" id="about">

    <div class="section-title">

        <span>About Our System</span>

        <h2>Better Communication, Better School</h2>

        <p>
            A centralized communication platform designed to support
            effective information sharing within Precious Moments
            Primary School.
        </p>

    </div>


    <div class="about-content">

        <div class="about-box">

            <h3>Why the System?</h3>

            <p>
                Communication is an important part of running a school.
                Important information such as announcements, notices,
                reminders and emergency messages needs to reach the
                right people at the right time.
            </p>

            <p>
                This system provides a simple platform where authorized
                school users can manage and share important school
                information efficiently.
            </p>

        </div>


        <div class="about-highlight">

            <h3>Our Communication Goal</h3>

            <p>
                To create a reliable digital communication environment
                that helps Precious Moments Schools keep its
                school community informed and connected.
            </p>

        </div>

    </div>

</section>


<!-- =========================
     FEATURES
========================== -->

<section class="section features" id="features">

    <div class="section-title">

        <span>What We Provide</span>

        <h2>System Features</h2>

        <p>
            The system provides different communication tools to
            support the daily activities of the school.
        </p>

    </div>


    <div class="feature-grid">

        <div class="feature-card">

            <div class="feature-icon">
                📢
            </div>

            <h3>Announcements</h3>

            <p>
                Share important school announcements and notices
                with the intended audience.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">
                💬
            </div>

            <h3>Messages</h3>

            <p>
                Manage school communication and send messages
                through available communication channels.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">
                🚨
            </div>

            <h3>Emergency Alerts</h3>

            <p>
                Quickly communicate urgent information when
                emergency situations occur.
            </p>

        </div>


        <div class="feature-card">

            <div class="feature-icon">
                👥
            </div>

            <h3>Community Communication</h3>

            <p>
                Organize contacts and support communication between
                different members of the school community.
            </p>

        </div>

    </div>

</section>


<!-- =========================
     HOW IT WORKS
========================== -->

<section class="section">

    <div class="section-title">

        <span>Simple & Organized</span>

        <h2>How It Works</h2>

        <p>
            The system is designed to make school communication
            simple and organized.
        </p>

    </div>


    <div class="steps">

        <div class="step">

            <div class="step-number">
                1
            </div>

            <h3>Login</h3>

            <p>
                Authorized users log into the system using their
                registered account.
            </p>

        </div>


        <div class="step">

            <div class="step-number">
                2
            </div>

            <h3>Manage Information</h3>

            <p>
                Users access the communication tools available
                according to their role.
            </p>

        </div>


        <div class="step">

            <div class="step-number">
                3
            </div>

            <h3>Communicate</h3>

            <p>
                Important information can then be shared with
                the appropriate members of the school community.
            </p>

        </div>

    </div>

</section>


<!-- =========================
     LOGIN CALL TO ACTION
========================== -->

<section class="cta" id="contact">

    <h2>Ready to Access the System?</h2>

    <p>
        Authorized Precious Moments Schools users can
        access the communication platform from the login page.
    </p>

    <a href="login.php" class="primary-btn">
        Login to System →
    </a>

</section>


<!-- =========================
     FOOTER
========================== -->

<footer>

    <div class="footer-content">

        <div>

            <h3>Precious Moments Schools</h3>

            <p>
                School Communication System designed to support
                effective and organized communication within
                our school community.
            </p>

        </div>


        <div>

            <h3>Quick Links</h3>

            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#features">Features</a>
            <a href="login.php">Login</a>

        </div>


        <div>

            <h3>Communication</h3>

            <p>School Announcements</p>
            <p>Messages & Notifications</p>
            <p>Emergency Alerts</p>

        </div>

    </div>


    <div class="footer-bottom">

        © <?php echo date("Y"); ?> Precious Moments Schools.
        All Rights Reserved.

    </div>

</footer>

</body>
</html>
```

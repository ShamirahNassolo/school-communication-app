<?php

session_start();

require_once 'database.php';

/* =========================
   PROTECT ADMIN DASHBOARD
   ========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["role"] !== "Administrator") {
    die("Access denied. Administrator access is required.");
}


/* =========================
   GET LOGGED-IN USER
   ========================= */

$fullName = $_SESSION["full_name"] ?? "Administrator";
$role = $_SESSION["role"] ?? "Administrator";


/* =========================
   DATABASE COUNT FUNCTION
   ========================= */

function getCount($pdo, $table)
{
    $allowedTables = [
        "contacts",
        "classes",
        "announcements",
        "messages",
        "campaigns",
        "users",
        "emergency_alerts"
    ];

    if (!in_array($table, $allowedTables)) {
        return 0;
    }

    try {

        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM `$table`");

        $row = $stmt->fetch();

        return $row["total"] ?? 0;

    } catch (PDOException $e) {

        return 0;
    }
}


/* =========================
   DASHBOARD STATISTICS
   ========================= */

$totalContacts = getCount($pdo, "contacts");
$totalClasses = getCount($pdo, "classes");
$totalAnnouncements = getCount($pdo, "announcements");
$totalMessages = getCount($pdo, "messages");
$totalCampaigns = getCount($pdo, "campaigns");
$totalUsers = getCount($pdo, "users");
$totalAlerts = getCount($pdo, "emergency_alerts");


/* =========================
   CURRENT DATE
   ========================= */

$currentDate = date("l, d F Y");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Dashboard | Precious Moments Schools</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Arial, sans-serif;
        }


        body {
            background: #f4f7fb;
            color: #1d2939;
        }


        /* =========================
           LAYOUT
           ========================= */

        .dashboard {
            display: flex;
            min-height: 100vh;
        }


        /* =========================
           SIDEBAR
           ========================= */

        .sidebar {
            width: 260px;
            background: #071d35;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            padding: 25px 18px;
            overflow-y: auto;
        }


        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 5px 8px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            margin-bottom: 25px;
        }


        .logo {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #d4af37;
            color: #071d35;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 800;
        }


        .brand-text h2 {
            font-size: 16px;
            line-height: 1.2;
        }


        .brand-text p {
            color: #aebdce;
            font-size: 11px;
            margin-top: 4px;
        }


        .menu-title {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #7f95ad;
            margin: 22px 10px 10px;
        }


        .nav-menu {
            list-style: none;
        }


        .nav-menu li {
            margin-bottom: 5px;
        }


        .nav-menu a {
            text-decoration: none;
            color: #dce5ee;
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 13px;
            border-radius: 9px;
            font-size: 14px;
            transition: 0.2s ease;
        }


        .nav-menu a:hover {
            background: rgba(255,255,255,0.08);
            color: white;
            transform: translateX(2px);
        }


        .nav-menu a.active {
            background: #d4af37;
            color: #071d35;
            font-weight: 700;
        }


        .icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }


        .sidebar-bottom {
            margin-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.12);
            padding-top: 20px;
        }


        .logout {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #ffb4b4;
            padding: 12px 13px;
            border-radius: 9px;
            font-size: 14px;
        }


        .logout:hover {
            background: rgba(255,255,255,0.08);
        }


        /* =========================
           MAIN CONTENT
           ========================= */

        .main {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
        }


        /* =========================
           TOP BAR
           ========================= */

        .topbar {
            height: 75px;
            background: white;
            border-bottom: 1px solid #e4e9ef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 35px;
        }


        .page-title h1 {
            font-size: 21px;
            color: #102a43;
        }


        .page-title p {
            font-size: 12px;
            color: #7b8794;
            margin-top: 3px;
        }


        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }


        .profile-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #e8eef5;
            color: #071d35;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }


        .profile-info strong {
            display: block;
            font-size: 13px;
            color: #172b4d;
        }


        .profile-info span {
            display: block;
            font-size: 11px;
            color: #8492a6;
            margin-top: 2px;
        }


        /* =========================
           CONTENT
           ========================= */

        .content {
            padding: 30px 35px;
        }


        /* =========================
           WELCOME BANNER
           ========================= */

        .welcome {
            background: linear-gradient(135deg, #071d35, #123d65);
            color: white;
            border-radius: 16px;
            padding: 30px;
            position: relative;
            overflow: hidden;
            margin-bottom: 28px;
            box-shadow: 0 10px 25px rgba(7,29,53,0.12);
        }


        .welcome:after {
            content: "";
            position: absolute;
            width: 230px;
            height: 230px;
            border: 35px solid rgba(212,175,55,0.12);
            border-radius: 50%;
            right: -70px;
            top: -100px;
        }


        .welcome h2 {
            font-size: 25px;
            margin-bottom: 8px;
        }


        .welcome p {
            color: #d7e3ef;
            font-size: 14px;
            max-width: 600px;
            line-height: 1.6;
        }


        .date {
            margin-top: 18px;
            color: #d4af37;
            font-size: 12px;
            font-weight: 600;
        }


        /* =========================
           STAT CARDS
           ========================= */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }


        .stat-card {
            background: white;
            border: 1px solid #e7ecf2;
            border-radius: 13px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 14px rgba(16,42,67,0.04);
            transition: 0.2s ease;
        }


        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(16,42,67,0.08);
        }


        .stat-info small {
            color: #7b8794;
            font-size: 12px;
        }


        .stat-info h3 {
            color: #102a43;
            font-size: 27px;
            margin-top: 7px;
        }


        .stat-icon {
            width: 47px;
            height: 47px;
            border-radius: 11px;
            background: #edf3f8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }


        /* =========================
           LOWER SECTION
           ========================= */

        .lower-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 22px;
        }


        .panel {
            background: white;
            border: 1px solid #e7ecf2;
            border-radius: 14px;
            padding: 23px;
            box-shadow: 0 4px 14px rgba(16,42,67,0.04);
        }


        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }


        .panel-header h3 {
            color: #102a43;
            font-size: 16px;
        }


        .panel-header span {
            color: #8a98a9;
            font-size: 11px;
        }


        /* =========================
           QUICK ACTIONS
           ========================= */

        .actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }


        .action {
            text-decoration: none;
            border: 1px solid #e4eaf0;
            border-radius: 10px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #243b53;
            transition: 0.2s ease;
        }


        .action:hover {
            border-color: #d4af37;
            background: #fffdf5;
        }


        .action-icon {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: #edf3f8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
        }


        .action strong {
            display: block;
            font-size: 13px;
        }


        .action small {
            display: block;
            color: #8a98a9;
            font-size: 10px;
            margin-top: 3px;
        }


        /* =========================
           SYSTEM OVERVIEW
           ========================= */

        .overview-item {
            display: flex;
            justify-content: space-between;
            padding: 13px 0;
            border-bottom: 1px solid #edf0f3;
        }


        .overview-item:last-child {
            border-bottom: none;
        }


        .overview-item span {
            color: #6b7c93;
            font-size: 13px;
        }


        .overview-item strong {
            color: #102a43;
            font-size: 13px;
        }


        .status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #18794e !important;
        }


        .status-dot {
            width: 7px;
            height: 7px;
            background: #28a745;
            border-radius: 50%;
        }


        /* =========================
           FOOTER
           ========================= */

        .footer {
            text-align: center;
            padding: 28px;
            color: #8a98a9;
            font-size: 11px;
        }


        /* =========================
           RESPONSIVE
           ========================= */

        @media (max-width: 1100px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .lower-grid {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 800px) {

            .sidebar {
                width: 220px;
            }

            .main {
                margin-left: 220px;
                width: calc(100% - 220px);
            }

            .topbar {
                padding: 0 20px;
            }

            .content {
                padding: 20px;
            }

        }


        @media (max-width: 650px) {

            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .dashboard {
                display: block;
            }

            .main {
                margin-left: 0;
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                height: auto;
                padding: 18px;
                gap: 15px;
                flex-direction: column;
                align-items: flex-start;
            }

            .profile-info {
                display: block;
            }

            .lower-grid {
                grid-template-columns: 1fr;
            }

            .actions {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<div class="dashboard">


    <!-- =========================
         SIDEBAR
         ========================= -->

    <aside class="sidebar">

        <div class="brand">

            <div class="logo">
                PM
            </div>

            <div class="brand-text">

                <h2>Precious Moments</h2>

                <p>School Communication System</p>

            </div>

        </div>


        <div class="menu-title">
            Main Menu
        </div>


        <ul class="nav-menu">

            <li>
                <a href="admin_dashboard.php" class="active">
                    <span class="icon">⌂</span>
                    Dashboard
                </a>
            </li>

            <li>
                <a href="contacts.php">
                    <span class="icon">👥</span>
                    Contacts
                </a>
            </li>

            <li>
                <a href="classes.php">
                    <span class="icon">🏫</span>
                    Classes
                </a>
            </li>

            <li>
                <a href="announcements.php">
                    <span class="icon">📢</span>
                    Announcements
                </a>
            </li>

            <li>
                <a href="messages.php">
                    <span class="icon">💬</span>
                    Messages
                </a>
            </li>

            <li>
                <a href="campaigns.php">
                    <span class="icon">📱</span>
                    Campaigns
                </a>
            </li>

            <li>
                <a href="emergency_alerts.php">
                    <span class="icon">🚨</span>
                    Emergency Alerts
                </a>
            </li>


            <div class="menu-title">
                Administration
            </div>


            <li>
                <a href="users.php">
                    <span class="icon">👤</span>
                    Users
                </a>
            </li>
           
            <li>
                <a href="settings.php">
                    <span class="icon">⚙</span>
                    Settings
                </a>
            </li>

        </ul>


        <div class="sidebar-bottom">

            <a href="login.php" class="logout">

                <span class="icon">↪</span>

                Logout

            </a>

        </div>

    </aside>



    <!-- =========================
         MAIN AREA
         ========================= -->

    <main class="main">


        <!-- TOP BAR -->

        <header class="topbar">

            <div class="page-title">

                <h1>Administrator Dashboard</h1>

                <p>School communication management</p>

            </div>


            <div class="admin-profile">

                <div class="profile-circle">

                    <?php echo strtoupper(substr($fullName, 0, 1)); ?>

                </div>


                <div class="profile-info">

                    <strong>
                        <?php echo htmlspecialchars($fullName); ?>
                    </strong>

                    <span>
                        <?php echo htmlspecialchars($role); ?>
                    </span>

                </div>

            </div>

        </header>



        <!-- PAGE CONTENT -->

        <section class="content">


            <!-- WELCOME -->

            <div class="welcome">

                <h2>
                    Welcome back, <?php echo htmlspecialchars($fullName); ?> 👋
                </h2>

                <p>
                    Manage school communication, users, contacts,
                    announcements and important school activities
                    from one central platform.
                </p>

                <div class="date">
                    <?php echo $currentDate; ?>
                </div>

            </div>



            <!-- STATISTICS -->

            <div class="stats-grid">


                <div class="stat-card">

                    <div class="stat-info">

                        <small>Total Contacts</small>

                        <h3>
                            <?php echo $totalContacts; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        👥
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>Total Classes</small>

                        <h3>
                            <?php echo $totalClasses; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        🏫
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>Announcements</small>

                        <h3>
                            <?php echo $totalAnnouncements; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        📢
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>Messages</small>

                        <h3>
                            <?php echo $totalMessages; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        💬
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>Campaigns</small>

                        <h3>
                            <?php echo $totalCampaigns; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        📱
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>System Users</small>

                        <h3>
                            <?php echo $totalUsers; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        👤
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>Emergency Alerts</small>

                        <h3>
                            <?php echo $totalAlerts; ?>
                        </h3>

                    </div>

                    <div class="stat-icon">
                        🚨
                    </div>

                </div>



                <div class="stat-card">

                    <div class="stat-info">

                        <small>System Status</small>

                        <h3 style="font-size:18px;">
                            Online
                        </h3>

                    </div>

                    <div class="stat-icon">
                        ✓
                    </div>

                </div>

            </div>



            <!-- LOWER CONTENT -->

            <div class="lower-grid">


                <!-- QUICK ACTIONS -->

                <div class="panel">

                    <div class="panel-header">

                        <h3>Quick Actions</h3>

                        <span>Administrator tools</span>

                    </div>


                    <div class="actions">


                        <a href="#" class="action">

                            <div class="action-icon">
                                👥
                            </div>

                            <div>

                                <strong>Manage Contacts</strong>

                                <small>Add and manage school contacts</small>

                            </div>

                        </a>



                        <a href="#" class="action">

                            <div class="action-icon">
                                🏫
                            </div>

                            <div>

                                <strong>Manage Classes</strong>

                                <small>View school classes and streams</small>

                            </div>

                        </a>



                        <a href="#" class="action">

                            <div class="action-icon">
                                📢
                            </div>

                            <div>

                                <strong>Post Announcement</strong>

                                <small>Share information with the school</small>

                            </div>

                        </a>



                        <a href="#" class="action">

                            <div class="action-icon">
                                👤
                            </div>

                            <div>

                                <strong>Manage Users</strong>

                                <small>Control system accounts</small>

                            </div>

                        </a>



                        <a href="#" class="action">

                            <div class="action-icon">
                                📱
                            </div>

                            <div>

                                <strong>Create Campaign</strong>

                                <small>Prepare a communication campaign</small>

                            </div>

                        </a>



                        <a href="#" class="action">

                            <div class="action-icon">
                                🚨
                            </div>

                            <div>

                                <strong>Emergency Alert</strong>

                                <small>Send urgent school communication</small>

                            </div>

                        </a>


                    </div>

                </div>



                <!-- SYSTEM OVERVIEW -->

                <div class="panel">

                    <div class="panel-header">

                        <h3>System Overview</h3>

                        <span>Live database</span>

                    </div>


                    <div class="overview-item">

                        <span>Database Connection</span>

                        <strong class="status">

                            <span class="status-dot"></span>

                            Connected

                        </strong>

                    </div>


                    <div class="overview-item">

                        <span>Administrator</span>

                        <strong>
                            <?php echo htmlspecialchars($fullName); ?>
                        </strong>

                    </div>


                    <div class="overview-item">

                        <span>Account Role</span>

                        <strong>
                            Administrator
                        </strong>

                    </div>


                    <div class="overview-item">

                        <span>Registered Users</span>

                        <strong>
                            <?php echo $totalUsers; ?>
                        </strong>

                    </div>


                    <div class="overview-item">

                        <span>School Classes</span>

                        <strong>
                            <?php echo $totalClasses; ?>
                        </strong>

                    </div>


                    <div class="overview-item">

                        <span>Communication Contacts</span>

                        <strong>
                            <?php echo $totalContacts; ?>
                        </strong>

                    </div>


                </div>

            </div>


        </section>



        <!-- FOOTER -->

        <div class="footer">

            © <?php echo date("Y"); ?>
            Precious Moments Schools.
            School Communication System.

        </div>


    </main>


</div>


</body>

</html>
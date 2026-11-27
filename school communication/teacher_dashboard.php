<?php

session_start();
require_once "database.php";

/* =========================
   TEACHER ACCESS PROTECTION
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "Class Teacher") {
    die("Access denied. Class Teacher access required.");
}

$teacherName = $_SESSION["full_name"] ?? "Class Teacher";
$userId = $_SESSION["user_id"];

/* =========================
   FIND TEACHER'S CLASS
========================= */

$teacherClass = null;

$stmt = $pdo->prepare("
    SELECT class_id, class_name, stream, school_level, class_teacher, capacity
    FROM classes
    WHERE class_teacher = ?
    LIMIT 1
");

$stmt->execute([$teacherName]);
$teacherClass = $stmt->fetch();

/* =========================
   CLASS CONTACTS
========================= */

$classContacts = 0;

if ($teacherClass) {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM contacts
        WHERE class_id = ?
    ");

    $stmt->execute([$teacherClass["class_id"]]);
    $classContacts = (int)$stmt->fetchColumn();
}

/* =========================
   TOTAL CONTACTS
========================= */

$totalContacts = (int)$pdo
    ->query("SELECT COUNT(*) FROM contacts")
    ->fetchColumn();

/* =========================
   ANNOUNCEMENTS
========================= */

$totalAnnouncements = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements")
    ->fetchColumn();

$recentAnnouncements = $pdo->query("
    SELECT announcement_id, title, body, audience, priority, publish_date
    FROM announcements
    ORDER BY publish_date DESC, announcement_id DESC
    LIMIT 5
")->fetchAll();

/* =========================
   MESSAGES
========================= */

$totalMessages = (int)$pdo
    ->query("SELECT COUNT(*) FROM messages")
    ->fetchColumn();

$deliveredMessages = (int)$pdo
    ->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'Delivered'
    ")
    ->fetchColumn();

$queuedMessages = (int)$pdo
    ->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'Queued'
    ")
    ->fetchColumn();

/* =========================
   CURRENT TERM
========================= */

$currentTerm = $pdo->query("
    SELECT academic_year, term_name, start_date, end_date
    FROM terms
    WHERE is_current = 1
    ORDER BY term_id DESC
    LIMIT 1
")->fetch();

/* =========================
   RECENT COMMUNICATION
========================= */

$recentMessages = $pdo->query("
    SELECT 
        m.message_id,
        m.channel,
        m.subject,
        m.body,
        m.status,
        m.queued_at,
        c.full_name
    FROM messages m
    LEFT JOIN contacts c
        ON m.contact_id = c.contact_id
    ORDER BY m.message_id DESC
    LIMIT 6
")->fetchAll();

/* =========================
   HELPER
========================= */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Dashboard - Precious Moments Schools</title>

<style>

/* =========================
   GENERAL
========================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #eef2f7;
    color: #172033;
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
    width: 270px;
    background: #071a36;
    color: white;
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    box-shadow: 5px 0 20px rgba(0,0,0,0.18);
}

.brand {
    padding: 28px 20px;
    text-align: center;
    border-bottom: 2px solid #d4af37;
}

.logo {
    width: 72px;
    height: 72px;
    margin: auto;
    border-radius: 50%;
    background: linear-gradient(135deg, #d4af37, #f4d76b);
    color: #071a36;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
    font-weight: bold;
    border: 4px solid #fff3b0;
    box-shadow: 0 0 18px rgba(212,175,55,0.5);
}

.brand h2 {
    margin-top: 14px;
    font-size: 19px;
    color: #f4d76b;
}

.brand p {
    font-size: 11px;
    color: #dce5f2;
    margin-top: 5px;
}

.nav {
    padding: 20px 12px;
}

.nav-title {
    color: #d4af37;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    margin: 8px 14px 12px;
    letter-spacing: 1px;
}

.nav a {
    display: flex;
    align-items: center;
    gap: 13px;
    text-decoration: none;
    color: #dce5f2;
    padding: 13px 15px;
    margin-bottom: 7px;
    border-radius: 9px;
    font-size: 14px;
    transition: 0.25s;
}

.nav a:hover {
    background: rgba(212,175,55,0.16);
    color: #f4d76b;
    transform: translateX(3px);
}

.nav a.active {
    background: linear-gradient(90deg, #d4af37, #e8c75a);
    color: #071a36;
    font-weight: bold;
    box-shadow: 0 5px 15px rgba(212,175,55,0.25);
}

.nav-icon {
    width: 24px;
    text-align: center;
    font-size: 17px;
}

.logout {
    position: absolute;
    bottom: 20px;
    left: 12px;
    right: 12px;
}

.logout a {
    color: #fff;
    border: 1px solid #d4af37;
}

/* =========================
   MAIN
========================= */

.main {
    margin-left: 270px;
    width: calc(100% - 270px);
    padding: 30px;
}

/* =========================
   TOP BAR
========================= */

.topbar {
    background: #071a36;
    color: white;
    border-radius: 16px;
    padding: 22px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    border-bottom: 4px solid #d4af37;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
}

.topbar h1 {
    font-size: 25px;
}

.topbar h1 span {
    color: #f4d76b;
}

.topbar p {
    margin-top: 5px;
    color: #cdd8e8;
    font-size: 13px;
}

.user-box {
    display: flex;
    align-items: center;
    gap: 12px;
    text-align: right;
}

.user-avatar {
    width: 48px;
    height: 48px;
    background: #d4af37;
    color: #071a36;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: bold;
    font-size: 18px;
}

.user-name {
    font-weight: bold;
}

.user-role {
    color: #f4d76b;
    font-size: 12px;
}

/* =========================
   WELCOME
========================= */

.welcome {
    background: linear-gradient(135deg, #071a36, #12345d);
    border-radius: 16px;
    padding: 28px;
    color: white;
    margin-bottom: 25px;
    position: relative;
    overflow: hidden;
    border: 1px solid #d4af37;
}

.welcome:after {
    content: "";
    position: absolute;
    width: 190px;
    height: 190px;
    border-radius: 50%;
    background: rgba(212,175,55,0.15);
    right: -60px;
    top: -80px;
}

.welcome h2 {
    color: #f4d76b;
    margin-bottom: 8px;
}

.welcome p {
    color: #e3eaf4;
    line-height: 1.6;
    max-width: 720px;
}

/* =========================
   STAT CARDS
========================= */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    border-top: 5px solid #d4af37;
    box-shadow: 0 5px 18px rgba(0,0,0,0.07);
    position: relative;
}

.stat-icon {
    width: 45px;
    height: 45px;
    background: #fff4c7;
    color: #9b7910;
    border-radius: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
    margin-bottom: 14px;
}

.stat-card h3 {
    font-size: 28px;
    color: #071a36;
}

.stat-card p {
    color: #718096;
    font-size: 13px;
    margin-top: 5px;
}

/* =========================
   GRID
========================= */

.content-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
}

/* =========================
   CARD
========================= */

.card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.07);
    overflow: hidden;
    border: 1px solid #e3e8ef;
}

.card-header {
    padding: 18px 20px;
    border-bottom: 1px solid #e8edf3;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-left: 5px solid #d4af37;
}

.card-header h3 {
    color: #071a36;
    font-size: 17px;
}

.card-header span {
    font-size: 12px;
    color: #9b7910;
    font-weight: bold;
}

.card-body {
    padding: 20px;
}

/* =========================
   CLASS BOX
========================= */

.class-box {
    background: linear-gradient(135deg, #071a36, #173c68);
    color: white;
    border-radius: 13px;
    padding: 23px;
    border: 2px solid #d4af37;
}

.class-box h2 {
    color: #f4d76b;
    margin-bottom: 8px;
}

.class-box p {
    color: #d9e4f1;
    margin-bottom: 16px;
}

.class-details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.detail {
    background: rgba(255,255,255,0.08);
    padding: 12px;
    border-radius: 8px;
}

.detail small {
    color: #c5d0df;
    display: block;
    margin-bottom: 4px;
}

.detail strong {
    color: #f4d76b;
}

/* =========================
   TERM BOX
========================= */

.term-box {
    border: 2px solid #d4af37;
    border-radius: 12px;
    padding: 18px;
    background: #fffdf3;
}

.term-box h2 {
    color: #071a36;
    margin-bottom: 10px;
}

.term-name {
    font-size: 21px;
    font-weight: bold;
    color: #a17c0b;
    margin-bottom: 8px;
}

.term-box p {
    font-size: 13px;
    color: #657287;
    margin-top: 6px;
}

/* =========================
   ANNOUNCEMENTS
========================= */

.announcement {
    padding: 15px 0;
    border-bottom: 1px solid #edf0f4;
}

.announcement:last-child {
    border-bottom: none;
}

.announcement h4 {
    color: #071a36;
    margin-bottom: 6px;
}

.announcement p {
    color: #68758a;
    font-size: 13px;
    line-height: 1.5;
}

.announcement-meta {
    margin-top: 8px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
}

.badge.gold {
    background: #fff0ad;
    color: #806300;
}

.badge.blue {
    background: #e3efff;
    color: #18539b;
}

.badge.red {
    background: #ffe0e0;
    color: #a32929;
}

/* =========================
   MESSAGES TABLE
========================= */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #071a36;
    color: #f4d76b;
    padding: 13px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #edf0f4;
    font-size: 12px;
    color: #4b596d;
}

tr:hover td {
    background: #fffdf3;
}

.status {
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: bold;
}

.status.delivered {
    background: #dff5e5;
    color: #18723a;
}

.status.queued {
    background: #fff0b3;
    color: #806300;
}

.status.sent {
    background: #e1edff;
    color: #205aa3;
}

/* =========================
   INFO BOX
========================= */

.info-box {
    background: #071a36;
    color: white;
    border-radius: 14px;
    padding: 22px;
    border-left: 6px solid #d4af37;
}

.info-box h3 {
    color: #f4d76b;
    margin-bottom: 10px;
}

.info-box p {
    color: #d8e2ef;
    line-height: 1.6;
    font-size: 13px;
}

/* =========================
   FOOTER
========================= */

.footer {
    text-align: center;
    padding: 25px 0 10px;
    color: #718096;
    font-size: 12px;
}

.footer strong {
    color: #9b7910;
}

/* =========================
   RESPONSIVE
========================= */

@media (max-width: 1100px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 750px) {

    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        width: calc(100% - 220px);
        padding: 18px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .user-box {
        text-align: left;
    }
}

@media (max-width: 550px) {

    .sidebar {
        position: relative;
        width: 100%;
        min-height: auto;
    }

    .logout {
        position: relative;
        bottom: auto;
        left: auto;
        right: auto;
    }

    .dashboard {
        display: block;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .class-details {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="dashboard">

    <!-- =========================
         SIDEBAR
    ========================== -->

    <aside class="sidebar">

        <div class="brand">

            <div class="logo">
                PM
            </div>

            <h2>Precious Moments</h2>

            <p>School Communication Notification System</p>

        </div>

        <nav class="nav">

            <div class="nav-title">
                Teacher Menu
            </div>

            <a href="teacher_dashboard.php" class="active">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="#class">
                <span class="nav-icon">🏫</span>
                My Class
            </a>

            <a href="#announcements">
                <span class="nav-icon">📢</span>
                Announcements
            </a>

            <a href="#communication">
                <span class="nav-icon">💬</span>
                Communication
            </a>

        </nav>

        <div class="logout">

            <a href="logout.php">
                <span class="nav-icon">🚪</span>
                Logout
            </a>

        </div>

    </aside>


    <!-- =========================
         MAIN CONTENT
    ========================== -->

    <main class="main">

        <!-- TOP BAR -->

        <div class="topbar">

            <div>

                <h1>
                    Teacher <span>Dashboard</span>
                </h1>

                <p>
                    Monitor your class and stay updated with school communication.
                </p>

            </div>

            <div class="user-box">

                <div>
                    <div class="user-name">
                        <?= e($teacherName) ?>
                    </div>

                    <div class="user-role">
                        Class Teacher
                    </div>
                </div>

                <div class="user-avatar">
                    <?= strtoupper(substr($teacherName, 0, 1)) ?>
                </div>

            </div>

        </div>


        <!-- WELCOME -->

        <section class="welcome">

            <h2>
                Welcome, <?= e($teacherName) ?> 👋
            </h2>

            <p>
                This dashboard gives you a quick view of your assigned class,
                school announcements and communication activity.
            </p>

        </section>


        <!-- STATISTICS -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-icon">
                    🏫
                </div>

                <h3>
                    <?= $teacherClass ? 1 : 0 ?>
                </h3>

                <p>
                    Assigned Class
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    👨‍👩‍👧
                </div>

                <h3>
                    <?= $classContacts ?>
                </h3>

                <p>
                    Class Contacts
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    📢
                </div>

                <h3>
                    <?= $totalAnnouncements ?>
                </h3>

                <p>
                    School Announcements
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    💬
                </div>

                <h3>
                    <?= $totalMessages ?>
                </h3>

                <p>
                    Communication Messages
                </p>

            </div>

        </section>


        <!-- CLASS + TERM -->

        <section class="content-grid">

            <div class="card" id="class">

                <div class="card-header">

                    <h3>
                        🏫 My Assigned Class
                    </h3>

                    <span>
                        CLASS INFORMATION
                    </span>

                </div>

                <div class="card-body">

                    <?php if ($teacherClass): ?>

                        <div class="class-box">

                            <h2>
                                <?= e($teacherClass["class_name"]) ?>
                            </h2>

                            <p>
                                <?= e($teacherClass["school_level"]) ?>
                                —
                                Stream <?= e($teacherClass["stream"]) ?>
                            </p>

                            <div class="class-details">

                                <div class="detail">

                                    <small>
                                        Class Teacher
                                    </small>

                                    <strong>
                                        <?= e($teacherClass["class_teacher"]) ?>
                                    </strong>

                                </div>

                                <div class="detail">

                                    <small>
                                        Capacity
                                    </small>

                                    <strong>
                                        <?= e($teacherClass["capacity"]) ?> Learners
                                    </strong>

                                </div>

                                <div class="detail">

                                    <small>
                                        Registered Contacts
                                    </small>

                                    <strong>
                                        <?= $classContacts ?>
                                    </strong>

                                </div>

                                <div class="detail">

                                    <small>
                                        School Level
                                    </small>

                                    <strong>
                                        <?= e($teacherClass["school_level"]) ?>
                                    </strong>

                                </div>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="info-box">

                            <h3>
                                No Class Assigned
                            </h3>

                            <p>
                                Your account is currently not linked to a class
                                in the system. Please contact the administrator
                                to have your class information updated.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <div class="card">

                <div class="card-header">

                    <h3>
                        📅 Current Term
                    </h3>

                    <span>
                        ACADEMIC PERIOD
                    </span>

                </div>

                <div class="card-body">

                    <?php if ($currentTerm): ?>

                        <div class="term-box">

                            <div class="term-name">
                                <?= e($currentTerm["term_name"]) ?>
                            </div>

                            <h2>
                                <?= e($currentTerm["academic_year"]) ?>
                            </h2>

                            <p>
                                <strong>Starts:</strong>
                                <?= e($currentTerm["start_date"]) ?>
                            </p>

                            <p>
                                <strong>Ends:</strong>
                                <?= e($currentTerm["end_date"]) ?>
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="info-box">

                            <h3>
                                Term Information
                            </h3>

                            <p>
                                There is currently no term marked as the
                                active term in the system.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- ANNOUNCEMENTS + COMMUNICATION -->

        <section class="content-grid">

            <div class="card" id="announcements">

                <div class="card-header">

                    <h3>
                        📢 Recent Announcements
                    </h3>

                    <span>
                        SCHOOL UPDATES
                    </span>

                </div>

                <div class="card-body">

                    <?php if ($recentAnnouncements): ?>

                        <?php foreach ($recentAnnouncements as $announcement): ?>

                            <div class="announcement">

                                <h4>
                                    <?= e($announcement["title"]) ?>
                                </h4>

                                <p>
                                    <?= e(mb_strimwidth($announcement["body"], 0, 130, "...")) ?>
                                </p>

                                <div class="announcement-meta">

                                    <span class="badge blue">
                                        <?= e($announcement["audience"]) ?>
                                    </span>

                                    <span class="badge gold">
                                        <?= e($announcement["priority"]) ?>
                                    </span>

                                    <span class="badge">
                                        <?= e($announcement["publish_date"]) ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p style="color:#718096;">
                            No announcements available.
                        </p>

                    <?php endif; ?>

                </div>

            </div>


            <div class="card">

                <div class="card-header">

                    <h3>
                        📊 Communication Summary
                    </h3>

                    <span>
                        SYSTEM STATUS
                    </span>

                </div>

                <div class="card-body">

                    <div class="term-box">

                        <div class="term-name">
                            <?= $deliveredMessages ?>
                        </div>

                        <h2>
                            Delivered Messages
                        </h2>

                        <p>
                            Messages successfully marked as delivered.
                        </p>

                        <p>
                            <strong>Queued:</strong>
                            <?= $queuedMessages ?>
                        </p>

                        <p>
                            <strong>Total Contacts:</strong>
                            <?= $totalContacts ?>
                        </p>

                    </div>

                </div>

            </div>

        </section>


        <!-- RECENT COMMUNICATION -->

        <section class="card" id="communication">

            <div class="card-header">

                <h3>
                    💬 Recent Communication Activity
                </h3>

                <span>
                    MONITORING
                </span>

            </div>

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Contact</th>

                            <th>Channel</th>

                            <th>Subject</th>

                            <th>Status</th>

                            <th>Date</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($recentMessages): ?>

                            <?php foreach ($recentMessages as $message): ?>

                                <tr>

                                    <td>
                                        #<?= e($message["message_id"]) ?>
                                    </td>

                                    <td>
                                        <?= e($message["full_name"] ?? "Unknown Contact") ?>
                                    </td>

                                    <td>
                                        <?= e($message["channel"]) ?>
                                    </td>

                                    <td>
                                        <?= e($message["subject"] ?: "No Subject") ?>
                                    </td>

                                    <td>

                                        <?php

                                        $statusClass = strtolower($message["status"]);

                                        ?>

                                        <span class="status <?= e($statusClass) ?>">
                                            <?= e($message["status"]) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= e($message["queued_at"]) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="6" style="text-align:center;">
                                    No communication records found.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- INFORMATION -->

        <div style="height:22px;"></div>

        <section class="info-box">

            <h3>
                👩‍🏫 Teacher Monitoring
            </h3>

            <p>
                As a Class Teacher, you can monitor your assigned class,
                view school announcements and keep track of communication
                activity. Administrative functions such as managing users,
                contacts, classes, campaigns and emergency alerts are
                handled by authorized school staff.
            </p>

        </section>


        <!-- FOOTER -->

        <div class="footer">

            © <?= date("Y") ?>
            <strong>Precious Moments Schools</strong>
            —
            School Communication Notification System

        </div>

    </main>

</div>

</body>

</html>
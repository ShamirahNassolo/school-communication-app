<?php

session_start();
require_once "database.php";

/* =====================================================
   HEAD TEACHER LOGIN CHECK
===================================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "Head Teacher") {
    die("Access denied. Head Teacher access required.");
}

$headTeacherName = $_SESSION["full_name"] ?? "Head Teacher";
$userId = $_SESSION["user_id"];


/* =====================================================
   DASHBOARD DATA
===================================================== */

try {

    /* ---------------------------------------------
       TOTAL CONTACTS
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM contacts
    ");

    $totalContacts = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       TOTAL CLASSES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM classes
    ");

    $totalClasses = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       NURSERY CLASSES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM classes
        WHERE school_level = 'Nursery'
    ");

    $nurseryClasses = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       PRIMARY CLASSES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM classes
        WHERE school_level = 'Primary'
    ");

    $primaryClasses = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       SECONDARY CLASSES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM classes
        WHERE school_level = 'Secondary'
    ");

    $secondaryClasses = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       TOTAL CLASS CAPACITY
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COALESCE(SUM(capacity), 0)
        FROM classes
    ");

    $totalCapacity = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       ACTIVE ANNOUNCEMENTS
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM announcements
        WHERE publish_date <= CURDATE()
        AND (
            expiry_date IS NULL
            OR expiry_date >= CURDATE()
        )
    ");

    $activeAnnouncements = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       TOTAL MESSAGES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
    ");

    $totalMessages = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       DELIVERED MESSAGES
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'Delivered'
    ");

    $deliveredMessages = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       TOTAL CAMPAIGNS
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM campaigns
    ");

    $totalCampaigns = (int)$stmt->fetchColumn();


    /* ---------------------------------------------
       TOTAL EMERGENCY ALERTS
    --------------------------------------------- */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM emergency_alerts
    ");

    $totalAlerts = (int)$stmt->fetchColumn();


    /* =================================================
       RECENT ANNOUNCEMENTS
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            announcement_id,
            title,
            body,
            audience,
            priority,
            publish_date,
            expiry_date
        FROM announcements
        ORDER BY publish_date DESC, announcement_id DESC
        LIMIT 5
    ");

    $recentAnnouncements = $stmt->fetchAll();


    /* =================================================
       CLASS OVERVIEW
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            class_id,
            class_name,
            stream,
            school_level,
            class_teacher,
            capacity
        FROM classes
        ORDER BY
            CASE school_level
                WHEN 'Nursery' THEN 1
                WHEN 'Primary' THEN 2
                WHEN 'Secondary' THEN 3
                ELSE 4
            END,
            class_id
    ");

    $classOverview = $stmt->fetchAll();


    /* =================================================
       RECENT MESSAGES
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            m.message_id,
            m.channel,
            m.status,
            m.queued_at,
            c.full_name
        FROM messages m
        LEFT JOIN contacts c
            ON m.contact_id = c.contact_id
        ORDER BY m.message_id DESC
        LIMIT 5
    ");

    $recentMessages = $stmt->fetchAll();


    /* =================================================
       CONTACT TYPE SUMMARY
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            contact_type,
            COUNT(*) AS total
        FROM contacts
        GROUP BY contact_type
        ORDER BY total DESC
    ");

    $contactSummary = $stmt->fetchAll();


} catch (PDOException $e) {

    die("Dashboard error: " . $e->getMessage());

}

?>


<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
Head Teacher Dashboard | Precious Moments Schools
</title>


<style>

/* =====================================================
   RESET
===================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


/* =====================================================
   BODY
===================================================== */

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #eef3f8;
    color: #172b4d;
}


/* =====================================================
   SIDEBAR
===================================================== */

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 255px;
    height: 100vh;
    background: #071a35;
    color: white;
    padding: 22px 16px;
    overflow-y: auto;
}


/* LOGO */

.logo-area {
    text-align: center;
    padding-bottom: 23px;
    border-bottom: 1px solid rgba(255,255,255,0.13);
}


.logo {
    width: 72px;
    height: 72px;
    margin: auto;

    border-radius: 50%;

    background: #d4af37;

    color: #071a35;

    border: 4px solid #f5d76e;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 25px;
    font-weight: bold;
}


.logo-area h2 {
    margin-top: 12px;
    font-size: 18px;
}


.logo-area p {
    margin-top: 6px;

    font-size: 11px;

    line-height: 1.5;

    color: #d8e1ec;
}


.role-badge {
    display: inline-block;

    margin-top: 12px;

    padding: 6px 13px;

    border-radius: 20px;

    background: rgba(212,175,55,0.18);

    color: #f5d76e;

    font-size: 10px;

    font-weight: bold;

    letter-spacing: 0.5px;
}


/* =====================================================
   NAVIGATION
===================================================== */

.nav {
    margin-top: 24px;
}


.nav-title {
    font-size: 10px;

    color: #91a1b5;

    text-transform: uppercase;

    letter-spacing: 1px;

    padding: 0 13px 9px;
}


.nav a {
    display: flex;

    align-items: center;

    gap: 12px;

    color: #dce5ef;

    text-decoration: none;

    padding: 13px 14px;

    margin-bottom: 7px;

    border-radius: 9px;

    font-size: 14px;

    transition: 0.2s;
}


.nav a:hover {
    background: rgba(212,175,55,0.13);

    color: white;
}


.nav a.active {
    background: #d4af37;

    color: #071a35;

    font-weight: bold;

    box-shadow: 0 4px 10px rgba(212,175,55,0.18);
}


.nav-icon {
    width: 22px;

    text-align: center;

    font-size: 17px;
}


.logout-section {
    margin-top: 28px;

    padding-top: 18px;

    border-top: 1px solid rgba(255,255,255,0.13);
}


/* =====================================================
   MAIN
===================================================== */

.main {
    margin-left: 255px;

    min-height: 100vh;
}


/* =====================================================
   TOP BAR
===================================================== */

.topbar {
    min-height: 78px;

    background: white;

    border-bottom: 1px solid #dfe6ee;

    box-shadow: 0 2px 9px rgba(0,0,0,0.04);

    padding: 15px 30px;

    display: flex;

    align-items: center;

    justify-content: space-between;
}


.page-title h1 {
    font-size: 24px;

    color: #071a35;
}


.page-title p {
    margin-top: 5px;

    color: #667085;

    font-size: 13px;
}


.profile {
    display: flex;

    align-items: center;

    gap: 12px;
}


.profile-circle {
    width: 45px;
    height: 45px;

    border-radius: 50%;

    background: #071a35;

    color: #f5d76e;

    display: flex;

    align-items: center;

    justify-content: center;

    font-weight: bold;

    font-size: 18px;

    border: 2px solid #d4af37;
}


.profile-text strong {
    display: block;

    color: #071a35;

    font-size: 14px;
}


.profile-text span {
    display: block;

    margin-top: 3px;

    color: #667085;

    font-size: 12px;
}


/* =====================================================
   CONTENT
===================================================== */

.content {
    padding: 30px;
}


/* =====================================================
   WELCOME
===================================================== */

.welcome {
    background: linear-gradient(
        135deg,
        #071a35,
        #12345b
    );

    color: white;

    padding: 30px;

    border-radius: 16px;

    margin-bottom: 28px;

    position: relative;

    overflow: hidden;
}


.welcome:after {
    content: "";

    position: absolute;

    width: 220px;
    height: 220px;

    right: -70px;
    top: -80px;

    border-radius: 50%;

    background: rgba(212,175,55,0.22);
}


.welcome:before {
    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    right: 110px;
    bottom: -60px;

    border-radius: 50%;

    background: rgba(212,175,55,0.10);
}


.welcome h2 {
    font-size: 25px;

    margin-bottom: 9px;

    position: relative;

    z-index: 1;
}


.welcome p {
    color: #dce5ef;

    font-size: 14px;

    line-height: 1.7;

    max-width: 720px;

    position: relative;

    z-index: 1;
}


.welcome strong {
    color: #f5d76e;
}


/* =====================================================
   STATISTICS
===================================================== */

.stats {
    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 28px;
}


.stat-card {
    background: white;

    border-radius: 13px;

    padding: 21px;

    border: 1px solid #e0e7ef;

    box-shadow: 0 3px 12px rgba(0,0,0,0.04);

    position: relative;

    overflow: hidden;
}


.stat-card:before {
    content: "";

    position: absolute;

    left: 0;
    top: 0;

    width: 5px;
    height: 100%;

    background: #d4af37;
}


.stat-top {
    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 10px;
}


.stat-number {
    font-size: 28px;

    font-weight: bold;

    color: #071a35;
}


.stat-label {
    margin-top: 5px;

    color: #667085;

    font-size: 12px;
}


.stat-icon {
    width: 45px;
    height: 45px;

    border-radius: 10px;

    background: #f7f0d5;

    color: #9a7700;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 20px;
}


/* =====================================================
   LEVEL SUMMARY
===================================================== */

.level-summary {
    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 18px;

    margin-bottom: 28px;
}


.level-card {
    background: white;

    border-radius: 13px;

    padding: 20px;

    border: 1px solid #e0e7ef;

    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}


.level-top {
    display: flex;

    align-items: center;

    justify-content: space-between;
}


.level-name {
    font-weight: bold;

    color: #071a35;

    font-size: 15px;
}


.level-icon {
    width: 38px;
    height: 38px;

    border-radius: 9px;

    background: #071a35;

    color: #f5d76e;

    display: flex;

    align-items: center;

    justify-content: center;
}


.level-number {
    margin-top: 15px;

    font-size: 25px;

    font-weight: bold;

    color: #071a35;
}


.level-description {
    margin-top: 4px;

    color: #667085;

    font-size: 12px;
}


/* =====================================================
   TWO COLUMN
===================================================== */

.two-column {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 22px;

    margin-bottom: 24px;
}


/* =====================================================
   CARD
===================================================== */

.card {
    background: white;

    border-radius: 13px;

    border: 1px solid #e0e7ef;

    box-shadow: 0 3px 12px rgba(0,0,0,0.04);

    overflow: hidden;
}


.card-header {
    padding: 18px 20px;

    border-bottom: 1px solid #e8edf3;

    display: flex;

    align-items: center;

    justify-content: space-between;
}


.card-header h3 {
    font-size: 16px;

    color: #071a35;
}


.card-header span {
    color: #9a7700;

    font-size: 11px;

    font-weight: bold;
}


/* =====================================================
   ANNOUNCEMENTS
===================================================== */

.announcement-item {
    padding: 16px 20px;

    border-bottom: 1px solid #edf1f5;
}


.announcement-item:last-child {
    border-bottom: none;
}


.announcement-row {
    display: flex;

    justify-content: space-between;

    gap: 15px;
}


.announcement-title {
    font-weight: bold;

    font-size: 14px;

    color: #172b4d;
}


.announcement-meta {
    margin-top: 6px;

    font-size: 11px;

    color: #7b8794;
}


.priority {
    padding: 5px 9px;

    border-radius: 20px;

    font-size: 9px;

    font-weight: bold;

    white-space: nowrap;

    height: fit-content;
}


.priority-normal {
    background: #edf1f5;

    color: #475467;
}


.priority-high {
    background: #fff1c7;

    color: #8a6800;
}


.priority-urgent {
    background: #fde1e1;

    color: #a61b1b;
}


/* =====================================================
   MESSAGE ITEMS
===================================================== */

.message-item {
    padding: 15px 20px;

    border-bottom: 1px solid #edf1f5;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 12px;
}


.message-item:last-child {
    border-bottom: none;
}


.message-left {
    display: flex;

    align-items: center;

    gap: 12px;
}


.message-icon {
    width: 38px;
    height: 38px;

    border-radius: 9px;

    background: #f7f0d5;

    color: #9a7700;

    display: flex;

    align-items: center;

    justify-content: center;
}


.message-name {
    font-size: 13px;

    font-weight: bold;

    color: #172b4d;
}


.message-meta {
    margin-top: 4px;

    font-size: 11px;

    color: #7b8794;
}


.status {
    padding: 5px 9px;

    border-radius: 20px;

    font-size: 9px;

    font-weight: bold;

    white-space: nowrap;
}


.status-delivered {
    background: #ddf5e6;

    color: #16734b;
}


.status-sent {
    background: #e4efff;

    color: #2256a3;
}


.status-queued {
    background: #fff1c7;

    color: #8a6800;
}


.status-failed {
    background: #fde1e1;

    color: #a61b1b;
}


/* =====================================================
   CLASS TABLE
===================================================== */

.table-wrapper {
    overflow-x: auto;
}


table {
    width: 100%;

    border-collapse: collapse;
}


thead {
    background: #071a35;

    color: white;
}


th {
    padding: 13px 15px;

    text-align: left;

    font-size: 11px;

    font-weight: bold;

    white-space: nowrap;
}


td {
    padding: 13px 15px;

    border-bottom: 1px solid #edf1f5;

    font-size: 12px;

    color: #475467;
}


tbody tr:hover {
    background: #fffdf4;
}


.class-name {
    font-weight: bold;

    color: #071a35;
}


.level-badge {
    display: inline-block;

    padding: 5px 8px;

    border-radius: 15px;

    font-size: 9px;

    font-weight: bold;

    background: #f7f0d5;

    color: #8a6800;
}


/* =====================================================
   CONTACT SUMMARY
===================================================== */

.contact-list {
    padding: 8px 0;
}


.contact-row {
    padding: 13px 20px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    border-bottom: 1px solid #edf1f5;
}


.contact-row:last-child {
    border-bottom: none;
}


.contact-type {
    display: flex;

    align-items: center;

    gap: 10px;
}


.contact-dot {
    width: 10px;
    height: 10px;

    border-radius: 50%;

    background: #d4af37;
}


.contact-type strong {
    font-size: 13px;

    color: #172b4d;
}


.contact-count {
    font-size: 16px;

    font-weight: bold;

    color: #071a35;
}


/* =====================================================
   INFORMATION CARD
===================================================== */

.info-card {
    background: linear-gradient(
        135deg,
        #fffdf4,
        #ffffff
    );

    border: 1px solid #eadb9b;

    border-radius: 13px;

    padding: 20px;

    margin-bottom: 24px;
}


.info-card h3 {
    color: #071a35;

    font-size: 16px;

    margin-bottom: 9px;
}


.info-card p {
    color: #667085;

    font-size: 13px;

    line-height: 1.7;
}


.info-highlight {
    margin-top: 13px;

    display: inline-block;

    background: #d4af37;

    color: #071a35;

    padding: 7px 12px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


/* =====================================================
   EMPTY
===================================================== */

.empty {
    padding: 25px;

    text-align: center;

    color: #8a96a3;

    font-size: 13px;
}


/* =====================================================
   FOOTER
===================================================== */

.footer {
    text-align: center;

    padding: 25px;

    color: #7b8794;

    font-size: 11px;
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1150px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .two-column {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 850px) {

    .sidebar {
        position: relative;

        width: 100%;

        height: auto;
    }

    .main {
        margin-left: 0;
    }

    .level-summary {
        grid-template-columns: 1fr;
    }

    .content {
        padding: 20px;
    }

}


@media (max-width: 600px) {

    .stats {
        grid-template-columns: 1fr;
    }

    .topbar {
        padding: 15px 20px;
    }

    .profile-text {
        display: none;
    }

}

</style>

</head>


<body>


<!-- =====================================================
     SIDEBAR
===================================================== -->

<div class="sidebar">


    <div class="logo-area">

        <div class="logo">
            PM
        </div>


        <h2>
            Precious Moments
        </h2>


        <p>
            School Communication<br>
            Notification System
        </p>


        <div class="role-badge">
            HEAD TEACHER
        </div>

    </div>


    <div class="nav">


        <div class="nav-title">
            Monitoring
        </div>


        <a href="headteacher_dashboard.php" class="active">

            <span class="nav-icon">
                🏠
            </span>

            Dashboard

        </a>


        <a href="#school-overview">

            <span class="nav-icon">
                🏫
            </span>

            School Overview

        </a>


        <a href="#announcements">

            <span class="nav-icon">
                📢
            </span>

            Announcements

        </a>


        <a href="#communication">

            <span class="nav-icon">
                💬
            </span>

            Communication

        </a>


        <a href="#classes">

            <span class="nav-icon">
                📚
            </span>

            Classes

        </a>


        <div class="logout-section">

            <a href="logout.php">

                <span class="nav-icon">
                    🚪
                </span>

                Logout

            </a>

        </div>


    </div>

</div>



<!-- =====================================================
     MAIN
===================================================== -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">


        <div class="page-title">

            <h1>
                Head Teacher Dashboard
            </h1>

            <p>
                School monitoring and communication overview
            </p>

        </div>


        <div class="profile">


            <div class="profile-circle">

                <?php

                echo strtoupper(
                    substr($headTeacherName, 0, 1)
                );

                ?>

            </div>


            <div class="profile-text">

                <strong>
                    <?php
                    echo htmlspecialchars($headTeacherName);
                    ?>
                </strong>

                <span>
                    Head Teacher
                </span>

            </div>


        </div>


    </div>



    <!-- CONTENT -->

    <div class="content">


        <!-- =================================================
             WELCOME
        ================================================= -->

        <div class="welcome">

            <h2>

                Welcome,
                <?php
                echo htmlspecialchars($headTeacherName);
                ?>
                👋

            </h2>


            <p>

                Welcome to the Head Teacher monitoring dashboard
                of <strong>Precious Moments Schools</strong>.
                This dashboard provides an overview of classes,
                school contacts, announcements and communication
                activities across the school.

            </p>

        </div>



        <!-- =================================================
             MAIN STATISTICS
        ================================================= -->

        <div class="stats">


            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalClasses; ?>
                        </div>

                        <div class="stat-label">
                            Total Classes
                        </div>

                    </div>


                    <div class="stat-icon">
                        🏫
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalCapacity; ?>
                        </div>

                        <div class="stat-label">
                            Total Class Capacity
                        </div>

                    </div>


                    <div class="stat-icon">
                        👨‍🎓
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalContacts; ?>
                        </div>

                        <div class="stat-label">
                            School Contacts
                        </div>

                    </div>


                    <div class="stat-icon">
                        👥
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $activeAnnouncements; ?>
                        </div>

                        <div class="stat-label">
                            Active Announcements
                        </div>

                    </div>


                    <div class="stat-icon">
                        📢
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalMessages; ?>
                        </div>

                        <div class="stat-label">
                            Communication Messages
                        </div>

                    </div>


                    <div class="stat-icon">
                        💬
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $deliveredMessages; ?>
                        </div>

                        <div class="stat-label">
                            Delivered Messages
                        </div>

                    </div>


                    <div class="stat-icon">
                        ✓
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalCampaigns; ?>
                        </div>

                        <div class="stat-label">
                            Communication Campaigns
                        </div>

                    </div>


                    <div class="stat-icon">
                        📣
                    </div>

                </div>

            </div>



            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">
                            <?php echo $totalAlerts; ?>
                        </div>

                        <div class="stat-label">
                            Emergency Alerts Recorded
                        </div>

                    </div>


                    <div class="stat-icon">
                        🚨
                    </div>

                </div>

            </div>


        </div>



        <!-- =================================================
             SCHOOL LEVELS
        ================================================= -->

        <div id="school-overview" class="level-summary">


            <div class="level-card">

                <div class="level-top">

                    <div class="level-name">
                        Nursery Section
                    </div>

                    <div class="level-icon">
                        🧸
                    </div>

                </div>

                <div class="level-number">
                    <?php echo $nurseryClasses; ?>
                </div>

                <div class="level-description">
                    Nursery classes
                </div>

            </div>



            <div class="level-card">

                <div class="level-top">

                    <div class="level-name">
                        Primary Section
                    </div>

                    <div class="level-icon">
                        📚
                    </div>

                </div>

                <div class="level-number">
                    <?php echo $primaryClasses; ?>
                </div>

                <div class="level-description">
                    Primary classes
                </div>

            </div>



            <div class="level-card">

                <div class="level-top">

                    <div class="level-name">
                        Secondary Section
                    </div>

                    <div class="level-icon">
                        🎓
                    </div>

                </div>

                <div class="level-number">
                    <?php echo $secondaryClasses; ?>
                </div>

                <div class="level-description">
                    Secondary classes
                </div>

            </div>


        </div>



        <!-- =================================================
             ANNOUNCEMENTS + COMMUNICATION
        ================================================= -->

        <div class="two-column">


            <!-- ANNOUNCEMENTS -->

            <div id="announcements" class="card">


                <div class="card-header">

                    <h3>
                        Recent Announcements
                    </h3>

                    <span>
                        Monitoring
                    </span>

                </div>


                <?php if (count($recentAnnouncements) > 0): ?>


                    <?php foreach ($recentAnnouncements as $announcement): ?>


                        <div class="announcement-item">


                            <div class="announcement-row">


                                <div>

                                    <div class="announcement-title">

                                        <?php

                                        echo htmlspecialchars(
                                            $announcement["title"]
                                        );

                                        ?>

                                    </div>


                                    <div class="announcement-meta">

                                        Audience:
                                        <?php

                                        echo htmlspecialchars(
                                            $announcement["audience"]
                                        );

                                        ?>

                                        &nbsp; • &nbsp;

                                        Published:
                                        <?php

                                        echo date(
                                            "d M Y",
                                            strtotime(
                                                $announcement["publish_date"]
                                            )
                                        );

                                        ?>

                                    </div>

                                </div>


                                <?php

                                $priorityClass = "priority-normal";

                                if (
                                    $announcement["priority"]
                                    === "High"
                                ) {
                                    $priorityClass = "priority-high";
                                }

                                if (
                                    $announcement["priority"]
                                    === "Urgent"
                                ) {
                                    $priorityClass = "priority-urgent";
                                }

                                ?>


                                <span class="priority <?php
                                    echo $priorityClass;
                                ?>">

                                    <?php

                                    echo htmlspecialchars(
                                        $announcement["priority"]
                                    );

                                    ?>

                                </span>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">
                        No announcements available.
                    </div>


                <?php endif; ?>


            </div>



            <!-- COMMUNICATION -->

            <div id="communication" class="card">


                <div class="card-header">

                    <h3>
                        Recent Communication
                    </h3>

                    <span>
                        Monitoring
                    </span>

                </div>


                <?php if (count($recentMessages) > 0): ?>


                    <?php foreach ($recentMessages as $message): ?>


                        <div class="message-item">


                            <div class="message-left">


                                <div class="message-icon">

                                    <?php

                                    if (
                                        $message["channel"]
                                        === "Email"
                                    ) {
                                        echo "✉️";
                                    }

                                    elseif (
                                        $message["channel"]
                                        === "App"
                                    ) {
                                        echo "📱";
                                    }

                                    else {
                                        echo "📩";
                                    }

                                    ?>

                                </div>


                                <div>


                                    <div class="message-name">

                                        <?php

                                        if (
                                            !empty(
                                                $message["full_name"]
                                            )
                                        ) {

                                            echo htmlspecialchars(
                                                $message["full_name"]
                                            );

                                        } else {

                                            echo "School Contact";

                                        }

                                        ?>

                                    </div>


                                    <div class="message-meta">

                                        <?php

                                        echo htmlspecialchars(
                                            $message["channel"]
                                        );

                                        ?>

                                        &nbsp; • &nbsp;

                                        <?php

                                        echo date(
                                            "d M Y H:i",
                                            strtotime(
                                                $message["queued_at"]
                                            )
                                        );

                                        ?>

                                    </div>


                                </div>


                            </div>


                            <?php

                            $statusClass = "status-queued";

                            if (
                                $message["status"]
                                === "Delivered"
                            ) {

                                $statusClass =
                                    "status-delivered";

                            }

                            elseif (
                                $message["status"]
                                === "Sent"
                            ) {

                                $statusClass =
                                    "status-sent";

                            }

                            elseif (
                                $message["status"]
                                === "Failed" ||
                                $message["status"]
                                === "Rejected"
                            ) {

                                $statusClass =
                                    "status-failed";

                            }

                            ?>


                            <span class="status <?php
                                echo $statusClass;
                            ?>">

                                <?php

                                echo htmlspecialchars(
                                    $message["status"]
                                );

                                ?>

                            </span>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">
                        No communication records available.
                    </div>


                <?php endif; ?>


            </div>


        </div>



        <!-- =================================================
             CONTACT SUMMARY
        ================================================= -->

        <div class="two-column">


            <div class="card">


                <div class="card-header">

                    <h3>
                        Contact Overview
                    </h3>

                    <span>
                        <?php echo $totalContacts; ?> Total
                    </span>

                </div>


                <div class="contact-list">


                    <?php if (count($contactSummary) > 0): ?>


                        <?php foreach ($contactSummary as $contact): ?>


                            <div class="contact-row">


                                <div class="contact-type">

                                    <div class="contact-dot"></div>

                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $contact["contact_type"]
                                        );

                                        ?>

                                    </strong>

                                </div>


                                <div class="contact-count">

                                    <?php

                                    echo (int)$contact["total"];

                                    ?>

                                </div>


                            </div>


                        <?php endforeach; ?>


                    <?php else: ?>


                        <div class="empty">
                            No contacts available.
                        </div>


                    <?php endif; ?>


                </div>


            </div>



            <!-- MONITORING INFORMATION -->

            <div class="info-card">


                <h3>
                    Head Teacher Monitoring
                </h3>


                <p>

                    This dashboard is designed for monitoring
                    school activities. The Head Teacher can
                    review important school information and
                    communication statistics without managing
                    system users or sending communication directly.

                </p>


                <span class="info-highlight">

                    MONITORING ACCESS

                </span>


            </div>


        </div>



        <!-- =================================================
             CLASS OVERVIEW
        ================================================= -->

        <div id="classes" class="card">


            <div class="card-header">

                <h3>
                    School Class Overview
                </h3>

                <span>
                    <?php echo $totalClasses; ?> Classes
                </span>

            </div>


            <div class="table-wrapper">


                <?php if (count($classOverview) > 0): ?>


                    <table>


                        <thead>

                            <tr>

                                <th>
                                    Class
                                </th>

                                <th>
                                    Stream
                                </th>

                                <th>
                                    School Level
                                </th>

                                <th>
                                    Class Teacher
                                </th>

                                <th>
                                    Capacity
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php foreach ($classOverview as $class): ?>


                                <tr>


                                    <td>

                                        <span class="class-name">

                                            <?php

                                            echo htmlspecialchars(
                                                $class["class_name"]
                                            );

                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $class["stream"] ?? "-"
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <span class="level-badge">

                                            <?php

                                            echo htmlspecialchars(
                                                $class["school_level"]
                                            );

                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $class["class_teacher"]
                                            ?? "-"
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo (int)$class["capacity"];

                                        ?>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        </tbody>


                    </table>


                <?php else: ?>


                    <div class="empty">

                        No class information available.

                    </div>


                <?php endif; ?>


            </div>


        </div>


    </div>



    <!-- =================================================
         FOOTER
    ================================================= -->

    <div class="footer">

        © <?php echo date("Y"); ?>

        Precious Moments Schools

        —

        School Communication Notification System

    </div>


</div>


</body>

</html>
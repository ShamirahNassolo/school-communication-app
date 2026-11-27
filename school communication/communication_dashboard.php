<?php

session_start();
require_once "database.php";

/* =====================================================
   COMMUNICATION OFFICER ACCESS
===================================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "Communication Officer") {
    die("Access denied. Communication Officer access required.");
}

$officerName = $_SESSION["full_name"] ?? "Communication Officer";


/* =====================================================
   DASHBOARD DATA
===================================================== */

try {

    /* TOTAL MESSAGES */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
    ");

    $totalMessages = (int)$stmt->fetchColumn();


    /* DELIVERED MESSAGES */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'Delivered'
    ");

    $deliveredMessages = (int)$stmt->fetchColumn();


    /* QUEUED MESSAGES */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'Queued'
    ");

    $queuedMessages = (int)$stmt->fetchColumn();


    /* FAILED MESSAGES */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status IN ('Failed', 'Rejected')
    ");

    $failedMessages = (int)$stmt->fetchColumn();


    /* TOTAL CAMPAIGNS */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM campaigns
    ");

    $totalCampaigns = (int)$stmt->fetchColumn();


    /* SCHEDULED CAMPAIGNS */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM campaigns
        WHERE status = 'Scheduled'
    ");

    $scheduledCampaigns = (int)$stmt->fetchColumn();


    /* ACTIVE ANNOUNCEMENTS */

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


    /* TOTAL ANNOUNCEMENTS */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM announcements
    ");

    $totalAnnouncements = (int)$stmt->fetchColumn();


    /* TOTAL EMERGENCY ALERTS */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM emergency_alerts
    ");

    $totalAlerts = (int)$stmt->fetchColumn();


    /* ACTIVE EMERGENCY ALERTS */

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM emergency_alerts
        WHERE is_resolved = 0
    ");

    $activeAlerts = (int)$stmt->fetchColumn();


    /* =================================================
       RECENT ANNOUNCEMENTS
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            announcement_id,
            title,
            audience,
            priority,
            publish_date,
            expiry_date
        FROM announcements
        ORDER BY announcement_id DESC
        LIMIT 6
    ");

    $recentAnnouncements = $stmt->fetchAll();


    /* =================================================
       RECENT MESSAGES
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            m.message_id,
            m.channel,
            m.recipient_address,
            m.status,
            m.queued_at,
            c.full_name
        FROM messages m
        LEFT JOIN contacts c
            ON m.contact_id = c.contact_id
        ORDER BY m.message_id DESC
        LIMIT 6
    ");

    $recentMessages = $stmt->fetchAll();


    /* =================================================
       RECENT CAMPAIGNS
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            campaign_id,
            campaign_name,
            channel,
            scheduled_time,
            status,
            total_recipients
        FROM campaigns
        ORDER BY campaign_id DESC
        LIMIT 6
    ");

    $recentCampaigns = $stmt->fetchAll();


    /* =================================================
       RECENT EMERGENCY ALERTS
    ================================================= */

    $stmt = $pdo->query("
        SELECT
            alert_id,
            alert_type,
            message,
            issued_at,
            recipients_count,
            is_resolved
        FROM emergency_alerts
        ORDER BY alert_id DESC
        LIMIT 5
    ");

    $recentAlerts = $stmt->fetchAll();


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
Communication Officer Dashboard | Precious Moments Schools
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

    width: 230px;
    height: 230px;

    right: -75px;
    top: -85px;

    border-radius: 50%;

    background: rgba(212,175,55,0.22);
}


.welcome:before {
    content: "";

    position: absolute;

    width: 110px;
    height: 110px;

    right: 120px;
    bottom: -70px;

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

    max-width: 750px;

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
   QUICK ACTIONS
===================================================== */

.quick-actions {
    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 28px;
}


.quick-action {
    background: white;

    border: 1px solid #e0e7ef;

    border-radius: 12px;

    padding: 17px;

    text-decoration: none;

    display: flex;

    align-items: center;

    gap: 13px;

    color: #071a35;

    transition: 0.2s;

    box-shadow: 0 3px 10px rgba(0,0,0,0.03);
}


.quick-action:hover {
    border-color: #d4af37;

    background: #fffdf4;

    transform: translateY(-2px);
}


.quick-icon {
    width: 42px;
    height: 42px;

    border-radius: 9px;

    background: #f7f0d5;

    color: #9a7700;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 18px;
}


.quick-action strong {
    display: block;

    font-size: 13px;
}


.quick-action span {
    display: block;

    margin-top: 4px;

    font-size: 10px;

    color: #667085;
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
   LIST ITEMS
===================================================== */

.list-item {
    padding: 15px 20px;

    border-bottom: 1px solid #edf1f5;
}


.list-item:last-child {
    border-bottom: none;
}


.item-row {
    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 12px;
}


.item-title {
    font-weight: bold;

    font-size: 13px;

    color: #172b4d;
}


.item-meta {
    margin-top: 5px;

    color: #7b8794;

    font-size: 11px;
}


/* =====================================================
   BADGES
===================================================== */

.badge {
    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 9px;

    font-weight: bold;

    white-space: nowrap;
}


.badge-normal {
    background: #edf1f5;

    color: #475467;
}


.badge-high {
    background: #fff1c7;

    color: #8a6800;
}


.badge-urgent {
    background: #fde1e1;

    color: #a61b1b;
}


.badge-delivered {
    background: #ddf5e6;

    color: #16734b;
}


.badge-sent {
    background: #e4efff;

    color: #2256a3;
}


.badge-queued {
    background: #fff1c7;

    color: #8a6800;
}


.badge-failed {
    background: #fde1e1;

    color: #a61b1b;
}


/* =====================================================
   CAMPAIGNS
===================================================== */

.campaign-item {
    padding: 15px 20px;

    border-bottom: 1px solid #edf1f5;
}


.campaign-item:last-child {
    border-bottom: none;
}


.campaign-top {
    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 10px;
}


.campaign-name {
    font-size: 13px;

    font-weight: bold;

    color: #172b4d;
}


.campaign-info {
    margin-top: 6px;

    color: #7b8794;

    font-size: 11px;
}


/* =====================================================
   ALERTS
===================================================== */

.alert-item {
    margin: 15px 20px;

    padding: 15px;

    border-radius: 10px;

    background: #fff8e1;

    border-left: 5px solid #d4af37;
}


.alert-item.resolved {
    background: #eef8f2;

    border-left-color: #2e8b57;
}


.alert-title {
    font-weight: bold;

    color: #071a35;

    font-size: 13px;
}


.alert-message {
    margin-top: 7px;

    color: #667085;

    font-size: 11px;

    line-height: 1.5;
}


.alert-meta {
    margin-top: 8px;

    color: #7b8794;

    font-size: 10px;
}


/* =====================================================
   EMPTY
===================================================== */

.empty {
    padding: 25px;

    text-align: center;

    color: #8a96a3;

    font-size: 12px;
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

    .quick-actions {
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

    .content {
        padding: 20px;
    }

}


@media (max-width: 600px) {

    .stats {
        grid-template-columns: 1fr;
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }

    .profile-text {
        display: none;
    }

    .topbar {
        padding: 15px 20px;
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
            COMMUNICATION OFFICER
        </div>


    </div>



    <div class="nav">


        <div class="nav-title">
            Communication Management
        </div>


        <!-- DASHBOARD -->

        <a href="communication_dashboard.php" class="active">

            <span class="nav-icon">
                🏠
            </span>

            Dashboard

        </a>


        <!-- ANNOUNCEMENTS -->

        <a href="announcements.php">

            <span class="nav-icon">
                📢
            </span>

            Announcements

        </a>


        <!-- MESSAGES -->

        <a href="messages.php">

            <span class="nav-icon">
                💬
            </span>

            Messages

        </a>


        <!-- CAMPAIGNS -->

        <a href="campaigns.php">

            <span class="nav-icon">
                📣
            </span>

            Campaigns

        </a>


        <!-- EMERGENCY ALERTS -->

        <a href="emergency_alerts.php">

            <span class="nav-icon">
                🚨
            </span>

            Emergency Alerts

        </a>


        <!-- LOGOUT -->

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


    <!-- =================================================
         TOP BAR
    ================================================= -->

    <div class="topbar">


        <div class="page-title">

            <h1>
                Communication Officer Dashboard
            </h1>

            <p>
                School communication management and monitoring
            </p>

        </div>


        <div class="profile">


            <div class="profile-circle">

                <?php

                echo strtoupper(
                    substr($officerName, 0, 1)
                );

                ?>

            </div>


            <div class="profile-text">

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $officerName
                    );

                    ?>

                </strong>

                <span>
                    Communication Officer
                </span>

            </div>


        </div>


    </div>



    <!-- =================================================
         CONTENT
    ================================================= -->

    <div class="content">


        <!-- =================================================
             WELCOME
        ================================================= -->

        <div class="welcome">


            <h2>

                Welcome,
                <?php

                echo htmlspecialchars(
                    $officerName
                );

                ?>

                👋

            </h2>


            <p>

                This is the communication management centre
                for <strong>Precious Moments Schools</strong>.
                From here, you can manage announcements,
                messages, communication campaigns and
                emergency alerts.

            </p>


        </div>



        <!-- =================================================
             STATISTICS
        ================================================= -->

        <div class="stats">


            <!-- ACTIVE ANNOUNCEMENTS -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $activeAnnouncements;
                            ?>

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



            <!-- TOTAL MESSAGES -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $totalMessages;
                            ?>

                        </div>

                        <div class="stat-label">
                            Total Messages
                        </div>

                    </div>


                    <div class="stat-icon">
                        💬
                    </div>

                </div>

            </div>



            <!-- DELIVERED MESSAGES -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $deliveredMessages;
                            ?>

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



            <!-- QUEUED MESSAGES -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $queuedMessages;
                            ?>

                        </div>

                        <div class="stat-label">
                            Queued Messages
                        </div>

                    </div>


                    <div class="stat-icon">
                        ⏳
                    </div>

                </div>

            </div>



            <!-- CAMPAIGNS -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $totalCampaigns;
                            ?>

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



            <!-- SCHEDULED CAMPAIGNS -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $scheduledCampaigns;
                            ?>

                        </div>

                        <div class="stat-label">
                            Scheduled Campaigns
                        </div>

                    </div>


                    <div class="stat-icon">
                        📅
                    </div>

                </div>

            </div>



            <!-- EMERGENCY ALERTS -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $activeAlerts;
                            ?>

                        </div>

                        <div class="stat-label">
                            Active Emergency Alerts
                        </div>

                    </div>


                    <div class="stat-icon">
                        🚨
                    </div>

                </div>

            </div>



            <!-- FAILED MESSAGES -->

            <div class="stat-card">

                <div class="stat-top">

                    <div>

                        <div class="stat-number">

                            <?php
                            echo $failedMessages;
                            ?>

                        </div>

                        <div class="stat-label">
                            Failed Messages
                        </div>

                    </div>


                    <div class="stat-icon">
                        ⚠
                    </div>

                </div>

            </div>


        </div>



        <!-- =================================================
             QUICK ACTIONS
        ================================================= -->

        <div class="quick-actions">


            <!-- ANNOUNCEMENTS -->

            <a
                href="announcements.php"
                class="quick-action"
            >

                <div class="quick-icon">
                    📢
                </div>

                <div>

                    <strong>
                        Announcements
                    </strong>

                    <span>
                        Create and manage announcements
                    </span>

                </div>

            </a>



            <!-- MESSAGES -->

            <a
                href="messages.php"
                class="quick-action"
            >

                <div class="quick-icon">
                    💬
                </div>

                <div>

                    <strong>
                        Messages
                    </strong>

                    <span>
                        Manage school messages
                    </span>

                </div>

            </a>



            <!-- CAMPAIGNS -->

            <a
                href="campaigns.php"
                class="quick-action"
            >

                <div class="quick-icon">
                    📣
                </div>

                <div>

                    <strong>
                        Campaigns
                    </strong>

                    <span>
                        Manage communication campaigns
                    </span>

                </div>

            </a>



            <!-- EMERGENCY -->

            <a
                href="emergency_alerts.php"
                class="quick-action"
            >

                <div class="quick-icon">
                    🚨
                </div>

                <div>

                    <strong>
                        Emergency Alerts
                    </strong>

                    <span>
                        Manage urgent school alerts
                    </span>

                </div>

            </a>


        </div>



        <!-- =================================================
             ANNOUNCEMENTS + MESSAGES
        ================================================= -->

        <div class="two-column">


            <!-- RECENT ANNOUNCEMENTS -->

            <div class="card">


                <div class="card-header">

                    <h3>
                        Recent Announcements
                    </h3>

                    <span>

                        <?php
                        echo $totalAnnouncements;
                        ?>

                        Total

                    </span>

                </div>


                <?php if (
                    count($recentAnnouncements) > 0
                ): ?>


                    <?php foreach (
                        $recentAnnouncements
                        as $announcement
                    ): ?>


                        <div class="list-item">


                            <div class="item-row">


                                <div>


                                    <div class="item-title">

                                        <?php

                                        echo htmlspecialchars(
                                            $announcement["title"]
                                        );

                                        ?>

                                    </div>


                                    <div class="item-meta">

                                        <?php

                                        echo htmlspecialchars(
                                            $announcement["audience"]
                                        );

                                        ?>

                                        &nbsp; • &nbsp;

                                        <?php

                                        echo date(
                                            "d M Y",
                                            strtotime(
                                                $announcement[
                                                    "publish_date"
                                                ]
                                            )
                                        );

                                        ?>

                                    </div>


                                </div>


                                <?php

                                $priorityClass =
                                    "badge-normal";

                                if (
                                    $announcement["priority"]
                                    === "High"
                                ) {

                                    $priorityClass =
                                        "badge-high";

                                }

                                elseif (
                                    $announcement["priority"]
                                    === "Urgent"
                                ) {

                                    $priorityClass =
                                        "badge-urgent";

                                }

                                ?>


                                <span class="badge <?php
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



            <!-- RECENT MESSAGES -->

            <div class="card">


                <div class="card-header">

                    <h3>
                        Recent Messages
                    </h3>

                    <span>
                        Communication
                    </span>

                </div>


                <?php if (
                    count($recentMessages) > 0
                ): ?>


                    <?php foreach (
                        $recentMessages
                        as $message
                    ): ?>


                        <div class="list-item">


                            <div class="item-row">


                                <div>


                                    <div class="item-title">

                                        <?php

                                        if (
                                            !empty(
                                                $message[
                                                    "full_name"
                                                ]
                                            )
                                        ) {

                                            echo htmlspecialchars(
                                                $message[
                                                    "full_name"
                                                ]
                                            );

                                        }

                                        else {

                                            echo htmlspecialchars(
                                                $message[
                                                    "recipient_address"
                                                ]
                                            );

                                        }

                                        ?>

                                    </div>


                                    <div class="item-meta">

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
                                                $message[
                                                    "queued_at"
                                                ]
                                            )
                                        );

                                        ?>

                                    </div>


                                </div>


                                <?php

                                $statusClass =
                                    "badge-queued";

                                if (
                                    $message["status"]
                                    === "Delivered"
                                ) {

                                    $statusClass =
                                        "badge-delivered";

                                }

                                elseif (
                                    $message["status"]
                                    === "Sent"
                                ) {

                                    $statusClass =
                                        "badge-sent";

                                }

                                elseif (
                                    $message["status"]
                                    === "Failed" ||
                                    $message["status"]
                                    === "Rejected"
                                ) {

                                    $statusClass =
                                        "badge-failed";

                                }

                                ?>


                                <span class="badge <?php
                                    echo $statusClass;
                                ?>">

                                    <?php

                                    echo htmlspecialchars(
                                        $message["status"]
                                    );

                                    ?>

                                </span>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">

                        No messages available.

                    </div>


                <?php endif; ?>


            </div>


        </div>



        <!-- =================================================
             CAMPAIGNS + EMERGENCY ALERTS
        ================================================= -->

        <div class="two-column">


            <!-- CAMPAIGNS -->

            <div class="card">


                <div class="card-header">

                    <h3>
                        Recent Campaigns
                    </h3>

                    <span>

                        <?php
                        echo $totalCampaigns;
                        ?>

                        Total

                    </span>

                </div>


                <?php if (
                    count($recentCampaigns) > 0
                ): ?>


                    <?php foreach (
                        $recentCampaigns
                        as $campaign
                    ): ?>


                        <div class="campaign-item">


                            <div class="campaign-top">


                                <div class="campaign-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $campaign[
                                            "campaign_name"
                                        ]
                                    );

                                    ?>

                                </div>


                                <?php

                                $campaignStatusClass =
                                    "badge-normal";

                                if (
                                    $campaign["status"]
                                    === "Scheduled"
                                ) {

                                    $campaignStatusClass =
                                        "badge-high";

                                }

                                elseif (
                                    $campaign["status"]
                                    === "Completed"
                                ) {

                                    $campaignStatusClass =
                                        "badge-delivered";

                                }

                                ?>


                                <span class="badge <?php
                                    echo $campaignStatusClass;
                                ?>">

                                    <?php

                                    echo htmlspecialchars(
                                        $campaign["status"]
                                    );

                                    ?>

                                </span>


                            </div>


                            <div class="campaign-info">

                                Channel:

                                <?php

                                echo htmlspecialchars(
                                    $campaign["channel"]
                                );

                                ?>

                                &nbsp; • &nbsp;

                                Recipients:

                                <?php

                                echo (int)
                                    $campaign[
                                        "total_recipients"
                                    ];

                                ?>


                                <?php if (
                                    !empty(
                                        $campaign[
                                            "scheduled_time"
                                        ]
                                    )
                                ): ?>


                                    &nbsp; • &nbsp;

                                    Scheduled:

                                    <?php

                                    echo date(
                                        "d M Y H:i",
                                        strtotime(
                                            $campaign[
                                                "scheduled_time"
                                            ]
                                        )
                                    );

                                    ?>


                                <?php endif; ?>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">

                        No campaigns available.

                    </div>


                <?php endif; ?>


            </div>



            <!-- EMERGENCY ALERTS -->

            <div class="card">


                <div class="card-header">

                    <h3>
                        Emergency Communication
                    </h3>

                    <span>

                        <?php
                        echo $activeAlerts;
                        ?>

                        Active

                    </span>

                </div>


                <?php if (
                    count($recentAlerts) > 0
                ): ?>


                    <?php foreach (
                        $recentAlerts
                        as $alert
                    ): ?>


                        <div class="alert-item <?php

                            echo $alert["is_resolved"]
                                ? "resolved"
                                : "";

                        ?>">


                            <div class="item-row">


                                <div>


                                    <div class="alert-title">

                                        🚨

                                        <?php

                                        echo htmlspecialchars(
                                            $alert[
                                                "alert_type"
                                            ]
                                        );

                                        ?>

                                    </div>


                                    <div class="alert-message">

                                        <?php

                                        echo htmlspecialchars(
                                            $alert["message"]
                                        );

                                        ?>

                                    </div>


                                    <div class="alert-meta">

                                        Issued:

                                        <?php

                                        echo date(
                                            "d M Y H:i",
                                            strtotime(
                                                $alert[
                                                    "issued_at"
                                                ]
                                            )
                                        );

                                        ?>

                                        &nbsp; • &nbsp;

                                        Recipients:

                                        <?php

                                        echo (int)
                                            $alert[
                                                "recipients_count"
                                            ];

                                        ?>

                                    </div>


                                </div>


                                <div>


                                    <?php if (
                                        $alert["is_resolved"]
                                    ): ?>


                                        <span class="badge badge-delivered">

                                            Resolved

                                        </span>


                                    <?php else: ?>


                                        <span class="badge badge-urgent">

                                            Active

                                        </span>


                                    <?php endif; ?>


                                </div>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">

                        No emergency alerts recorded.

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
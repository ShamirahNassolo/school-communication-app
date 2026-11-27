<?php

session_start();
require_once "database.php";

/* =========================
   ACCESS CONTROL
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "Bursar") {
    die("Access denied. Bursar access required.");
}


/* =========================
   LOGGED-IN USER
========================= */

$fullName = $_SESSION["full_name"] ?? "Bursar";


/* =========================
   FINANCIAL STATISTICS
========================= */

// Total SMS credits purchased
$stmt = $pdo->query("
    SELECT COALESCE(SUM(units_purchased), 0)
    FROM sms_credits
");

$totalCreditsPurchased = $stmt->fetchColumn();


// Remaining SMS credits
$stmt = $pdo->query("
    SELECT COALESCE(SUM(units_remaining), 0)
    FROM sms_credits
");

$totalCreditsRemaining = $stmt->fetchColumn();


// Total amount paid for SMS credits
$stmt = $pdo->query("
    SELECT COALESCE(SUM(amount_paid), 0)
    FROM sms_credits
");

$totalSmsCost = $stmt->fetchColumn();


/* =========================
   MESSAGE STATISTICS
========================= */

// Total messages
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM messages
");

$totalMessages = $stmt->fetchColumn();


// Delivered messages
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM messages
    WHERE status = 'Delivered'
");

$deliveredMessages = $stmt->fetchColumn();


// Failed messages
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM messages
    WHERE status = 'Failed'
");

$failedMessages = $stmt->fetchColumn();


// Queued messages
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM messages
    WHERE status = 'Queued'
");

$queuedMessages = $stmt->fetchColumn();


/* =========================
   CAMPAIGN STATISTICS
========================= */

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM campaigns
");

$totalCampaigns = $stmt->fetchColumn();


$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM campaigns
    WHERE status = 'Scheduled'
");

$scheduledCampaigns = $stmt->fetchColumn();


/* =========================
   SMS CREDIT HISTORY
========================= */

$stmt = $pdo->query("
    SELECT
        credit_id,
        provider,
        units_purchased,
        amount_paid,
        purchase_date,
        units_remaining
    FROM sms_credits
    ORDER BY purchase_date DESC
    LIMIT 6
");

$smsCredits = $stmt->fetchAll();


/* =========================
   RECENT COMMUNICATION
========================= */

$stmt = $pdo->query("
    SELECT
        message_id,
        channel,
        recipient_address,
        status,
        cost,
        sent_at
    FROM messages
    ORDER BY message_id DESC
    LIMIT 8
");

$recentMessages = $stmt->fetchAll();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
Bursar Dashboard | Precious Moments Schools
</title>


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

    background: #eef3f8;

    color: #172033;
}


/* =========================
   SIDEBAR
========================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 250px;

    height: 100vh;

    background: #071a33;

    color: white;

    padding: 25px 16px;

    overflow-y: auto;
}


/* LOGO */

.logo-area {

    text-align: center;

    padding-bottom: 24px;

    border-bottom:
        1px solid rgba(255,255,255,0.12);
}

.logo {

    width: 72px;
    height: 72px;

    margin: auto;

    border-radius: 50%;

    background: #d4af37;

    color: #071a33;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 28px;

    font-weight: bold;

    border: 4px solid #f3d36a;
}

.logo-area h2 {

    margin-top: 12px;

    font-size: 19px;
}

.logo-area p {

    margin-top: 5px;

    font-size: 11px;

    color: #cbd5e1;

    line-height: 1.4;
}


/* NAVIGATION */

.nav-title {

    font-size: 11px;

    text-transform: uppercase;

    color: #d4af37;

    margin:
        25px 10px 10px;

    letter-spacing: 1px;
}


.nav-item {

    display: flex;

    align-items: center;

    text-decoration: none;

    color: #dbe5f1;

    padding: 12px 14px;

    margin-bottom: 6px;

    border-radius: 9px;

    font-size: 14px;

    transition: 0.2s;
}


.nav-item:hover {

    background:
        rgba(212,175,55,0.15);

    color: white;
}


.nav-item.active {

    background: #d4af37;

    color: #071a33;

    font-weight: bold;
}


.nav-icon {

    width: 27px;

    font-size: 17px;
}


/* LOGOUT */

.logout {

    margin-top: 25px;

    background:
        rgba(220,53,69,0.12);

    color: #ffb4bc;
}


.logout:hover {

    background: #dc3545;

    color: white;
}


/* =========================
   MAIN
========================= */

.main {

    margin-left: 250px;

    padding: 28px;
}


/* =========================
   TOP BAR
========================= */

.topbar {

    background: white;

    padding: 20px 25px;

    border-radius: 14px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;

    border-left:
        6px solid #d4af37;

    box-shadow:
        0 5px 18px rgba(0,0,0,0.06);
}


.topbar h1 {

    font-size: 24px;

    color: #071a33;
}


.topbar p {

    margin-top: 6px;

    color: #64748b;

    font-size: 14px;
}


.user-box {

    text-align: right;
}


.user-box strong {

    display: block;

    color: #071a33;
}


.role {

    color: #a27c00;

    font-size: 12px;

    font-weight: bold;
}


/* =========================
   WELCOME
========================= */

.welcome {

    background:
        linear-gradient(
            135deg,
            #071a33,
            #12345b
        );

    color: white;

    border-radius: 16px;

    padding: 25px;

    margin-bottom: 25px;

    position: relative;

    overflow: hidden;
}


.welcome::after {

    content: "";

    position: absolute;

    width: 190px;

    height: 190px;

    border-radius: 50%;

    background:
        rgba(212,175,55,0.15);

    right: -50px;

    top: -75px;
}


.welcome h2 {

    color: #f3d36a;

    margin-bottom: 8px;

    font-size: 22px;
}


.welcome p {

    color: #dce7f3;

    font-size: 14px;

    max-width: 800px;

    line-height: 1.6;
}


/* =========================
   STATS
========================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 30px;
}


.stat-card {

    background: white;

    padding: 20px;

    border-radius: 14px;

    box-shadow:
        0 5px 18px rgba(0,0,0,0.06);

    border-top:
        4px solid #d4af37;
}


.stat-icon {

    width: 43px;

    height: 43px;

    background: #fff7d6;

    color: #9a7500;

    border-radius: 10px;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 20px;

    margin-bottom: 14px;
}


.stat-card h3 {

    font-size: 24px;

    color: #071a33;

    margin-bottom: 5px;
}


.stat-card p {

    color: #64748b;

    font-size: 13px;
}


/* =========================
   SECTION TITLE
========================= */

.section-title {

    margin-bottom: 15px;

    color: #071a33;

    font-size: 19px;
}


/* =========================
   QUICK ACTIONS
========================= */

.quick-actions {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 18px;

    margin-bottom: 30px;
}


.action {

    background: white;

    text-decoration: none;

    padding: 20px;

    border-radius: 13px;

    border:
        1px solid #e1e8f0;

    color: #071a33;

    transition: 0.2s;
}


.action:hover {

    transform:
        translateY(-3px);

    border-color:
        #d4af37;

    box-shadow:
        0 7px 20px rgba(0,0,0,0.08);
}


.action-icon {

    width: 45px;

    height: 45px;

    border-radius: 10px;

    background: #fff5c7;

    color: #9a7500;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 21px;

    margin-bottom: 12px;
}


.action h3 {

    font-size: 16px;

    margin-bottom: 6px;
}


.action p {

    font-size: 12px;

    color: #64748b;

    line-height: 1.5;
}


/* =========================
   FINANCIAL SUMMARY
========================= */

.financial-box {

    background:
        linear-gradient(
            135deg,
            #fff8dc,
            #ffffff
        );

    border:
        1px solid #ead48a;

    border-radius: 14px;

    padding: 22px;

    margin-bottom: 25px;
}


.financial-box h2 {

    font-size: 18px;

    color: #071a33;

    margin-bottom: 18px;
}


.financial-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 16px;
}


.finance-item {

    background: white;

    padding: 16px;

    border-radius: 10px;

    border:
        1px solid #eee2ad;
}


.finance-item p {

    color: #64748b;

    font-size: 11px;

    margin-bottom: 7px;
}


.finance-item strong {

    color: #071a33;

    font-size: 20px;
}


/* =========================
   PANELS
========================= */

.two-column {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 20px;

    margin-bottom: 25px;
}


.panel {

    background: white;

    border-radius: 14px;

    box-shadow:
        0 5px 18px rgba(0,0,0,0.06);

    overflow: hidden;
}


.panel-header {

    padding: 17px 20px;

    border-bottom:
        1px solid #e5eaf0;

    display: flex;

    justify-content: space-between;

    align-items: center;
}


.panel-header h2 {

    font-size: 16px;

    color: #071a33;
}


.panel-header span {

    font-size: 11px;

    color: #a27c00;

    font-weight: bold;
}


.panel-body {

    padding:
        5px 20px 15px;
}


/* =========================
   SMS CREDIT HISTORY
========================= */

.credit-item {

    padding: 15px 0;

    border-bottom:
        1px solid #edf1f5;
}


.credit-item:last-child {

    border-bottom: none;
}


.credit-top {

    display: flex;

    justify-content: space-between;

    margin-bottom: 8px;
}


.credit-provider {

    font-size: 14px;

    font-weight: bold;

    color: #172033;
}


.credit-date {

    font-size: 11px;

    color: #64748b;
}


.credit-details {

    display: flex;

    justify-content: space-between;

    gap: 10px;

    font-size: 12px;

    color: #64748b;
}


.credit-details strong {

    color: #071a33;
}


/* =========================
   COMMUNICATION TABLE
========================= */

.table-wrapper {

    overflow-x: auto;
}


.communication-table {

    width: 100%;

    border-collapse: collapse;
}


.communication-table th {

    background: #f8fafc;

    color: #64748b;

    text-align: left;

    padding: 13px 10px;

    font-size: 11px;
}


.communication-table td {

    padding: 13px 10px;

    border-bottom:
        1px solid #edf1f5;

    font-size: 12px;
}


/* STATUS */

.status {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


.status-delivered {

    background: #dff5e7;

    color: #18713b;
}


.status-failed {

    background: #fde3e5;

    color: #a51d2d;
}


.status-queued {

    background: #fff4cd;

    color: #806000;
}


.status-sent {

    background: #e5effb;

    color: #24527a;
}


/* =========================
   INFORMATION BOX
========================= */

.info-box {

    margin-top: 25px;

    background: white;

    border-radius: 14px;

    padding: 22px;

    border-left:
        5px solid #d4af37;

    box-shadow:
        0 5px 18px rgba(0,0,0,0.06);
}


.info-box h2 {

    color: #071a33;

    font-size: 17px;

    margin-bottom: 9px;
}


.info-box p {

    color: #64748b;

    font-size: 13px;

    line-height: 1.6;
}


/* =========================
   EMPTY
========================= */

.empty {

    text-align: center;

    padding: 25px;

    color: #64748b;

    font-size: 13px;
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width:1100px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .two-column {

        grid-template-columns: 1fr;
    }

    .financial-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


@media(max-width:750px) {

    .sidebar {

        position: relative;

        width: 100%;

        height: auto;
    }

    .main {

        margin-left: 0;

        padding: 15px;
    }

    .topbar {

        flex-direction: column;

        align-items: flex-start;

        gap: 12px;
    }

    .user-box {

        text-align: left;
    }

    .stats {

        grid-template-columns: 1fr;
    }

    .quick-actions {

        grid-template-columns: 1fr;
    }

    .financial-grid {

        grid-template-columns: 1fr;
    }
}

</style>

</head>


<body>


<!-- =========================
     SIDEBAR
========================= -->

<aside class="sidebar">


    <div class="logo-area">

        <div class="logo">
            PM
        </div>

        <h2>
            Precious Moments
        </h2>

        <p>
            School Communication Notification System
        </p>

    </div>


    <div class="nav-title">
        Bursar Menu
    </div>


    <a href="bursar_dashboard.php"
       class="nav-item active">

        <span class="nav-icon">
            ⌂
        </span>

        Dashboard

    </a>


    <a href="messages.php"
       class="nav-item">

        <span class="nav-icon">
            ✉
        </span>

        Messages

    </a>


    <a href="logout.php"
       class="nav-item logout">

        <span class="nav-icon">
            ↪
        </span>

        Logout

    </a>


</aside>



<!-- =========================
     MAIN CONTENT
========================= -->

<main class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div>

            <h1>
                Bursar Dashboard
            </h1>

            <p>
                Financial and communication cost monitoring
            </p>

        </div>


        <div class="user-box">

            <strong>

                <?php

                echo htmlspecialchars(
                    $fullName
                );

                ?>

            </strong>

            <span class="role">
                BURSAR
            </span>

        </div>

    </div>



    <!-- WELCOME -->

    <section class="welcome">

        <h2>

            Welcome,
            <?php

            echo htmlspecialchars(
                $fullName
            );

            ?>
            👋

        </h2>


        <p>

            This dashboard provides financial monitoring
            for communication activities, including SMS
            credits, communication costs and message
            activity. Detailed financial management can
            be added as the system development continues.

        </p>

    </section>



    <!-- STATISTICS -->

    <section class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                💳
            </div>

            <h3>

                <?php

                echo number_format(
                    $totalCreditsPurchased
                );

                ?>

            </h3>

            <p>
                SMS Credits Purchased
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                📱
            </div>

            <h3>

                <?php

                echo number_format(
                    $totalCreditsRemaining
                );

                ?>

            </h3>

            <p>
                SMS Credits Remaining
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                💰
            </div>

            <h3>

                UGX
                <?php

                echo number_format(
                    $totalSmsCost,
                    2
                );

                ?>

            </h3>

            <p>
                Total SMS Amount Paid
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                ✉
            </div>

            <h3>

                <?php

                echo number_format(
                    $totalMessages
                );

                ?>

            </h3>

            <p>
                Total Messages
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                ✓
            </div>

            <h3>

                <?php

                echo number_format(
                    $deliveredMessages
                );

                ?>

            </h3>

            <p>
                Delivered Messages
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                ⏳
            </div>

            <h3>

                <?php

                echo number_format(
                    $queuedMessages
                );

                ?>

            </h3>

            <p>
                Queued Messages
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                ⚠
            </div>

            <h3>

                <?php

                echo number_format(
                    $failedMessages
                );

                ?>

            </h3>

            <p>
                Failed Messages
            </p>

        </div>



        <div class="stat-card">

            <div class="stat-icon">
                📋
            </div>

            <h3>

                <?php

                echo number_format(
                    $totalCampaigns
                );

                ?>

            </h3>

            <p>
                Total Campaigns
            </p>

        </div>


    </section>



    <!-- QUICK ACCESS -->

    <h2 class="section-title">
        Quick Access
    </h2>


    <section class="quick-actions">


        <a href="messages.php"
           class="action">

            <div class="action-icon">
                ✉
            </div>

            <h3>
                View Messages
            </h3>

            <p>
                Monitor communication records,
                message status and communication costs.
            </p>

        </a>


        <a href="logout.php"
           class="action">

            <div class="action-icon">
                🔐
            </div>

            <h3>
                Logout
            </h3>

            <p>
                Safely sign out of the Bursar account.
            </p>

        </a>


    </section>



    <!-- FINANCIAL SUMMARY -->

    <section class="financial-box">

        <h2>
            Communication Financial Summary
        </h2>


        <div class="financial-grid">


            <div class="finance-item">

                <p>
                    SMS Credits Purchased
                </p>

                <strong>

                    <?php

                    echo number_format(
                        $totalCreditsPurchased
                    );

                    ?>

                </strong>

            </div>



            <div class="finance-item">

                <p>
                    SMS Credits Remaining
                </p>

                <strong>

                    <?php

                    echo number_format(
                        $totalCreditsRemaining
                    );

                    ?>

                </strong>

            </div>



            <div class="finance-item">

                <p>
                    Total Amount Paid
                </p>

                <strong>

                    UGX
                    <?php

                    echo number_format(
                        $totalSmsCost,
                        2
                    );

                    ?>

                </strong>

            </div>


        </div>

    </section>



    <!-- TWO COLUMNS -->

    <section class="two-column">


        <!-- SMS CREDIT HISTORY -->

        <div class="panel">


            <div class="panel-header">

                <h2>
                    SMS Credit History
                </h2>

                <span>
                    Recent Purchases
                </span>

            </div>


            <div class="panel-body">


                <?php if (count($smsCredits) > 0): ?>


                    <?php foreach ($smsCredits as $credit): ?>


                        <div class="credit-item">


                            <div class="credit-top">


                                <span class="credit-provider">

                                    <?php

                                    echo htmlspecialchars(
                                        $credit["provider"]
                                    );

                                    ?>

                                </span>


                                <span class="credit-date">

                                    <?php

                                    echo htmlspecialchars(
                                        $credit["purchase_date"]
                                    );

                                    ?>

                                </span>


                            </div>



                            <div class="credit-details">


                                <span>

                                    Purchased:

                                    <strong>

                                        <?php

                                        echo number_format(
                                            $credit["units_purchased"]
                                        );

                                        ?>

                                    </strong>

                                </span>



                                <span>

                                    Remaining:

                                    <strong>

                                        <?php

                                        echo number_format(
                                            $credit["units_remaining"]
                                        );

                                        ?>

                                    </strong>

                                </span>



                                <span>

                                    UGX

                                    <strong>

                                        <?php

                                        echo number_format(
                                            $credit["amount_paid"],
                                            2
                                        );

                                        ?>

                                    </strong>

                                </span>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div class="empty">

                        No SMS credit purchases recorded.

                    </div>


                <?php endif; ?>


            </div>

        </div>



        <!-- MESSAGE SUMMARY -->

        <div class="panel">


            <div class="panel-header">

                <h2>
                    Communication Summary
                </h2>

                <span>
                    Current Records
                </span>

            </div>


            <div class="panel-body">


                <div class="credit-item">

                    <div class="credit-top">

                        <span class="credit-provider">
                            Total Messages
                        </span>

                        <strong>

                            <?php

                            echo number_format(
                                $totalMessages
                            );

                            ?>

                        </strong>

                    </div>

                </div>


                <div class="credit-item">

                    <div class="credit-top">

                        <span class="credit-provider">
                            Delivered
                        </span>

                        <strong>

                            <?php

                            echo number_format(
                                $deliveredMessages
                            );

                            ?>

                        </strong>

                    </div>

                </div>


                <div class="credit-item">

                    <div class="credit-top">

                        <span class="credit-provider">
                            Queued
                        </span>

                        <strong>

                            <?php

                            echo number_format(
                                $queuedMessages
                            );

                            ?>

                        </strong>

                    </div>

                </div>


                <div class="credit-item">

                    <div class="credit-top">

                        <span class="credit-provider">
                            Failed
                        </span>

                        <strong>

                            <?php

                            echo number_format(
                                $failedMessages
                            );

                            ?>

                        </strong>

                    </div>

                </div>


                <div class="credit-item">

                    <div class="credit-top">

                        <span class="credit-provider">
                            Scheduled Campaigns
                        </span>

                        <strong>

                            <?php

                            echo number_format(
                                $scheduledCampaigns
                            );

                            ?>

                        </strong>

                    </div>

                </div>


            </div>

        </div>


    </section>



    <!-- RECENT COMMUNICATION -->

    <section class="panel">


        <div class="panel-header">

            <h2>
                Recent Communication Activity
            </h2>

            <span>
                Message Records
            </span>

        </div>


        <div class="table-wrapper">


            <table class="communication-table">


                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Channel
                        </th>

                        <th>
                            Recipient
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Cost
                        </th>

                        <th>
                            Sent At
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($recentMessages) > 0): ?>


                    <?php foreach ($recentMessages as $message): ?>


                        <?php

                        $status =
                            $message["status"];

                        $statusClass =
                            "status-queued";


                        if ($status === "Delivered") {

                            $statusClass =
                                "status-delivered";

                        }

                        elseif ($status === "Failed") {

                            $statusClass =
                                "status-failed";

                        }

                        elseif ($status === "Sent") {

                            $statusClass =
                                "status-sent";

                        }

                        ?>


                        <tr>


                            <td>

                                #

                                <?php

                                echo htmlspecialchars(
                                    $message["message_id"]
                                );

                                ?>

                            </td>



                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $message["channel"]
                                );

                                ?>

                            </td>



                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $message["recipient_address"]
                                );

                                ?>

                            </td>



                            <td>

                                <span class="status
                                    <?php
                                    echo $statusClass;
                                    ?>">

                                    <?php

                                    echo htmlspecialchars(
                                        $status
                                    );

                                    ?>

                                </span>

                            </td>



                            <td>

                                UGX

                                <?php

                                echo number_format(
                                    (float)$message["cost"],
                                    2
                                );

                                ?>

                            </td>



                            <td>

                                <?php

                                if ($message["sent_at"]) {

                                    echo htmlspecialchars(
                                        $message["sent_at"]
                                    );

                                } else {

                                    echo "Not sent";

                                }

                                ?>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td colspan="6"
                            style="
                            text-align:center;
                            padding:25px;
                            color:#64748b;
                            ">

                            No communication records available.

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </section>



    <!-- INFORMATION -->

    <section class="info-box">

        <h2>
            Bursar Role
        </h2>

        <p>

            The Bursar is responsible for monitoring
            financial information related to the school
            communication system, including SMS credit
            purchases, communication costs and related
            message records. Detailed fee periods,
            payment tracking and financial transactions
            will be developed separately as part of the
            financial management section of the system.

        </p>

    </section>


</main>


</body>

</html>
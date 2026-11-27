<?php

session_start();

require_once "database.php";

/* =========================================================
   ADMINISTRATOR ACCESS
   ========================================================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$allowedRoles = [
    "Administrator",
    "Communication Officer"
];

if (!in_array($_SESSION["role"] ?? "", $allowedRoles)) {
    die("Access denied. Only administrators and communication officers can manage campaigns.");

}

$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";

$message = "";
$error = "";

/* =========================================================
   DELETE CAMPAIGN
   ========================================================= */

if (isset($_GET["delete"])) {

    $campaignId = (int) $_GET["delete"];

    try {

        $stmt = $pdo->prepare("
            DELETE FROM campaigns
            WHERE campaign_id = ?
        ");

        $stmt->execute([$campaignId]);

        header("Location: campaigns.php?success=deleted");
        exit;

    } catch (PDOException $e) {

        $error = "Unable to delete this campaign. It may already be connected to messages or other records.";
    }
}

/* =========================================================
   SUCCESS MESSAGES
   ========================================================= */

if (isset($_GET["success"])) {

    if ($_GET["success"] === "added") {
        $message = "Campaign added successfully.";
    }

    if ($_GET["success"] === "updated") {
        $message = "Campaign updated successfully.";
    }

    if ($_GET["success"] === "deleted") {
        $message = "Campaign deleted successfully.";
    }
}

/* =========================================================
   ADD / EDIT CAMPAIGN
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    $campaignId = isset($_POST["campaign_id"])
        ? (int) $_POST["campaign_id"]
        : 0;

    $campaignName = trim($_POST["campaign_name"] ?? "");

    $templateId = !empty($_POST["template_id"])
        ? (int) $_POST["template_id"]
        : null;

    $groupId = !empty($_POST["group_id"])
        ? (int) $_POST["group_id"]
        : null;

    $channel = $_POST["channel"] ?? "";

    $scheduledTime = !empty($_POST["scheduled_time"])
        ? $_POST["scheduled_time"]
        : null;

    $status = $_POST["status"] ?? "Draft";

    $totalRecipients = isset($_POST["total_recipients"])
        ? (int) $_POST["total_recipients"]
        : 0;


    /* ---------------------------------------------------------
       VALIDATION
       --------------------------------------------------------- */

    if ($campaignName === "") {

        $error = "Please enter the campaign name.";

    } elseif (
        $channel !== "" &&
        !in_array($channel, ["SMS", "Email", "App"])
    ) {

        $error = "Invalid communication channel.";

    } elseif (
        !in_array(
            $status,
            ["Draft", "Scheduled", "Sending", "Completed", "Cancelled"]
        )
    ) {

        $error = "Invalid campaign status.";

    } elseif ($totalRecipients < 0) {

        $error = "Total recipients cannot be negative.";

    } else {

        try {

            /* -------------------------------------------------
               ADD CAMPAIGN
               ------------------------------------------------- */

            if ($action === "add") {

                $stmt = $pdo->prepare("
                    INSERT INTO campaigns
                    (
                        campaign_name,
                        template_id,
                        group_id,
                        channel,
                        scheduled_time,
                        status,
                        total_recipients
                    )
                    VALUES
                    (
                        ?, ?, ?, ?, ?, ?, ?
                    )
                ");

                $stmt->execute([
                    $campaignName,
                    $templateId,
                    $groupId,
                    $channel !== "" ? $channel : null,
                    $scheduledTime,
                    $status,
                    $totalRecipients
                ]);

                header("Location: campaigns.php?success=added");
                exit;
            }


            /* -------------------------------------------------
               UPDATE CAMPAIGN
               ------------------------------------------------- */

            if ($action === "edit") {

                $stmt = $pdo->prepare("
                    UPDATE campaigns
                    SET
                        campaign_name = ?,
                        template_id = ?,
                        group_id = ?,
                        channel = ?,
                        scheduled_time = ?,
                        status = ?,
                        total_recipients = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE campaign_id = ?
                ");

                $stmt->execute([
                    $campaignName,
                    $templateId,
                    $groupId,
                    $channel !== "" ? $channel : null,
                    $scheduledTime,
                    $status,
                    $totalRecipients,
                    $campaignId
                ]);

                header("Location: campaigns.php?success=updated");
                exit;
            }

        } catch (PDOException $e) {

            $error = "Database error: " . $e->getMessage();
        }
    }
}

/* =========================================================
   LOAD MESSAGE TEMPLATES
   ========================================================= */

try {

    $stmt = $pdo->query("
        SELECT *
        FROM message_templates
        ORDER BY template_id DESC
    ");

    $templates = $stmt->fetchAll();

} catch (PDOException $e) {

    $templates = [];
}


/* =========================================================
   LOAD CONTACT GROUPS
   ========================================================= */

try {

    $stmt = $pdo->query("
        SELECT
            group_id,
            group_name,
            group_type,
            is_active
        FROM contact_groups
        ORDER BY group_name ASC
    ");

    $groups = $stmt->fetchAll();

} catch (PDOException $e) {

    $groups = [];
}


/* =========================================================
   LOAD CAMPAIGNS
   ========================================================= */

try {

    $stmt = $pdo->query("
        SELECT
            c.campaign_id,
            c.campaign_name,
            c.template_id,
            c.group_id,
            c.channel,
            c.scheduled_time,
            c.status,
            c.total_recipients,
            c.created_by,
            c.created_at,
            c.updated_at,

            g.group_name,

            u.full_name AS creator_name

        FROM campaigns c

        LEFT JOIN contact_groups g
            ON c.group_id = g.group_id

        LEFT JOIN users u
            ON c.created_by = u.user_id

        ORDER BY c.campaign_id DESC
    ");

    $campaigns = $stmt->fetchAll();

} catch (PDOException $e) {

    $campaigns = [];

    $error = "Unable to load campaigns: " . $e->getMessage();
}


/* =========================================================
   SEARCH AND FILTER
   ========================================================= */

$search = trim($_GET["search"] ?? "");

$statusFilter = $_GET["status"] ?? "";

$channelFilter = $_GET["channel"] ?? "";

$where = [];

$params = [];


/* SEARCH */

if ($search !== "") {

    $where[] = "
        (
            c.campaign_name LIKE ?
            OR g.group_name LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
}


/* STATUS */

if (
    in_array(
        $statusFilter,
        [
            "Draft",
            "Scheduled",
            "Sending",
            "Completed",
            "Cancelled"
        ]
    )
) {

    $where[] = "c.status = ?";

    $params[] = $statusFilter;
}


/* CHANNEL */

if (
    in_array(
        $channelFilter,
        ["SMS", "Email", "App"]
    )
) {

    $where[] = "c.channel = ?";

    $params[] = $channelFilter;
}


/* WHERE */

$whereSQL = "";

if (count($where) > 0) {

    $whereSQL = "WHERE " . implode(" AND ", $where);
}


/* =========================================================
   FILTERED CAMPAIGNS
   ========================================================= */

try {

    $sql = "
        SELECT
            c.campaign_id,
            c.campaign_name,
            c.template_id,
            c.group_id,
            c.channel,
            c.scheduled_time,
            c.status,
            c.total_recipients,
            c.created_by,
            c.created_at,
            c.updated_at,

            g.group_name,

            u.full_name AS creator_name

        FROM campaigns c

        LEFT JOIN contact_groups g
            ON c.group_id = g.group_id

        LEFT JOIN users u
            ON c.created_by = u.user_id

        $whereSQL

        ORDER BY c.campaign_id DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $filteredCampaigns = $stmt->fetchAll();

} catch (PDOException $e) {

    $filteredCampaigns = [];

    $error = "Unable to filter campaigns.";
}


/* =========================================================
   STATISTICS
   ========================================================= */

try {

    $totalCampaigns = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM campaigns
        ")
        ->fetchColumn();


    $draftCampaigns = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM campaigns
            WHERE status = 'Draft'
        ")
        ->fetchColumn();


    $scheduledCampaigns = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM campaigns
            WHERE status = 'Scheduled'
        ")
        ->fetchColumn();


    $completedCampaigns = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM campaigns
            WHERE status = 'Completed'
        ")
        ->fetchColumn();


    $totalRecipients = (int) $pdo
        ->query("
            SELECT COALESCE(SUM(total_recipients), 0)
            FROM campaigns
        ")
        ->fetchColumn();

} catch (PDOException $e) {

    $totalCampaigns = 0;
    $draftCampaigns = 0;
    $scheduledCampaigns = 0;
    $completedCampaigns = 0;
    $totalRecipients = 0;
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Campaigns | Precious Moments Schools</title>

<style>

/* =========================================================
   RESET
   ========================================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #eef3f8;

    color: #1f2937;
}


/* =========================================================
   SIDEBAR
   ========================================================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 255px;
    height: 100vh;

    background:
        linear-gradient(
            180deg,
            #071b36 0%,
            #0b2850 100%
        );

    color: white;

    padding: 25px 15px;

    box-shadow:
        4px 0 15px rgba(0,0,0,0.12);

    overflow-y: auto;
}


.logo-area {

    text-align: center;

    padding-bottom: 25px;

    border-bottom:
        1px solid
        rgba(212,175,55,0.35);
}


.logo {

    width: 68px;
    height: 68px;

    margin: auto;
    margin-bottom: 12px;

    border-radius: 50%;

    background:
        linear-gradient(
            135deg,
            #f1d36b,
            #d4af37
        );

    color: #071b36;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 26px;

    font-weight: bold;

    border:
        4px solid #fff4c4;

    box-shadow:
        0 5px 18px
        rgba(212,175,55,0.40);
}


.logo-area h2 {

    font-size: 18px;

    color: #ffffff;

    margin-bottom: 5px;
}


.logo-area p {

    font-size: 11px;

    line-height: 1.5;

    color: #c4d3e4;
}


/* =========================================================
   NAVIGATION
   ========================================================= */

.nav {

    margin-top: 25px;
}


.nav a {

    display: flex;

    align-items: center;

    gap: 12px;

    text-decoration: none;

    color: #dce7f3;

    padding: 12px 14px;

    margin-bottom: 7px;

    border-radius: 9px;

    font-size: 14px;

    transition: 0.2s;
}


.nav a:hover {

    background:
        rgba(212,175,55,0.16);

    color: #ffffff;

    border-left:
        3px solid #d4af37;
}


.nav a.active {

    background:
        linear-gradient(
            90deg,
            #d4af37,
            #e5c557
        );

    color: #071b36;

    font-weight: bold;

    box-shadow:
        0 5px 16px
        rgba(212,175,55,0.35);

    border-left:
        4px solid #fff2ae;
}


.nav-icon {

    width: 24px;

    text-align: center;

    font-size: 17px;
}


/* =========================================================
   MAIN
   ========================================================= */

.main {

    margin-left: 255px;

    min-height: 100vh;

    padding: 28px 32px;
}


/* =========================================================
   TOP BAR
   ========================================================= */

.topbar {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;
}


.page-title h1 {

    font-size: 29px;

    color: #071b36;

    margin-bottom: 5px;

    border-left:
        6px solid #d4af37;

    padding-left: 12px;
}


.page-title p {

    color: #6b7280;

    font-size: 13px;

    padding-left: 18px;
}


.user-box {

    background: white;

    padding: 11px 16px;

    border-radius: 10px;

    border:
        1px solid #e5d18a;

    border-left:
        5px solid #d4af37;

    box-shadow:
        0 4px 15px
        rgba(15,23,42,0.07);
}


.user-box strong {

    color: #071b36;

    font-size: 14px;
}


.user-box small {

    display: block;

    color: #8a6d16;

    margin-top: 3px;
}


/* =========================================================
   ALERTS
   ========================================================= */

.alert {

    padding: 14px 17px;

    border-radius: 9px;

    margin-bottom: 20px;

    font-size: 14px;
}


.success {

    background: #e9f7ee;

    color: #176b3a;

    border:
        1px solid #b9e3c8;
}


.error {

    background: #fdeaea;

    color: #a52626;

    border:
        1px solid #efb9b9;
}


/* =========================================================
   STATISTICS
   ========================================================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(5, 1fr);

    gap: 17px;

    margin-bottom: 25px;
}


.stat-card {

    background: white;

    padding: 19px;

    border-radius: 12px;

    border-top:
        5px solid #d4af37;

    box-shadow:
        0 5px 18px
        rgba(15,23,42,0.06);

    position: relative;

    overflow: hidden;
}


.stat-card::after {

    content: "";

    position: absolute;

    right: -25px;
    top: -25px;

    width: 75px;
    height: 75px;

    border-radius: 50%;

    background:
        rgba(212,175,55,0.08);
}


.stat-card .icon {

    font-size: 25px;

    margin-bottom: 9px;
}


.stat-card h3 {

    color: #071b36;

    font-size: 26px;

    margin-bottom: 4px;
}


.stat-card p {

    color: #6b7280;

    font-size: 12px;
}


/* =========================================================
   TOOLBAR
   ========================================================= */

.toolbar {

    background: white;

    padding: 18px;

    border-radius: 12px;

    margin-bottom: 20px;

    display: flex;

    gap: 10px;

    flex-wrap: wrap;

    align-items: center;

    box-shadow:
        0 5px 18px
        rgba(15,23,42,0.05);

    border-top:
        3px solid
        rgba(212,175,55,0.60);
}


.search-box {

    flex: 1;

    min-width: 230px;
}


.search-box input {

    width: 100%;

    padding: 11px 13px;

    border:
        1px solid #d5dde7;

    border-radius: 8px;

    outline: none;

    font-size: 13px;
}


.search-box input:focus {

    border-color: #d4af37;

    box-shadow:
        0 0 0 3px
        rgba(212,175,55,0.14);
}


.toolbar select {

    padding: 11px 12px;

    border:
        1px solid #d5dde7;

    border-radius: 8px;

    background: white;

    color: #374151;

    outline: none;
}


.toolbar select:focus {

    border-color: #d4af37;
}


/* =========================================================
   BUTTONS
   ========================================================= */

.btn {

    border: none;

    border-radius: 8px;

    padding: 11px 16px;

    cursor: pointer;

    font-weight: bold;

    text-decoration: none;

    display: inline-block;

    font-size: 13px;
}


.btn-gold {

    background:
        linear-gradient(
            135deg,
            #d4af37,
            #e6c85c
        );

    color: #071b36;

    box-shadow:
        0 4px 10px
        rgba(212,175,55,0.25);
}


.btn-gold:hover {

    background:
        linear-gradient(
            135deg,
            #bd9828,
            #d4af37
        );

    transform: translateY(-1px);
}


.btn-blue {

    background: #0b4f8a;

    color: white;
}


.btn-blue:hover {

    background: #083c69;
}


.btn-gray {

    background: #e7ecf2;

    color: #26364a;
}


.btn-danger {

    background: #dc3545;

    color: white;
}


/* =========================================================
   TABLE
   ========================================================= */

.table-card {

    background: white;

    border-radius: 12px;

    overflow: hidden;

    box-shadow:
        0 5px 18px
        rgba(15,23,42,0.06);

    border-top:
        4px solid #d4af37;
}


.table-header {

    padding: 18px 20px;

    border-bottom:
        1px solid #e5eaf0;

    display: flex;

    justify-content: space-between;

    align-items: center;
}


.table-header h2 {

    font-size: 17px;

    color: #071b36;
}


.table-header span {

    font-size: 12px;

    color: #8a6d16;
}


.table-wrapper {

    overflow-x: auto;
}


table {

    width: 100%;

    border-collapse: collapse;

    min-width: 1100px;
}


th {

    background:
        linear-gradient(
            90deg,
            #f6f0d7,
            #f8f9fb
        );

    color: #31445c;

    font-size: 11px;

    text-align: left;

    padding: 13px 14px;

    white-space: nowrap;

    border-bottom:
        2px solid
        #d4af37;
}


td {

    padding: 14px;

    border-top:
        1px solid #edf0f4;

    font-size: 12px;

    vertical-align: middle;
}


tr:hover td {

    background: #fffdf4;
}


.campaign-name {

    font-weight: bold;

    color: #071b36;

    max-width: 230px;
}


.campaign-id {

    color: #8a6d16;

    font-weight: bold;
}


.small-text {

    font-size: 11px;

    color: #7b8794;

    margin-top: 4px;
}


/* =========================================================
   CHANNEL BADGES
   ========================================================= */

.badge {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;

    white-space: nowrap;
}


.badge-sms {

    background: #e5f1ff;

    color: #07559c;
}


.badge-email {

    background: #fff3c9;

    color: #805f00;
}


.badge-app {

    background: #e8eafa;

    color: #454b8a;
}


.badge-empty {

    background: #edf0f3;

    color: #697586;
}


/* =========================================================
   STATUS BADGES
   ========================================================= */

.status-draft {

    background: #fff3c9;

    color: #805f00;
}


.status-scheduled {

    background: #e5f1ff;

    color: #155da0;
}


.status-sending {

    background: #e7eafe;

    color: #444a91;
}


.status-completed {

    background: #e4f7ea;

    color: #18723d;
}


.status-cancelled {

    background: #fde7e7;

    color: #a52929;
}


/* =========================================================
   ACTIONS
   ========================================================= */

.actions {

    display: flex;

    gap: 6px;

    white-space: nowrap;
}


.action-btn {

    padding: 6px 9px;

    border-radius: 6px;

    text-decoration: none;

    font-size: 11px;

    font-weight: bold;
}


.edit {

    background: #fff5d4;

    color: #806000;

    border:
        1px solid #e7ca63;
}


.delete {

    background: #fde8e8;

    color: #b32626;
}


/* =========================================================
   MODAL
   ========================================================= */

.modal {

    display: none;

    position: fixed;

    z-index: 1000;

    left: 0;
    top: 0;

    width: 100%;
    height: 100%;

    background:
        rgba(4,16,35,0.72);

    padding: 30px;

    overflow-y: auto;
}


.modal-box {

    max-width: 720px;

    margin: 20px auto;

    background: white;

    border-radius: 14px;

    overflow: hidden;

    box-shadow:
        0 15px 50px
        rgba(0,0,0,0.25);

    border-top:
        5px solid #d4af37;
}


.modal-header {

    background:
        linear-gradient(
            135deg,
            #071b36,
            #0b3b6f
        );

    color: white;

    padding: 18px 22px;

    display: flex;

    justify-content: space-between;

    align-items: center;
}


.modal-header h2 {

    font-size: 18px;
}


.close {

    font-size: 27px;

    cursor: pointer;

    color: #e6c85c;
}


.modal-body {

    padding: 23px;
}


.form-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 16px;
}


.form-group {

    display: flex;

    flex-direction: column;

    gap: 6px;
}


.form-group.full {

    grid-column: 1 / -1;
}


.form-group label {

    font-size: 12px;

    font-weight: bold;

    color: #334155;
}


.form-group input,
.form-group select {

    padding: 11px;

    border:
        1px solid #d5dde7;

    border-radius: 8px;

    outline: none;

    font-family: inherit;

    font-size: 13px;
}


.form-group input:focus,
.form-group select:focus {

    border-color: #d4af37;

    box-shadow:
        0 0 0 3px
        rgba(212,175,55,0.12);
}


.form-note {

    font-size: 11px;

    color: #7b8794;

    line-height: 1.5;
}


.modal-footer {

    margin-top: 20px;

    display: flex;

    justify-content: flex-end;

    gap: 10px;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (max-width: 1150px) {

    .stats {

        grid-template-columns:
            repeat(3, 1fr);
    }
}


@media (max-width: 900px) {

    .sidebar {

        position: relative;

        width: 100%;

        height: auto;
    }

    .main {

        margin-left: 0;
    }

    .topbar {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .stats {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


@media (max-width: 600px) {

    .main {

        padding: 20px 15px;
    }

    .stats {

        grid-template-columns: 1fr;
    }

    .form-grid {

        grid-template-columns: 1fr;
    }

    .form-group.full {

        grid-column: auto;
    }
}

</style>

</head>

<body>


<!-- =====================================================
     SIDEBAR
     ====================================================== -->

<div class="sidebar">

    <div class="logo-area">

        <div class="logo">
            PM
        </div>

        <h2>
            Precious Moments Schools
        </h2>

        <p>
            School Communication Notification System
        </p>

    </div>


    <div class="nav">

        <a href="admin_dashboard.php">

            <span class="nav-icon">🏠</span>

            Dashboard

        </a>


        <a href="users.php">

            <span class="nav-icon">👥</span>

            Users

        </a>


        <a href="contacts.php">

            <span class="nav-icon">📞</span>

            Contacts

        </a>


        <a href="classes.php">

            <span class="nav-icon">🏫</span>

            Classes

        </a>


        <a href="announcements.php">

            <span class="nav-icon">📢</span>

            Announcements

        </a>


        <a href="messages.php">

            <span class="nav-icon">💬</span>

            Messages

        </a>


        <a
            href="campaigns.php"
            class="active"
        >

            <span class="nav-icon">📣</span>

            Campaigns

        </a>


        <a href="emergency_alerts.php">

            <span class="nav-icon">🚨</span>

            Emergency Alerts

        </a>


        <a href="logout.php">

            <span class="nav-icon">🚪</span>

            Logout

        </a>

    </div>

</div>


<!-- =====================================================
     MAIN
     ====================================================== -->

<div class="main">


    <div class="topbar">

        <div class="page-title">

            <h1>
                Campaigns
            </h1>

            <p>
                Plan, schedule and manage school communication campaigns.
            </p>

        </div>


        <div class="user-box">

            <strong>
                <?php
                echo htmlspecialchars(
                    $loggedInFullName
                );
                ?>
            </strong>

            <small>
                Administrator
            </small>

        </div>

    </div>


    <!-- ALERTS -->

    <?php if ($message !== ""): ?>

        <div class="alert success">

            ✓
            <?php
            echo htmlspecialchars($message);
            ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">

            ⚠
            <?php
            echo htmlspecialchars($error);
            ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         STATISTICS
         ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="icon">
                📣
            </div>

            <h3>
                <?php
                echo $totalCampaigns;
                ?>
            </h3>

            <p>
                Total Campaigns
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                📝
            </div>

            <h3>
                <?php
                echo $draftCampaigns;
                ?>
            </h3>

            <p>
                Draft Campaigns
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                🗓️
            </div>

            <h3>
                <?php
                echo $scheduledCampaigns;
                ?>
            </h3>

            <p>
                Scheduled
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                ✓
            </div>

            <h3>
                <?php
                echo $completedCampaigns;
                ?>
            </h3>

            <p>
                Completed
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                👥
            </div>

            <h3>
                <?php
                echo number_format($totalRecipients);
                ?>
            </h3>

            <p>
                Total Recipients
            </p>

        </div>

    </div>


    <!-- =================================================
         SEARCH AND FILTER
         ================================================== -->

    <form
        method="GET"
        class="toolbar"
    >

        <div class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search campaign or contact group..."
                value="<?php
                    echo htmlspecialchars($search);
                ?>"
            >

        </div>


        <select name="channel">

            <option value="">
                All Channels
            </option>

            <option
                value="SMS"
                <?php
                echo $channelFilter === "SMS"
                    ? "selected"
                    : "";
                ?>
            >
                SMS
            </option>

            <option
                value="Email"
                <?php
                echo $channelFilter === "Email"
                    ? "selected"
                    : "";
                ?>
            >
                Email
            </option>

            <option
                value="App"
                <?php
                echo $channelFilter === "App"
                    ? "selected"
                    : "";
                ?>
            >
                App
            </option>

        </select>


        <select name="status">

            <option value="">
                All Statuses
            </option>

            <option
                value="Draft"
                <?php
                echo $statusFilter === "Draft"
                    ? "selected"
                    : "";
                ?>
            >
                Draft
            </option>

            <option
                value="Scheduled"
                <?php
                echo $statusFilter === "Scheduled"
                    ? "selected"
                    : "";
                ?>
            >
                Scheduled
            </option>

            <option
                value="Sending"
                <?php
                echo $statusFilter === "Sending"
                    ? "selected"
                    : "";
                ?>
            >
                Sending
            </option>

            <option
                value="Completed"
                <?php
                echo $statusFilter === "Completed"
                    ? "selected"
                    : "";
                ?>
            >
                Completed
            </option>

            <option
                value="Cancelled"
                <?php
                echo $statusFilter === "Cancelled"
                    ? "selected"
                    : "";
                ?>
            >
                Cancelled
            </option>

        </select>


        <button
            type="submit"
            class="btn btn-blue"
        >
            Search
        </button>


        <a
            href="campaigns.php"
            class="btn btn-gray"
        >
            Reset
        </a>


        <button
            type="button"
            class="btn btn-gold"
            onclick="openAddModal()"
        >
            + New Campaign
        </button>

    </form>


    <!-- =================================================
         CAMPAIGNS TABLE
         ================================================== -->

    <div class="table-card">


        <div class="table-header">

            <h2>
                Campaign Records
            </h2>

            <span>

                <?php
                echo count($filteredCampaigns);
                ?>

                campaign(s) displayed

            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            CAMPAIGN
                        </th>

                        <th>
                            GROUP
                        </th>

                        <th>
                            CHANNEL
                        </th>

                        <th>
                            SCHEDULED TIME
                        </th>

                        <th>
                            STATUS
                        </th>

                        <th>
                            RECIPIENTS
                        </th>

                        <th>
                            CREATED BY
                        </th>

                        <th>
                            ACTIONS
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($filteredCampaigns) > 0): ?>


                    <?php foreach ($filteredCampaigns as $row): ?>


                        <tr>


                            <td>

                                <span class="campaign-id">

                                    #
                                    <?php
                                    echo (int)
                                        $row["campaign_id"];
                                    ?>

                                </span>

                            </td>


                            <td>

                                <div class="campaign-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $row["campaign_name"]
                                    );
                                    ?>

                                </div>


                                <?php if (!empty($row["template_id"])): ?>

                                    <div class="small-text">

                                        Template #<?php
                                        echo (int)
                                            $row["template_id"];
                                        ?>

                                    </div>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php if (!empty($row["group_name"])): ?>

                                    <?php
                                    echo htmlspecialchars(
                                        $row["group_name"]
                                    );
                                    ?>

                                <?php else: ?>

                                    <span
                                        style="
                                            color:#9aa5b1;
                                        "
                                    >
                                        No group
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php if ($row["channel"] === "SMS"): ?>

                                    <span class="badge badge-sms">
                                        SMS
                                    </span>

                                <?php elseif ($row["channel"] === "Email"): ?>

                                    <span class="badge badge-email">
                                        Email
                                    </span>

                                <?php elseif ($row["channel"] === "App"): ?>

                                    <span class="badge badge-app">
                                        App
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-empty">
                                        Not Set
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php if (!empty($row["scheduled_time"])): ?>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            date(
                                                "d M Y",
                                                strtotime(
                                                    $row["scheduled_time"]
                                                )
                                            )
                                        );
                                        ?>

                                    </strong>

                                    <div class="small-text">

                                        <?php
                                        echo htmlspecialchars(
                                            date(
                                                "H:i",
                                                strtotime(
                                                    $row["scheduled_time"]
                                                )
                                            )
                                        );
                                        ?>

                                    </div>

                                <?php else: ?>

                                    <span
                                        style="
                                            color:#9aa5b1;
                                        "
                                    >
                                        Not scheduled
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <span
                                    class="badge status-<?php
                                        echo strtolower(
                                            $row["status"]
                                        );
                                    ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $row["status"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <strong
                                    style="
                                        color:#071b36;
                                        font-size:15px;
                                    "
                                >

                                    <?php
                                    echo number_format(
                                        (int)
                                        $row["total_recipients"]
                                    );
                                    ?>

                                </strong>

                            </td>


                            <td>

                                <?php

                                echo !empty(
                                    $row["creator_name"]
                                )
                                    ? htmlspecialchars(
                                        $row["creator_name"]
                                    )
                                    : "System";

                                ?>

                            </td>


                            <td>

                                <div class="actions">


                                    <a
                                        href="#"
                                        class="action-btn edit"
                                        onclick='openEditModal(
                                            <?php
                                            echo json_encode([
                                                "campaign_id" =>
                                                    $row["campaign_id"],

                                                "campaign_name" =>
                                                    $row["campaign_name"],

                                                "template_id" =>
                                                    $row["template_id"],

                                                "group_id" =>
                                                    $row["group_id"],

                                                "channel" =>
                                                    $row["channel"],

                                                "scheduled_time" =>
                                                    $row["scheduled_time"],

                                                "status" =>
                                                    $row["status"],

                                                "total_recipients" =>
                                                    $row["total_recipients"]
                                            ]);
                                            ?>);

                                            return false;
                                        '
                                    >
                                        Edit
                                    </a>


                                    <a
                                        href="campaigns.php?delete=<?php
                                            echo (int)
                                                $row["campaign_id"];
                                        ?>"
                                        class="action-btn delete"
                                        onclick="
                                            return confirm(
                                                'Are you sure you want to delete this campaign?'
                                            );
                                        "
                                    >
                                        Delete
                                    </a>


                                </div>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="9"
                            style="
                                text-align:center;
                                padding:45px;
                                color:#7b8794;
                            "
                        >

                            <div
                                style="
                                    font-size:38px;
                                "
                            >
                                📣
                            </div>

                            <p
                                style="
                                    margin-top:10px;
                                "
                            >
                                No campaigns found.
                            </p>

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- =====================================================
     ADD / EDIT CAMPAIGN MODAL
     ====================================================== -->

<div
    class="modal"
    id="campaignModal"
>


    <div class="modal-box">


        <div class="modal-header">

            <h2 id="modalTitle">
                Add New Campaign
            </h2>

            <span
                class="close"
                onclick="closeModal()"
            >
                &times;
            </span>

        </div>


        <form
            method="POST"
            id="campaignForm"
        >

            <div class="modal-body">


                <input
                    type="hidden"
                    name="action"
                    id="formAction"
                    value="add"
                >


                <input
                    type="hidden"
                    name="campaign_id"
                    id="campaignId"
                    value=""
                >


                <div class="form-grid">


                    <!-- CAMPAIGN NAME -->

                    <div class="form-group full">

                        <label>
                            Campaign Name *
                        </label>

                        <input
                            type="text"
                            name="campaign_name"
                            id="campaignName"
                            maxlength="100"
                            required
                            placeholder="Example: Primary One Attendance Follow-up"
                        >

                    </div>


                    <!-- TEMPLATE -->

                    <div class="form-group">

                        <label>
                            Message Template
                        </label>

                        <select
                            name="template_id"
                            id="templateId"
                        >

                            <option value="">
                                No Template
                            </option>


                            <?php foreach ($templates as $template): ?>

                                <option
                                    value="<?php
                                        echo (int)
                                            $template["template_id"];
                                    ?>"
                                >

                                    <?php

                                    /*
                                     * The exact name column may differ
                                     * depending on the template table.
                                     * We therefore safely use the first
                                     * available descriptive value.
                                     */

                                    if (
                                        isset(
                                            $template["template_name"]
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            $template["template_name"]
                                        );

                                    } elseif (
                                        isset(
                                            $template["name"]
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            $template["name"]
                                        );

                                    } else {

                                        echo "Template #"
                                            . (int)
                                            $template["template_id"];
                                    }

                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- GROUP -->

                    <div class="form-group">

                        <label>
                            Contact Group
                        </label>

                        <select
                            name="group_id"
                            id="groupId"
                        >

                            <option value="">
                                No Group
                            </option>


                            <?php foreach ($groups as $group): ?>

                                <option
                                    value="<?php
                                        echo (int)
                                            $group["group_id"];
                                    ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $group["group_name"]
                                    );
                                    ?>

                                    -
                                    <?php
                                    echo htmlspecialchars(
                                        $group["group_type"]
                                    );
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- CHANNEL -->

                    <div class="form-group">

                        <label>
                            Communication Channel
                        </label>

                        <select
                            name="channel"
                            id="channel"
                        >

                            <option value="">
                                Select Channel
                            </option>

                            <option value="SMS">
                                SMS
                            </option>

                            <option value="Email">
                                Email
                            </option>

                            <option value="App">
                                App
                            </option>

                        </select>

                        <div class="form-note">
                            Required for new campaigns. Existing records
                            with no channel will display as "Not Set".
                        </div>

                    </div>


                    <!-- SCHEDULE -->

                    <div class="form-group">

                        <label>
                            Scheduled Time
                        </label>

                        <input
                            type="datetime-local"
                            name="scheduled_time"
                            id="scheduledTime"
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label>
                            Campaign Status *
                        </label>

                        <select
                            name="status"
                            id="status"
                            required
                        >

                            <option value="Draft">
                                Draft
                            </option>

                            <option value="Scheduled">
                                Scheduled
                            </option>

                            <option value="Sending">
                                Sending
                            </option>

                            <option value="Completed">
                                Completed
                            </option>

                            <option value="Cancelled">
                                Cancelled
                            </option>

                        </select>

                    </div>


                    <!-- RECIPIENTS -->

                    <div class="form-group">

                        <label>
                            Total Recipients
                        </label>

                        <input
                            type="number"
                            name="total_recipients"
                            id="totalRecipients"
                            min="0"
                            value="0"
                        >

                        <div class="form-note">
                            This can later be calculated automatically
                            from the selected contact group.
                        </div>

                    </div>


                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-gray"
                        onclick="closeModal()"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        class="btn btn-gold"
                        id="submitButton"
                    >
                        Add Campaign
                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


<script>

/* =========================================================
   OPEN ADD MODAL
   ========================================================= */

function openAddModal() {

    document.getElementById(
        "campaignModal"
    ).style.display = "block";


    document.getElementById(
        "modalTitle"
    ).innerText =
        "Add New Campaign";


    document.getElementById(
        "formAction"
    ).value =
        "add";


    document.getElementById(
        "campaignId"
    ).value =
        "";


    document.getElementById(
        "campaignForm"
    ).reset();


    document.getElementById(
        "status"
    ).value =
        "Draft";


    document.getElementById(
        "totalRecipients"
    ).value =
        "0";


    document.getElementById(
        "submitButton"
    ).innerText =
        "Add Campaign";
}


/* =========================================================
   OPEN EDIT MODAL
   ========================================================= */

function openEditModal(data) {

    document.getElementById(
        "campaignModal"
    ).style.display = "block";


    document.getElementById(
        "modalTitle"
    ).innerText =
        "Edit Campaign";


    document.getElementById(
        "formAction"
    ).value =
        "edit";


    document.getElementById(
        "campaignId"
    ).value =
        data.campaign_id;


    document.getElementById(
        "campaignName"
    ).value =
        data.campaign_name || "";


    document.getElementById(
        "templateId"
    ).value =
        data.template_id || "";


    document.getElementById(
        "groupId"
    ).value =
        data.group_id || "";


    document.getElementById(
        "channel"
    ).value =
        data.channel || "";


    document.getElementById(
        "status"
    ).value =
        data.status || "Draft";


    document.getElementById(
        "totalRecipients"
    ).value =
        data.total_recipients || 0;


    /* Convert database datetime to datetime-local format */

    if (data.scheduled_time) {

        document.getElementById(
            "scheduledTime"
        ).value =
            data.scheduled_time
                .replace(" ", "T")
                .substring(0, 16);

    } else {

        document.getElementById(
            "scheduledTime"
        ).value =
            "";
    }


    document.getElementById(
        "submitButton"
    ).innerText =
        "Update Campaign";
}


/* =========================================================
   CLOSE MODAL
   ========================================================= */

function closeModal() {

    document.getElementById(
        "campaignModal"
    ).style.display =
        "none";
}


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
   ========================================================= */

window.onclick = function(event) {

    const modal =
        document.getElementById(
            "campaignModal"
        );

    if (event.target === modal) {

        closeModal();
    }
};

</script>

</body>

</html>
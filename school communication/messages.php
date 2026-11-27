```php
<?php

session_start();

require_once "database.php";

/* =========================================================
   LOGIN AND ROLE ACCESS
   ========================================================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION["role"] ?? "";

$allowedRoles = [
    "Administrator",
    "Communication Officer",
    "Bursar"
];

if (!in_array($role, $allowedRoles)) {
    die("Access denied. You do not have permission to access messages.");
}

$loggedInFullName = $_SESSION["full_name"] ?? "User";

/* =========================================================
   MANAGEMENT PERMISSION
   ========================================================= */

$canManageMessages = in_array($role, [
    "Administrator",
    "Communication Officer"
]);

$message = "";
$error = "";

/* =========================================================
   DELETE MESSAGE
   ONLY ADMINISTRATOR AND COMMUNICATION OFFICER
   ========================================================= */

if (isset($_GET["delete"])) {

    if (!$canManageMessages) {

        $error = "You do not have permission to delete messages.";

    } else {

        $messageId = (int) $_GET["delete"];

        try {

            $stmt = $pdo->prepare("
                DELETE FROM messages
                WHERE message_id = ?
            ");

            $stmt->execute([$messageId]);

            header("Location: messages.php?success=deleted");
            exit;

        } catch (PDOException $e) {

            $error = "Unable to delete the message.";
        }
    }
}

/* =========================================================
   SUCCESS MESSAGE
   ========================================================= */

if (isset($_GET["success"])) {

    if ($_GET["success"] === "added") {
        $message = "Message added successfully.";
    }

    if ($_GET["success"] === "updated") {
        $message = "Message updated successfully.";
    }

    if ($_GET["success"] === "deleted") {
        $message = "Message deleted successfully.";
    }
}

/* =========================================================
   ADD / EDIT MESSAGE
   ONLY ADMINISTRATOR AND COMMUNICATION OFFICER
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$canManageMessages) {

        $error = "You do not have permission to manage messages.";

    } else {

        $action = $_POST["action"] ?? "";

        $messageId = isset($_POST["message_id"])
            ? (int) $_POST["message_id"]
            : 0;

        $campaignId = !empty($_POST["campaign_id"])
            ? (int) $_POST["campaign_id"]
            : null;

        $contactId = !empty($_POST["contact_id"])
            ? (int) $_POST["contact_id"]
            : 0;

        $channel = $_POST["channel"] ?? "SMS";

        $recipientAddress = trim(
            $_POST["recipient_address"] ?? ""
        );

        $subject = trim(
            $_POST["subject"] ?? ""
        );

        $body = trim(
            $_POST["body"] ?? ""
        );

        $status = $_POST["status"] ?? "Queued";

        $cost = $_POST["cost"] ?? "0.00";

        /* -----------------------------------------------------
           VALIDATION
           ----------------------------------------------------- */

        if ($contactId <= 0) {

            $error = "Please select a contact.";

        } elseif ($body === "") {

            $error = "Please enter the message body.";

        } elseif (!in_array(
            $channel,
            ["SMS", "Email", "App"]
        )) {

            $error = "Invalid communication channel.";

        } elseif (!in_array(
            $status,
            [
                "Queued",
                "Sent",
                "Delivered",
                "Failed",
                "Rejected"
            ]
        )) {

            $error = "Invalid message status.";

        } else {

            try {

                /* ---------------------------------------------
                   GET CONTACT INFORMATION
                   --------------------------------------------- */

                $stmt = $pdo->prepare("
                    SELECT
                        full_name,
                        phone,
                        email,
                        device_token
                    FROM contacts
                    WHERE contact_id = ?
                ");

                $stmt->execute([$contactId]);

                $contact = $stmt->fetch();

                if (!$contact) {

                    $error = "The selected contact does not exist.";

                } else {

                    /* -----------------------------------------
                       AUTOMATIC RECIPIENT ADDRESS
                       ----------------------------------------- */

                    if ($recipientAddress === "") {

                        if ($channel === "SMS") {

                            $recipientAddress =
                                $contact["phone"] ?? "";

                        } elseif ($channel === "Email") {

                            $recipientAddress =
                                $contact["email"] ?? "";

                        } elseif ($channel === "App") {

                            $recipientAddress =
                                $contact["device_token"] ?? "";
                        }
                    }

                    /* -----------------------------------------
                       SENT TIME
                       ----------------------------------------- */

                    $sentAt = null;

                    if (
                        $status === "Sent" ||
                        $status === "Delivered"
                    ) {

                        $sentAt =
                            date("Y-m-d H:i:s");
                    }

                    /* -----------------------------------------
                       ADD MESSAGE
                       ----------------------------------------- */

                    if ($action === "add") {

                        $stmt = $pdo->prepare("
                            INSERT INTO messages
                            (
                                campaign_id,
                                contact_id,
                                channel,
                                recipient_address,
                                subject,
                                body,
                                sent_at,
                                status,
                                cost
                            )
                            VALUES
                            (
                                ?, ?, ?, ?, ?, ?, ?, ?, ?
                            )
                        ");

                        $stmt->execute([

                            $campaignId,

                            $contactId,

                            $channel,

                            $recipientAddress,

                            $subject !== ""
                                ? $subject
                                : null,

                            $body,

                            $sentAt,

                            $status,

                            $cost
                        ]);

                        header(
                            "Location: messages.php?success=added"
                        );

                        exit;
                    }

                    /* -----------------------------------------
                       UPDATE MESSAGE
                       ----------------------------------------- */

                    if ($action === "edit") {

                        $stmt = $pdo->prepare("
                            UPDATE messages
                            SET
                                campaign_id = ?,
                                contact_id = ?,
                                channel = ?,
                                recipient_address = ?,
                                subject = ?,
                                body = ?,
                                sent_at = ?,
                                status = ?,
                                cost = ?,
                                updated_at =
                                    CURRENT_TIMESTAMP
                            WHERE message_id = ?
                        ");

                        $stmt->execute([

                            $campaignId,

                            $contactId,

                            $channel,

                            $recipientAddress,

                            $subject !== ""
                                ? $subject
                                : null,

                            $body,

                            $sentAt,

                            $status,

                            $cost,

                            $messageId
                        ]);

                        header(
                            "Location: messages.php?success=updated"
                        );

                        exit;
                    }
                }

            } catch (PDOException $e) {

                $error =
                    "Database error: " .
                    $e->getMessage();
            }
        }
    }
}

/* =========================================================
   LOAD CONTACTS
   ========================================================= */

try {

    $stmt = $pdo->query("
        SELECT
            contact_id,
            full_name,
            contact_type,
            phone,
            email
        FROM contacts
        ORDER BY full_name ASC
    ");

    $contacts = $stmt->fetchAll();

} catch (PDOException $e) {

    $contacts = [];

    $error = "Unable to load contacts.";
}

/* =========================================================
   LOAD CAMPAIGNS
   ========================================================= */

try {

    $stmt = $pdo->query("
        SELECT
            campaign_id,
            campaign_name,
            channel,
            status
        FROM campaigns
        ORDER BY campaign_id DESC
    ");

    $campaigns = $stmt->fetchAll();

} catch (PDOException $e) {

    $campaigns = [];
}

/* =========================================================
   SEARCH AND FILTER
   ========================================================= */

$search = trim(
    $_GET["search"] ?? ""
);

$channelFilter =
    $_GET["channel"] ?? "";

$statusFilter =
    $_GET["status"] ?? "";

$where = [];

$params = [];

/* ---------------------------------------------------------
   SEARCH
   --------------------------------------------------------- */

if ($search !== "") {

    $where[] = "
        (
            m.recipient_address LIKE ?
            OR m.subject LIKE ?
            OR m.body LIKE ?
            OR c.full_name LIKE ?
            OR ca.campaign_name LIKE ?
        )
    ";

    $searchValue =
        "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}

/* ---------------------------------------------------------
   CHANNEL FILTER
   --------------------------------------------------------- */

if (
    in_array(
        $channelFilter,
        ["SMS", "Email", "App"]
    )
) {

    $where[] =
        "m.channel = ?";

    $params[] =
        $channelFilter;
}

/* ---------------------------------------------------------
   STATUS FILTER
   --------------------------------------------------------- */

if (
    in_array(
        $statusFilter,
        [
            "Queued",
            "Sent",
            "Delivered",
            "Failed",
            "Rejected"
        ]
    )
) {

    $where[] =
        "m.status = ?";

    $params[] =
        $statusFilter;
}

/* =========================================================
   WHERE STATEMENT
   ========================================================= */

$whereSQL = "";

if (count($where) > 0) {

    $whereSQL =
        "WHERE " .
        implode(" AND ", $where);
}

/* =========================================================
   LOAD MESSAGES
   ========================================================= */

try {

    $sql = "

        SELECT

            m.message_id,

            m.campaign_id,

            m.contact_id,

            m.channel,

            m.recipient_address,

            m.subject,

            m.body,

            m.queued_at,

            m.sent_at,

            m.status,

            m.cost,

            m.created_at,

            m.updated_at,

            c.full_name AS contact_name,

            ca.campaign_name

        FROM messages m

        LEFT JOIN contacts c
            ON m.contact_id = c.contact_id

        LEFT JOIN campaigns ca
            ON m.campaign_id = ca.campaign_id

        $whereSQL

        ORDER BY m.message_id DESC

    ";

    $stmt =
        $pdo->prepare($sql);

    $stmt->execute($params);

    $messages =
        $stmt->fetchAll();

} catch (PDOException $e) {

    $messages = [];

    $error =
        "Unable to load messages: " .
        $e->getMessage();
}

/* =========================================================
   STATISTICS
   ========================================================= */

try {

    $totalMessages = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
        ")
        ->fetchColumn();


    $queuedMessages = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Queued'
        ")
        ->fetchColumn();


    $sentMessages = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Sent'
        ")
        ->fetchColumn();


    $deliveredMessages = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Delivered'
        ")
        ->fetchColumn();


    $failedMessages = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Failed'
        ")
        ->fetchColumn();

} catch (PDOException $e) {

    $totalMessages = 0;

    $queuedMessages = 0;

    $sentMessages = 0;

    $deliveredMessages = 0;

    $failedMessages = 0;
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Messages | Precious Moments Schools
</title>

<style>

/* =========================================================
   GENERAL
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
        4px 0 15px
        rgba(0,0,0,0.10);

    overflow-y: auto;
}


/* =========================================================
   LOGO AREA
   ========================================================= */

.logo-area {

    text-align: center;

    padding-bottom: 25px;

    border-bottom:
        1px solid
        rgba(255,255,255,0.15);
}

.logo {

    width: 65px;

    height: 65px;

    margin: auto;

    margin-bottom: 12px;

    border-radius: 50%;

    background: #d4af37;

    color: #071b36;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 25px;

    font-weight: bold;

    border:
        4px solid
        rgba(255,255,255,0.85);

    box-shadow:
        0 5px 15px
        rgba(0,0,0,0.25);
}

.logo-area h2 {

    font-size: 18px;

    color: #ffffff;

    margin-bottom: 5px;
}

.logo-area p {

    font-size: 11px;

    line-height: 1.5;

    color: #b9cbe1;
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

    color: #d9e4f1;

    padding: 12px 14px;

    margin-bottom: 7px;

    border-radius: 9px;

    font-size: 14px;

    transition: 0.2s;
}

.nav a:hover {

    background:
        rgba(212,175,55,0.15);

    color: #ffffff;
}

.nav a.active {

    background: #d4af37;

    color: #071b36;

    font-weight: bold;

    box-shadow:
        0 4px 10px
        rgba(212,175,55,0.25);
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

    font-size: 27px;

    color: #071b36;

    margin-bottom: 5px;
}

.page-title p {

    color: #6b7280;

    font-size: 13px;
}

.user-box {

    background: white;

    padding: 10px 15px;

    border-radius: 10px;

    border-left:
        4px solid #d4af37;

    box-shadow:
        0 4px 15px
        rgba(15,23,42,0.06);
}

.user-box strong {

    color: #071b36;

    font-size: 14px;
}

.user-box small {

    display: block;

    color: #7b8794;

    margin-top: 3px;
}


/* =========================================================
   ALERTS
   ========================================================= */

.alert {

    padding: 13px 16px;

    border-radius: 8px;

    margin-bottom: 20px;

    font-size: 14px;
}

.success {

    background: #e7f7ed;

    color: #176b3a;

    border:
        1px solid #b8e4c8;
}

.error {

    background: #fdeaea;

    color: #a52626;

    border:
        1px solid #f1b8b8;
}


/* =========================================================
   STATISTICS
   ========================================================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(5, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}

.stat-card {

    background: white;

    padding: 20px;

    border-radius: 12px;

    border-top:
        4px solid #d4af37;

    box-shadow:
        0 5px 18px
        rgba(15,23,42,0.06);
}

.stat-card .icon {

    font-size: 25px;

    margin-bottom: 10px;
}

.stat-card h3 {

    color: #071b36;

    font-size: 27px;

    margin-bottom: 4px;
}

.stat-card p {

    color: #6b7280;

    font-size: 13px;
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
        rgba(212,175,55,0.12);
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

    background: #d4af37;

    color: #071b36;
}

.btn-gold:hover {

    background: #bd9828;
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

    color: #7b8794;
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

    background: #f3f6fa;

    color: #31445c;

    font-size: 12px;

    text-align: left;

    padding: 13px 14px;

    white-space: nowrap;

    border-bottom:
        2px solid #d4af37;
}

td {

    padding: 14px;

    border-top:
        1px solid #edf0f4;

    font-size: 12px;

    vertical-align: top;
}

tr:hover td {

    background: #fffdf4;
}

.message-body {

    max-width: 300px;

    line-height: 1.5;

    color: #596579;
}

.recipient {

    font-weight: bold;

    color: #0b4f8a;
}

.contact-name {

    font-weight: bold;

    color: #071b36;
}

.small-text {

    font-size: 11px;

    color: #7b8794;

    margin-top: 4px;
}


/* =========================================================
   BADGES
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

    background: #e6f2ff;

    color: #07559c;
}

.badge-email {

    background: #fff4d8;

    color: #8a6400;
}

.badge-app {

    background: #e8eafa;

    color: #454b8a;
}

.status-queued {

    background: #fff4d8;

    color: #8a6400;
}

.status-sent {

    background: #e5f0ff;

    color: #155da0;
}

.status-delivered {

    background: #e4f7ea;

    color: #18723d;
}

.status-failed,
.status-rejected {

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

    background: #e7f0fb;

    color: #145b91;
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
        rgba(4,16,35,0.68);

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

    font-size: 25px;

    cursor: pointer;

    color: #d4af37;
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
.form-group select,
.form-group textarea {

    padding: 11px;

    border:
        1px solid #d5dde7;

    border-radius: 8px;

    outline: none;

    font-family: inherit;

    font-size: 13px;
}

.form-group textarea {

    min-height: 130px;

    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {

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

@media (max-width: 1100px) {

    .stats {

        grid-template-columns:
            repeat(3, 1fr);
    }
}

@media (max-width: 800px) {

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
     ===================================================== -->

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


        <?php if ($role === "Administrator"): ?>

            <!-- ================= ADMIN ================= -->

            <a href="admin_dashboard.php">

                <span class="nav-icon">
                    🏠
                </span>

                Dashboard

            </a>


            <a href="users.php">

                <span class="nav-icon">
                    👥
                </span>

                Users

            </a>


            <a href="contacts.php">

                <span class="nav-icon">
                    📞
                </span>

                Contacts

            </a>


            <a href="classes.php">

                <span class="nav-icon">
                    🏫
                </span>

                Classes

            </a>


            <a href="announcements.php">

                <span class="nav-icon">
                    📢
                </span>

                Announcements

            </a>


            <a
                href="messages.php"
                class="active"
            >

                <span class="nav-icon">
                    💬
                </span>

                Messages

            </a>


            <a href="campaigns.php">

                <span class="nav-icon">
                    📣
                </span>

                Campaigns

            </a>


            <a href="emergency_alerts.php">

                <span class="nav-icon">
                    🚨
                </span>

                Emergency Alerts

            </a>


            <a href="settings.php">

                <span class="nav-icon">
                    ⚙
                </span>

                Settings

            </a>


            <a href="logout.php">

                <span class="nav-icon">
                    🚪
                </span>

                Logout

            </a>


        <?php elseif ($role === "Communication Officer"): ?>

            <!-- ============ COMMUNICATION OFFICER ============ -->

            <a href="communication_dashboard.php">

                <span class="nav-icon">
                    🏠
                </span>

                Dashboard

            </a>


            <a href="announcements.php">

                <span class="nav-icon">
                    📢
                </span>

                Announcements

            </a>


            <a
                href="messages.php"
                class="active"
            >

                <span class="nav-icon">
                    💬
                </span>

                Messages

            </a>


            <a href="campaigns.php">

                <span class="nav-icon">
                    📣
                </span>

                Campaigns

            </a>


            <a href="emergency_alerts.php">

                <span class="nav-icon">
                    🚨
                </span>

                Emergency Alerts

            </a>


            <a href="logout.php">

                <span class="nav-icon">
                    🚪
                </span>

                Logout

            </a>


        <?php elseif ($role === "Bursar"): ?>

            <!-- ================= BURSAR ================= -->

            <a href="bursar_dashboard.php">

                <span class="nav-icon">
                    🏠
                </span>

                Dashboard

            </a>


            <a
                href="messages.php"
                class="active"
            >

                <span class="nav-icon">
                    💬
                </span>

                Messages

            </a>


            <a href="logout.php">

                <span class="nav-icon">
                    🚪
                </span>

                Logout

            </a>

        <?php endif; ?>


    </div>

</div>


<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="page-title">

            <h1>
                Messages
            </h1>

            <p>
                Manage and monitor school communication messages.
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

                <?php
                echo htmlspecialchars(
                    $role
                );
                ?>

            </small>

        </div>

    </div>


    <!-- =================================================
         ALERTS
         ================================================= -->

    <?php if ($message !== ""): ?>

        <div class="alert success">

            ✓

            <?php
            echo htmlspecialchars(
                $message
            );
            ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">

            ⚠

            <?php
            echo htmlspecialchars(
                $error
            );
            ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         STATISTICS
         ================================================= -->

    <div class="stats">


        <div class="stat-card">

            <div class="icon">
                💬
            </div>

            <h3>
                <?php echo $totalMessages; ?>
            </h3>

            <p>
                Total Messages
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                ⏳
            </div>

            <h3>
                <?php echo $queuedMessages; ?>
            </h3>

            <p>
                Queued Messages
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                📤
            </div>

            <h3>
                <?php echo $sentMessages; ?>
            </h3>

            <p>
                Sent Messages
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                ✓
            </div>

            <h3>
                <?php echo $deliveredMessages; ?>
            </h3>

            <p>
                Delivered Messages
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">
                ⚠
            </div>

            <h3>
                <?php echo $failedMessages; ?>
            </h3>

            <p>
                Failed Messages
            </p>

        </div>


    </div>


    <!-- =================================================
         SEARCH / FILTER
         ================================================= -->

    <form
        method="GET"
        class="toolbar"
    >


        <div class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search recipient, contact, subject or message..."
                value="<?php
                    echo htmlspecialchars(
                        $search
                    );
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
                value="Queued"
                <?php
                echo $statusFilter === "Queued"
                    ? "selected"
                    : "";
                ?>
            >
                Queued
            </option>

            <option
                value="Sent"
                <?php
                echo $statusFilter === "Sent"
                    ? "selected"
                    : "";
                ?>
            >
                Sent
            </option>

            <option
                value="Delivered"
                <?php
                echo $statusFilter === "Delivered"
                    ? "selected"
                    : "";
                ?>
            >
                Delivered
            </option>

            <option
                value="Failed"
                <?php
                echo $statusFilter === "Failed"
                    ? "selected"
                    : "";
                ?>
            >
                Failed
            </option>

            <option
                value="Rejected"
                <?php
                echo $statusFilter === "Rejected"
                    ? "selected"
                    : "";
                ?>
            >
                Rejected
            </option>

        </select>


        <button
            type="submit"
            class="btn btn-blue"
        >
            Search
        </button>


        <a
            href="messages.php"
            class="btn btn-gray"
        >
            Reset
        </a>


        <?php if ($canManageMessages): ?>

            <button
                type="button"
                class="btn btn-gold"
                onclick="openAddModal()"
            >
                + New Message
            </button>

        <?php endif; ?>


    </form>


    <!-- =================================================
         MESSAGE TABLE
         ================================================= -->

    <div class="table-card">


        <div class="table-header">

            <h2>
                Message Records
            </h2>

            <span>

                <?php
                echo count($messages);
                ?>
                record(s) displayed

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
                            CONTACT
                        </th>

                        <th>
                            CHANNEL
                        </th>

                        <th>
                            RECIPIENT
                        </th>

                        <th>
                            SUBJECT
                        </th>

                        <th>
                            MESSAGE
                        </th>

                        <th>
                            STATUS
                        </th>

                        <th>
                            SENT AT
                        </th>

                        <th>
                            COST
                        </th>


                        <?php if ($canManageMessages): ?>

                            <th>
                                ACTIONS
                            </th>

                        <?php endif; ?>


                    </tr>

                </thead>


                <tbody>


                <?php if (count($messages) > 0): ?>


                    <?php foreach ($messages as $row): ?>


                        <tr>


                            <!-- ID -->

                            <td>

                                #
                                <?php
                                echo (int)
                                    $row["message_id"];
                                ?>

                            </td>


                            <!-- CONTACT -->

                            <td>

                                <div class="contact-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $row["contact_name"]
                                        ??
                                        "Unknown Contact"
                                    );

                                    ?>

                                </div>


                                <?php
                                if (
                                    !empty(
                                        $row["campaign_name"]
                                    )
                                ):
                                ?>

                                    <div class="small-text">

                                        Campaign:

                                        <?php

                                        echo htmlspecialchars(
                                            $row[
                                                "campaign_name"
                                            ]
                                        );

                                        ?>

                                    </div>

                                <?php endif; ?>

                            </td>


                            <!-- CHANNEL -->

                            <td>


                                <?php
                                if (
                                    $row["channel"]
                                    === "SMS"
                                ):
                                ?>

                                    <span
                                        class="badge badge-sms"
                                    >
                                        SMS
                                    </span>


                                <?php
                                elseif (
                                    $row["channel"]
                                    === "Email"
                                ):
                                ?>

                                    <span
                                        class="badge badge-email"
                                    >
                                        Email
                                    </span>


                                <?php else: ?>

                                    <span
                                        class="badge badge-app"
                                    >
                                        App
                                    </span>

                                <?php endif; ?>


                            </td>


                            <!-- RECIPIENT -->

                            <td>

                                <span class="recipient">

                                    <?php

                                    echo htmlspecialchars(
                                        $row[
                                            "recipient_address"
                                        ]
                                    );

                                    ?>

                                </span>

                            </td>


                            <!-- SUBJECT -->

                            <td>

                                <?php

                                echo !empty(
                                    $row["subject"]
                                )

                                    ? htmlspecialchars(
                                        $row["subject"]
                                    )

                                    : "—";

                                ?>

                            </td>


                            <!-- MESSAGE -->

                            <td>

                                <div class="message-body">

                                    <?php

                                    $body =
                                        $row["body"];

                                    if (
                                        strlen($body)
                                        > 100
                                    ) {

                                        echo htmlspecialchars(
                                            substr(
                                                $body,
                                                0,
                                                100
                                            )
                                        ) . "...";

                                    } else {

                                        echo htmlspecialchars(
                                            $body
                                        );
                                    }

                                    ?>

                                </div>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span
                                    class="
                                        badge
                                        status-<?php
                                            echo strtolower(
                                                $row["status"]
                                            );
                                        ?>
                                    "
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $row["status"]
                                    );

                                    ?>

                                </span>

                            </td>


                            <!-- SENT AT -->

                            <td>

                                <?php

                                if (
                                    !empty(
                                        $row["sent_at"]
                                    )
                                ) {

                                    echo htmlspecialchars(
                                        date(
                                            "d M Y, H:i",
                                            strtotime(
                                                $row["sent_at"]
                                            )
                                        )
                                    );

                                } else {

                                    echo "Not sent";
                                }

                                ?>

                            </td>


                            <!-- COST -->

                            <td>

                                UGX

                                <?php

                                echo number_format(
                                    (float)
                                    $row["cost"],
                                    2
                                );

                                ?>

                            </td>


                            <!-- ACTIONS -->

                            <?php
                            if ($canManageMessages):
                            ?>

                                <td>

                                    <div class="actions">


                                        <a
                                            href="#"
                                            class="action-btn edit"
                                            onclick='openEditModal(
                                                <?php

                                                echo json_encode([
                                                    "message_id"
                                                        => $row[
                                                            "message_id"
                                                        ],

                                                    "campaign_id"
                                                        => $row[
                                                            "campaign_id"
                                                        ],

                                                    "contact_id"
                                                        => $row[
                                                            "contact_id"
                                                        ],

                                                    "channel"
                                                        => $row[
                                                            "channel"
                                                        ],

                                                    "recipient_address"
                                                        => $row[
                                                            "recipient_address"
                                                        ],

                                                    "subject"
                                                        => $row[
                                                            "subject"
                                                        ],

                                                    "body"
                                                        => $row[
                                                            "body"
                                                        ],

                                                    "status"
                                                        => $row[
                                                            "status"
                                                        ],

                                                    "cost"
                                                        => $row[
                                                            "cost"
                                                        ]
                                                ]);

                                                ?>);
                                                return false;
                                            '
                                        >

                                            Edit

                                        </a>


                                        <a
                                            href="
                                                messages.php?delete=<?php
                                                echo (int)
                                                    $row[
                                                        "message_id"
                                                    ];
                                                ?>
                                            "
                                            class="action-btn delete"
                                            onclick="
                                                return confirm(
                                                    'Are you sure you want to delete this message?'
                                                );
                                            "
                                        >

                                            Delete

                                        </a>


                                    </div>

                                </td>

                            <?php endif; ?>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="<?php
                                echo $canManageMessages
                                    ? 10
                                    : 9;
                            ?>"
                            style="
                                text-align:center;
                                padding:45px;
                                color:#7b8794;
                            "
                        >

                            <div
                                style="
                                    font-size:35px;
                                "
                            >
                                💬
                            </div>

                            <p
                                style="
                                    margin-top:10px;
                                "
                            >
                                No messages found.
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
     ADD / EDIT MODAL
     ONLY VISIBLE TO ADMINISTRATOR AND
     COMMUNICATION OFFICER
     ===================================================== -->

<?php if ($canManageMessages): ?>

<div
    class="modal"
    id="messageModal"
>

    <div class="modal-box">


        <div class="modal-header">

            <h2 id="modalTitle">
                Add New Message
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
            id="messageForm"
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
                    name="message_id"
                    id="messageId"
                    value=""
                >


                <div class="form-grid">


                    <!-- CONTACT -->

                    <div class="form-group">

                        <label>
                            Contact *
                        </label>

                        <select
                            name="contact_id"
                            id="contactId"
                            required
                            onchange="updateRecipient()"
                        >

                            <option value="">
                                Select Contact
                            </option>


                            <?php foreach (
                                $contacts
                                as $contact
                            ): ?>


                                <option
                                    value="<?php
                                        echo (int)
                                            $contact[
                                                "contact_id"
                                            ];
                                    ?>"
                                    data-phone="<?php
                                        echo htmlspecialchars(
                                            $contact["phone"]
                                            ?? "",
                                            ENT_QUOTES
                                        );
                                    ?>"
                                    data-email="<?php
                                        echo htmlspecialchars(
                                            $contact["email"]
                                            ?? "",
                                            ENT_QUOTES
                                        );
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $contact[
                                            "full_name"
                                        ]
                                    );

                                    ?>

                                    —

                                    <?php

                                    echo htmlspecialchars(
                                        $contact[
                                            "contact_type"
                                        ]
                                    );

                                    ?>

                                </option>


                            <?php endforeach; ?>


                        </select>

                    </div>


                    <!-- CAMPAIGN -->

                    <div class="form-group">

                        <label>
                            Campaign
                        </label>

                        <select
                            name="campaign_id"
                            id="campaignId"
                        >

                            <option value="">
                                No Campaign
                            </option>


                            <?php foreach (
                                $campaigns
                                as $campaign
                            ): ?>


                                <option
                                    value="<?php
                                        echo (int)
                                            $campaign[
                                                "campaign_id"
                                            ];
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $campaign[
                                            "campaign_name"
                                        ]
                                    );

                                    ?>

                                </option>


                            <?php endforeach; ?>


                        </select>

                    </div>


                    <!-- CHANNEL -->

                    <div class="form-group">

                        <label>
                            Channel *
                        </label>

                        <select
                            name="channel"
                            id="channel"
                            required
                            onchange="updateRecipient()"
                        >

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

                    </div>


                    <!-- RECIPIENT -->

                    <div class="form-group">

                        <label>
                            Recipient Address
                        </label>

                        <input
                            type="text"
                            name="recipient_address"
                            id="recipientAddress"
                            placeholder="Automatically filled from contact"
                        >

                        <div class="form-note">

                            SMS uses the contact phone
                            number.

                            Email uses the contact email.

                        </div>

                    </div>


                    <!-- SUBJECT -->

                    <div class="form-group full">

                        <label>
                            Subject
                        </label>

                        <input
                            type="text"
                            name="subject"
                            id="subject"
                            maxlength="120"
                            placeholder="Enter email subject if required"
                        >

                    </div>


                    <!-- BODY -->

                    <div class="form-group full">

                        <label>
                            Message Body *
                        </label>

                        <textarea
                            name="body"
                            id="body"
                            required
                            placeholder="Write the school communication message here..."
                        ></textarea>

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label>
                            Status *
                        </label>

                        <select
                            name="status"
                            id="status"
                            required
                        >

                            <option value="Queued">
                                Queued
                            </option>

                            <option value="Sent">
                                Sent
                            </option>

                            <option value="Delivered">
                                Delivered
                            </option>

                            <option value="Failed">
                                Failed
                            </option>

                            <option value="Rejected">
                                Rejected
                            </option>

                        </select>

                    </div>


                    <!-- COST -->

                    <div class="form-group">

                        <label>
                            Cost (UGX)
                        </label>

                        <input
                            type="number"
                            name="cost"
                            id="cost"
                            step="0.01"
                            min="0"
                            value="0.00"
                        >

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
                        Add Message
                    </button>


                </div>


            </div>

        </form>

    </div>

</div>

<?php endif; ?>


<!-- =====================================================
     JAVASCRIPT
     ===================================================== -->

<?php if ($canManageMessages): ?>

<script>

/* =========================================================
   OPEN ADD MODAL
   ========================================================= */

function openAddModal() {

    document.getElementById(
        "messageModal"
    ).style.display = "block";


    document.getElementById(
        "modalTitle"
    ).innerText =
        "Add New Message";


    document.getElementById(
        "formAction"
    ).value =
        "add";


    document.getElementById(
        "messageId"
    ).value =
        "";


    document.getElementById(
        "messageForm"
    ).reset();


    document.getElementById(
        "channel"
    ).value =
        "SMS";


    document.getElementById(
        "status"
    ).value =
        "Queued";


    document.getElementById(
        "cost"
    ).value =
        "0.00";


    document.getElementById(
        "submitButton"
    ).innerText =
        "Add Message";


    updateRecipient();
}


/* =========================================================
   OPEN EDIT MODAL
   ========================================================= */

function openEditModal(data) {

    document.getElementById(
        "messageModal"
    ).style.display =
        "block";


    document.getElementById(
        "modalTitle"
    ).innerText =
        "Edit Message";


    document.getElementById(
        "formAction"
    ).value =
        "edit";


    document.getElementById(
        "messageId"
    ).value =
        data.message_id;


    document.getElementById(
        "contactId"
    ).value =
        data.contact_id;


    document.getElementById(
        "campaignId"
    ).value =
        data.campaign_id ?? "";


    document.getElementById(
        "channel"
    ).value =
        data.channel;


    document.getElementById(
        "recipientAddress"
    ).value =
        data.recipient_address ?? "";


    document.getElementById(
        "subject"
    ).value =
        data.subject ?? "";


    document.getElementById(
        "body"
    ).value =
        data.body ?? "";


    document.getElementById(
        "status"
    ).value =
        data.status;


    document.getElementById(
        "cost"
    ).value =
        data.cost ?? "0.00";


    document.getElementById(
        "submitButton"
    ).innerText =
        "Update Message";


    updateRecipient();
}


/* =========================================================
   CLOSE MODAL
   ========================================================= */

function closeModal() {

    document.getElementById(
        "messageModal"
    ).style.display =
        "none";
}


/* =========================================================
   AUTO-FILL RECIPIENT
   ========================================================= */

function updateRecipient() {

    const contactSelect =
        document.getElementById(
            "contactId"
        );

    const channel =
        document.getElementById(
            "channel"
        ).value;

    const recipient =
        document.getElementById(
            "recipientAddress"
        );


    if (!contactSelect.value) {

        return;
    }


    const selected =
        contactSelect.options[
            contactSelect.selectedIndex
        ];


    const phone =
        selected.getAttribute(
            "data-phone"
        ) || "";


    const email =
        selected.getAttribute(
            "data-email"
        ) || "";


    if (channel === "SMS") {

        recipient.value =
            phone;

    } else if (channel === "Email") {

        recipient.value =
            email;

    } else {

        recipient.value = "";
    }
}


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
   ========================================================= */

window.onclick =
function(event) {

    const modal =
        document.getElementById(
            "messageModal"
        );

    if (
        event.target === modal
    ) {

        closeModal();
    }
};

</script>

<?php endif; ?>


</body>

</html>
```

<?php
session_start();
require_once "database.php";

/* =========================================================
   SECURITY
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
    die("Access denied. Only administrators and communication officers can manage emergency alerts.");

}

$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";
$userId = $_SESSION["user_id"];

/* =========================================================
   ALERT TYPES
========================================================= */

$alertTypes = [
    "Weather",
    "Security",
    "Health",
    "Fire",
    "Closure",
    "Other"
];

/* =========================================================
   HELPER
========================================================= */

function redirectWithMessage($message)
{
    header("Location: emergency_alerts.php?success=" . urlencode($message));
    exit;
}

/* =========================================================
   ADD ALERT
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {

    $alertType = trim($_POST["alert_type"] ?? "");
    $message = trim($_POST["message"] ?? "");
    $issuedAtInput = trim($_POST["issued_at"] ?? "");
    $recipientsCount = (int)($_POST["recipients_count"] ?? 0);
    $isResolved = isset($_POST["is_resolved"]) ? 1 : 0;

    if (!in_array($alertType, $alertTypes, true)) {
        die("Invalid alert type.");
    }

    if ($message === "") {
        die("Alert message is required.");
    }

    if (strlen($message) > 320) {
        die("Alert message cannot exceed 320 characters.");
    }

    if ($recipientsCount < 0) {
        $recipientsCount = 0;
    }

    if ($issuedAtInput !== "") {
        $issuedAt = date(
            "Y-m-d H:i:s",
            strtotime($issuedAtInput)
        );
    } else {
        $issuedAt = date("Y-m-d H:i:s");
    }

    $sql = "INSERT INTO emergency_alerts
            (
                alert_type,
                message,
                issued_at,
                issued_by,
                recipients_count,
                is_resolved
            )
            VALUES
            (
                :alert_type,
                :message,
                :issued_at,
                :issued_by,
                :recipients_count,
                :is_resolved
            )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":alert_type" => $alertType,
        ":message" => $message,
        ":issued_at" => $issuedAt,
        ":issued_by" => $userId,
        ":recipients_count" => $recipientsCount,
        ":is_resolved" => $isResolved
    ]);

    redirectWithMessage("Emergency alert added successfully.");
}

/* =========================================================
   EDIT ALERT
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "edit") {

    $alertId = (int)($_POST["alert_id"] ?? 0);
    $alertType = trim($_POST["alert_type"] ?? "");
    $message = trim($_POST["message"] ?? "");
    $issuedAtInput = trim($_POST["issued_at"] ?? "");
    $recipientsCount = (int)($_POST["recipients_count"] ?? 0);
    $isResolved = isset($_POST["is_resolved"]) ? 1 : 0;

    if ($alertId <= 0) {
        die("Invalid alert ID.");
    }

    if (!in_array($alertType, $alertTypes, true)) {
        die("Invalid alert type.");
    }

    if ($message === "") {
        die("Alert message is required.");
    }

    if (strlen($message) > 320) {
        die("Alert message cannot exceed 320 characters.");
    }

    if ($recipientsCount < 0) {
        $recipientsCount = 0;
    }

    if ($issuedAtInput !== "") {
        $issuedAt = date(
            "Y-m-d H:i:s",
            strtotime($issuedAtInput)
        );
    } else {
        $issuedAt = date("Y-m-d H:i:s");
    }

    $sql = "UPDATE emergency_alerts
            SET
                alert_type = :alert_type,
                message = :message,
                issued_at = :issued_at,
                issued_by = :issued_by,
                recipients_count = :recipients_count,
                is_resolved = :is_resolved,
                updated_at = NOW()
            WHERE alert_id = :alert_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":alert_type" => $alertType,
        ":message" => $message,
        ":issued_at" => $issuedAt,
        ":issued_by" => $userId,
        ":recipients_count" => $recipientsCount,
        ":is_resolved" => $isResolved,
        ":alert_id" => $alertId
    ]);

    redirectWithMessage("Emergency alert updated successfully.");
}

/* =========================================================
   DELETE ALERT
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {

    $alertId = (int)($_POST["alert_id"] ?? 0);

    if ($alertId > 0) {

        $stmt = $pdo->prepare(
            "DELETE FROM emergency_alerts WHERE alert_id = :alert_id"
        );

        $stmt->execute([
            ":alert_id" => $alertId
        ]);
    }

    redirectWithMessage("Emergency alert deleted successfully.");
}

/* =========================================================
   TOGGLE RESOLVED / ACTIVE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "toggle_resolved") {

    $alertId = (int)($_POST["alert_id"] ?? 0);

    if ($alertId > 0) {

        $stmt = $pdo->prepare(
            "UPDATE emergency_alerts
             SET
                is_resolved = NOT is_resolved,
                updated_at = NOW()
             WHERE alert_id = :alert_id"
        );

        $stmt->execute([
            ":alert_id" => $alertId
        ]);
    }

    redirectWithMessage("Alert status updated.");
}

/* =========================================================
   SEARCH AND FILTER
========================================================= */

$search = trim($_GET["search"] ?? "");
$typeFilter = trim($_GET["type"] ?? "");
$statusFilter = trim($_GET["status"] ?? "");

$where = [];
$params = [];

if ($search !== "") {

    $where[] = "(ea.alert_type LIKE :search
                 OR ea.message LIKE :search)";

    $params[":search"] = "%" . $search . "%";
}

if ($typeFilter !== "" && in_array($typeFilter, $alertTypes, true)) {

    $where[] = "ea.alert_type = :type_filter";

    $params[":type_filter"] = $typeFilter;
}

if ($statusFilter === "active") {

    $where[] = "ea.is_resolved = 0";

} elseif ($statusFilter === "resolved") {

    $where[] = "ea.is_resolved = 1";
}

/* =========================================================
   BUILD WHERE
========================================================= */

$whereSQL = "";

if (!empty($where)) {
    $whereSQL = "WHERE " . implode(" AND ", $where);
}

/* =========================================================
   FETCH ALERTS
========================================================= */

$sql = "SELECT
            ea.*,
            u.full_name AS issuer_name
        FROM emergency_alerts ea
        LEFT JOIN users u
            ON ea.issued_by = u.user_id
        $whereSQL
        ORDER BY ea.issued_at DESC, ea.alert_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$alerts = $stmt->fetchAll();

/* =========================================================
   STATISTICS
========================================================= */

$totalAlerts = (int)$pdo
    ->query("SELECT COUNT(*) FROM emergency_alerts")
    ->fetchColumn();

$activeAlerts = (int)$pdo
    ->query(
        "SELECT COUNT(*)
         FROM emergency_alerts
         WHERE is_resolved = 0"
    )
    ->fetchColumn();

$resolvedAlerts = (int)$pdo
    ->query(
        "SELECT COUNT(*)
         FROM emergency_alerts
         WHERE is_resolved = 1"
    )
    ->fetchColumn();

$criticalAlerts = (int)$pdo
    ->query(
        "SELECT COUNT(*)
         FROM emergency_alerts
         WHERE alert_type IN ('Security','Fire')
           AND is_resolved = 0"
    )
    ->fetchColumn();

/* =========================================================
   SUCCESS MESSAGE
========================================================= */

$successMessage = $_GET["success"] ?? "";

/* =========================================================
   CURRENT DATETIME FOR FORM
========================================================= */

$currentDateTime = date("Y-m-d\TH:i");

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Emergency Alerts | Precious Moments Schools</title>

<style>

/* =========================================================
   GENERAL
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: #edf2f7;
    color: #172b4d;
}

button,
input,
select,
textarea {
    font-family: inherit;
}

/* =========================================================
   LAYOUT
========================================================= */

.wrapper {
    display: flex;
    min-height: 100vh;
}

/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {
    width: 260px;
    background: #0b1f3a;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    overflow-y: auto;
    box-shadow: 5px 0 20px rgba(0,0,0,0.15);
    z-index: 100;
}

.school-brand {
    padding: 25px 20px;
    text-align: center;
    border-bottom: 1px solid rgba(212,175,55,0.35);
}

.logo {
    width: 68px;
    height: 68px;
    margin: auto;
    border-radius: 50%;
    background: linear-gradient(135deg, #d4af37, #f3d675);
    color: #0b1f3a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
    font-weight: 800;
    border: 4px solid rgba(255,255,255,0.9);
    box-shadow: 0 5px 18px rgba(212,175,55,0.35);
}

.school-brand h2 {
    margin-top: 13px;
    color: #f3d675;
    font-size: 18px;
    line-height: 1.3;
}

.school-brand p {
    color: #dbe5ef;
    font-size: 11px;
    margin-top: 6px;
    line-height: 1.4;
}

.menu-title {
    padding: 20px 20px 8px;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #d4af37;
    font-weight: 700;
}

.nav-menu {
    padding: 0 12px 20px;
}

.nav-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #dce6f2;
    padding: 13px 14px;
    margin-bottom: 5px;
    border-radius: 9px;
    font-size: 14px;
    transition: 0.25s;
}

.nav-menu a:hover {
    background: rgba(212,175,55,0.15);
    color: #f3d675;
    transform: translateX(3px);
}

.nav-menu a.active {
    background: linear-gradient(
        90deg,
        rgba(212,175,55,0.28),
        rgba(212,175,55,0.10)
    );
    color: #f3d675;
    border-left: 4px solid #d4af37;
}

.nav-icon {
    width: 23px;
    text-align: center;
    font-size: 17px;
}

/* =========================================================
   MAIN
========================================================= */

.main {
    margin-left: 260px;
    width: calc(100% - 260px);
    min-height: 100vh;
}

/* =========================================================
   TOPBAR
========================================================= */

.topbar {
    background: white;
    min-height: 75px;
    padding: 15px 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 3px solid #d4af37;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.page-title h1 {
    color: #0b1f3a;
    font-size: 25px;
}

.page-title p {
    color: #718096;
    font-size: 13px;
    margin-top: 4px;
}

.user-area {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar {
    width: 43px;
    height: 43px;
    border-radius: 50%;
    background: #d4af37;
    color: #0b1f3a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
}

.user-details {
    text-align: right;
}

.user-details strong {
    display: block;
    color: #172b4d;
    font-size: 14px;
}

.user-details span {
    font-size: 11px;
    color: #718096;
}

/* =========================================================
   CONTENT
========================================================= */

.content {
    padding: 28px 30px 40px;
}

/* =========================================================
   SUCCESS MESSAGE
========================================================= */

.success-message {
    background: #e7f7ed;
    border: 1px solid #8ed5a5;
    color: #196b35;
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 9px;
}

/* =========================================================
   PAGE HEADER
========================================================= */

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}

.page-header h2 {
    color: #0b1f3a;
    font-size: 23px;
}

.page-header p {
    color: #718096;
    font-size: 13px;
    margin-top: 5px;
}

.gold-btn {
    background: linear-gradient(135deg, #c9a227, #e4c34f);
    color: #0b1f3a;
    border: none;
    padding: 12px 18px;
    border-radius: 9px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 5px 12px rgba(201,162,39,0.25);
    transition: 0.25s;
}

.gold-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(201,162,39,0.35);
}

/* =========================================================
   STATS
========================================================= */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 13px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid #e1e8f0;
    border-top: 4px solid #d4af37;
    box-shadow: 0 5px 15px rgba(16,42,67,0.06);
}

.stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: rgba(212,175,55,0.16);
    color: #9b7911;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.stat-card h3 {
    color: #0b1f3a;
    font-size: 24px;
}

.stat-card p {
    color: #718096;
    font-size: 12px;
    margin-top: 3px;
}

/* =========================================================
   FILTER CARD
========================================================= */

.filter-card {
    background: white;
    padding: 18px;
    border-radius: 13px;
    margin-bottom: 22px;
    border: 1px solid #e1e8f0;
    box-shadow: 0 5px 15px rgba(16,42,67,0.05);
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 10px;
    align-items: end;
}

.form-group label {
    display: block;
    color: #52667d;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 6px;
}

.form-control {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #ccd6e0;
    border-radius: 8px;
    outline: none;
    background: white;
    color: #172b4d;
}

.form-control:focus {
    border-color: #d4af37;
    box-shadow: 0 0 0 3px rgba(212,175,55,0.13);
}

.filter-btn {
    background: #0b1f3a;
    color: white;
    border: none;
    padding: 11px 17px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
}

.clear-btn {
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 11px 17px;
    border-radius: 8px;
    border: 1px solid #ccd6e0;
    color: #52667d;
    background: white;
    font-size: 13px;
}

/* =========================================================
   TABLE CARD
========================================================= */

.table-card {
    background: white;
    border-radius: 13px;
    overflow: hidden;
    border: 1px solid #e1e8f0;
    box-shadow: 0 5px 15px rgba(16,42,67,0.05);
}

.table-header {
    padding: 18px 20px;
    border-bottom: 1px solid #e1e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.table-header h3 {
    color: #0b1f3a;
    font-size: 17px;
}

.table-header span {
    color: #718096;
    font-size: 12px;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

thead {
    background: #0b1f3a;
    color: white;
}

th {
    padding: 14px 12px;
    text-align: left;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf1f5;
    font-size: 13px;
    vertical-align: top;
}

tbody tr:hover {
    background: #fffdf4;
}

.alert-number {
    font-weight: 800;
    color: #c49b1c;
}

.alert-message {
    max-width: 310px;
    line-height: 1.45;
    color: #425466;
}

.type-badge,
.status-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
}

.type-badge {
    background: #fff4c7;
    color: #876b09;
    border: 1px solid #ead47c;
}

.type-security,
.type-fire {
    background: #ffe8e6;
    color: #a52720;
    border-color: #f2aaa5;
}

.type-health {
    background: #e5f6eb;
    color: #267344;
    border-color: #a7dcb8;
}

.type-weather {
    background: #e6f0ff;
    color: #24558d;
    border-color: #aec9ed;
}

.type-closure {
    background: #f2e9ff;
    color: #7043a0;
    border-color: #d5b9ef;
}

.status-active {
    background: #ffe7df;
    color: #a33a1d;
}

.status-resolved {
    background: #e4f6e9;
    color: #27733c;
}

.date-text {
    color: #52667d;
    white-space: nowrap;
}

.issuer {
    font-size: 12px;
    color: #718096;
}

/* =========================================================
   ACTION BUTTONS
========================================================= */

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.action-btn {
    border: none;
    padding: 7px 9px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 11px;
    font-weight: 700;
}

.edit-btn {
    background: #e7f0ff;
    color: #285b9e;
}

.resolve-btn {
    background: #e5f6eb;
    color: #267344;
}

.unresolve-btn {
    background: #fff4c7;
    color: #876b09;
}

.delete-btn {
    background: #ffe8e6;
    color: #a52720;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #718096;
}

.empty-state .icon {
    font-size: 42px;
    margin-bottom: 10px;
}

/* =========================================================
   MODAL
========================================================= */

.modal {
    display: none;
    position: fixed;
    z-index: 500;
    inset: 0;
    background: rgba(7,22,41,0.72);
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal.show {
    display: flex;
}

.modal-content {
    background: white;
    width: 100%;
    max-width: 650px;
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 15px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.modal-header {
    background: #0b1f3a;
    color: white;
    padding: 19px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 4px solid #d4af37;
}

.modal-header h3 {
    color: #f3d675;
}

.close-modal {
    background: transparent;
    border: none;
    color: white;
    font-size: 25px;
    cursor: pointer;
}

.modal-body {
    padding: 22px;
}

.modal-form-group {
    margin-bottom: 17px;
}

.modal-form-group label {
    display: block;
    color: #34495e;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 7px;
}

textarea.form-control {
    min-height: 125px;
    resize: vertical;
}

.char-count {
    text-align: right;
    color: #718096;
    font-size: 11px;
    margin-top: 4px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 8px;
}

.cancel-btn {
    background: #edf2f7;
    color: #52667d;
    border: none;
    padding: 11px 17px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
}

/* =========================================================
   CHECKBOX
========================================================= */

.checkbox-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 5px;
}

.checkbox-row input {
    width: 17px;
    height: 17px;
    accent-color: #d4af37;
}

.checkbox-row label {
    margin: 0;
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1100px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .filter-form {
        grid-template-columns: 1fr 1fr;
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
        padding: 15px 20px;
    }

    .content {
        padding: 20px;
    }
}

@media (max-width: 650px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .wrapper {
        display: block;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .user-area {
        width: 100%;
        justify-content: flex-start;
    }

    .user-details {
        text-align: left;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
}

</style>

</head>

<body>

<div class="wrapper">

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <aside class="sidebar">

        <div class="school-brand">

            <div class="logo">
                PM
            </div>

            <h2>Precious Moments Schools</h2>

            <p>
                School Communication<br>
                Notification System
            </p>

        </div>

        <div class="menu-title">
            Main Menu
        </div>

        <nav class="nav-menu">

            <a href="admin_dashboard.php">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="users.php">
                <span class="nav-icon">👥</span>
                Users
            </a>

            <a href="contacts.php">
                <span class="nav-icon">📇</span>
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

            <a href="campaigns.php">
                <span class="nav-icon">📣</span>
                Campaigns
            </a>

            <a href="emergency_alerts.php" class="active">
                <span class="nav-icon">🚨</span>
                Emergency Alerts
            </a>

            <div class="menu-title">
                Account
            </div>

            <a href="logout.php">
                <span class="nav-icon">🚪</span>
                Logout
            </a>

        </nav>

    </aside>


    <!-- =====================================================
         MAIN CONTENT
    ====================================================== -->

    <main class="main">

        <!-- TOPBAR -->

        <header class="topbar">

            <div class="page-title">

                <h1>Emergency Alerts</h1>

                <p>
                    Manage urgent school communication and alerts.
                </p>

            </div>

            <div class="user-area">

                <div class="user-details">

                    <strong>
                        <?= htmlspecialchars($loggedInFullName) ?>
                    </strong>

                    <span>
                        Administrator
                    </span>

                </div>

                <div class="user-avatar">
                    <?= strtoupper(substr($loggedInFullName, 0, 1)) ?>
                </div>

            </div>

        </header>


        <!-- CONTENT -->

        <section class="content">

            <?php if ($successMessage !== ""): ?>

                <div class="success-message">
                    <span>✓</span>
                    <?= htmlspecialchars($successMessage) ?>
                </div>

            <?php endif; ?>


            <!-- PAGE HEADER -->

            <div class="page-header">

                <div>

                    <h2>Emergency Alert Management</h2>

                    <p>
                        Create, monitor and manage important school alerts.
                    </p>

                </div>

                <button
                    type="button"
                    class="gold-btn"
                    onclick="openAddModal()"
                >
                    + Create Emergency Alert
                </button>

            </div>


            <!-- STATISTICS -->

            <div class="stats">

                <div class="stat-card">

                    <div class="stat-icon">
                        🚨
                    </div>

                    <div>
                        <h3><?= $totalAlerts ?></h3>
                        <p>Total Alerts</p>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-icon">
                        ⚠️
                    </div>

                    <div>
                        <h3><?= $activeAlerts ?></h3>
                        <p>Active Alerts</p>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-icon">
                        ✓
                    </div>

                    <div>
                        <h3><?= $resolvedAlerts ?></h3>
                        <p>Resolved Alerts</p>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-icon">
                        🔥
                    </div>

                    <div>
                        <h3><?= $criticalAlerts ?></h3>
                        <p>Active Security / Fire</p>
                    </div>

                </div>

            </div>


            <!-- FILTERS -->

            <div class="filter-card">

                <form method="GET" class="filter-form">

                    <div class="form-group">

                        <label>Search Alerts</label>

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search alert type or message..."
                            value="<?= htmlspecialchars($search) ?>"
                        >

                    </div>


                    <div class="form-group">

                        <label>Alert Type</label>

                        <select name="type" class="form-control">

                            <option value="">All Types</option>

                            <?php foreach ($alertTypes as $type): ?>

                                <option
                                    value="<?= htmlspecialchars($type) ?>"
                                    <?= $typeFilter === $type ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($type) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" class="form-control">

                            <option value="">All Statuses</option>

                            <option
                                value="active"
                                <?= $statusFilter === "active" ? "selected" : "" ?>
                            >
                                Active
                            </option>

                            <option
                                value="resolved"
                                <?= $statusFilter === "resolved" ? "selected" : "" ?>
                            >
                                Resolved
                            </option>

                        </select>

                    </div>


                    <button type="submit" class="filter-btn">
                        Search
                    </button>

                    <a href="emergency_alerts.php" class="clear-btn">
                        Clear
                    </a>

                </form>

            </div>


            <!-- ALERT TABLE -->

            <div class="table-card">

                <div class="table-header">

                    <h3>Emergency Alerts</h3>

                    <span>
                        <?= count($alerts) ?> record(s) displayed
                    </span>

                </div>


                <div class="table-container">

                    <?php if (empty($alerts)): ?>

                        <div class="empty-state">

                            <div class="icon">
                                🚨
                            </div>

                            <h3>No emergency alerts found</h3>

                            <p>
                                There are no alerts matching your search.
                            </p>

                        </div>

                    <?php else: ?>

                        <table>

                            <thead>

                                <tr>

                                    <th>ID</th>

                                    <th>Type</th>

                                    <th>Message</th>

                                    <th>Issued At</th>

                                    <th>Issued By</th>

                                    <th>Recipients</th>

                                    <th>Status</th>

                                    <th>Actions</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php foreach ($alerts as $alert): ?>

                                <?php

                                $typeClass = "type-" . strtolower(
                                    $alert["alert_type"]
                                );

                                $messagePreview = mb_strlen($alert["message"]) > 85
                                    ? mb_substr($alert["message"], 0, 85) . "..."
                                    : $alert["message"];

                                ?>

                                <tr>

                                    <td>
                                        <span class="alert-number">
                                            #<?= (int)$alert["alert_id"] ?>
                                        </span>
                                    </td>


                                    <td>

                                        <span
                                            class="type-badge <?= htmlspecialchars($typeClass) ?>"
                                        >
                                            <?= htmlspecialchars($alert["alert_type"]) ?>
                                        </span>

                                    </td>


                                    <td>

                                        <div
                                            class="alert-message"
                                            title="<?= htmlspecialchars($alert["message"]) ?>"
                                        >
                                            <?= htmlspecialchars($messagePreview) ?>
                                        </div>

                                    </td>


                                    <td>

                                        <div class="date-text">

                                            <?= htmlspecialchars(
                                                date(
                                                    "d M Y",
                                                    strtotime($alert["issued_at"])
                                                )
                                            ) ?>

                                            <br>

                                            <small>
                                                <?= htmlspecialchars(
                                                    date(
                                                        "H:i",
                                                        strtotime($alert["issued_at"])
                                                    )
                                                ) ?>
                                            </small>

                                        </div>

                                    </td>


                                    <td>

                                        <div class="issuer">

                                            <?= $alert["issuer_name"]
                                                ? htmlspecialchars($alert["issuer_name"])
                                                : "Not recorded"
                                            ?>

                                        </div>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            (int)$alert["recipients_count"]
                                        ) ?>

                                    </td>


                                    <td>

                                        <?php if ((int)$alert["is_resolved"] === 1): ?>

                                            <span class="status-badge status-resolved">
                                                Resolved
                                            </span>

                                        <?php else: ?>

                                            <span class="status-badge status-active">
                                                Active
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <div class="actions">

                                            <!-- EDIT -->

                                            <button
                                                type="button"
                                                class="action-btn edit-btn"
                                                onclick='openEditModal(<?= htmlspecialchars(
                                                    json_encode($alert),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>)'
                                            >
                                                Edit
                                            </button>


                                            <!-- TOGGLE -->

                                            <form
                                                method="POST"
                                                style="display:inline;"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_resolved"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="alert_id"
                                                    value="<?= (int)$alert["alert_id"] ?>"
                                                >

                                                <?php if ((int)$alert["is_resolved"] === 1): ?>

                                                    <button
                                                        type="submit"
                                                        class="action-btn unresolve-btn"
                                                    >
                                                        Activate
                                                    </button>

                                                <?php else: ?>

                                                    <button
                                                        type="submit"
                                                        class="action-btn resolve-btn"
                                                    >
                                                        Resolve
                                                    </button>

                                                <?php endif; ?>

                                            </form>


                                            <!-- DELETE -->

                                            <form
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirmDelete();"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="alert_id"
                                                    value="<?= (int)$alert["alert_id"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-btn delete-btn"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     ADD / EDIT MODAL
========================================================== -->

<div class="modal" id="alertModal">

    <div class="modal-content">

        <div class="modal-header">

            <h3 id="modalTitle">
                Create Emergency Alert
            </h3>

            <button
                type="button"
                class="close-modal"
                onclick="closeModal()"
            >
                ×
            </button>

        </div>


        <form method="POST" id="alertForm">

            <div class="modal-body">

                <input
                    type="hidden"
                    name="action"
                    id="formAction"
                    value="add"
                >

                <input
                    type="hidden"
                    name="alert_id"
                    id="alertId"
                    value=""
                >


                <!-- ALERT TYPE -->

                <div class="modal-form-group">

                    <label>
                        Alert Type *
                    </label>

                    <select
                        name="alert_type"
                        id="alertType"
                        class="form-control"
                        required
                    >

                        <option value="">
                            Select Alert Type
                        </option>

                        <?php foreach ($alertTypes as $type): ?>

                            <option value="<?= htmlspecialchars($type) ?>">
                                <?= htmlspecialchars($type) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- MESSAGE -->

                <div class="modal-form-group">

                    <label>
                        Emergency Message *
                    </label>

                    <textarea
                        name="message"
                        id="alertMessage"
                        class="form-control"
                        maxlength="320"
                        required
                        placeholder="Enter the emergency message..."
                        oninput="updateCharacterCount()"
                    ></textarea>

                    <div class="char-count">
                        <span id="characterCount">0</span> / 320 characters
                    </div>

                </div>


                <!-- ISSUED DATE -->

                <div class="modal-form-group">

                    <label>
                        Issued Date & Time *
                    </label>

                    <input
                        type="datetime-local"
                        name="issued_at"
                        id="issuedAt"
                        class="form-control"
                        value="<?= $currentDateTime ?>"
                        required
                    >

                </div>


                <!-- RECIPIENTS -->

                <div class="modal-form-group">

                    <label>
                        Number of Recipients
                    </label>

                    <input
                        type="number"
                        name="recipients_count"
                        id="recipientsCount"
                        class="form-control"
                        min="0"
                        value="0"
                    >

                </div>


                <!-- STATUS -->

                <div class="modal-form-group">

                    <div class="checkbox-row">

                        <input
                            type="checkbox"
                            name="is_resolved"
                            id="isResolved"
                            value="1"
                        >

                        <label for="isResolved">
                            Mark this alert as resolved
                        </label>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="cancel-btn"
                        onclick="closeModal()"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="gold-btn"
                    >
                        <span id="submitText">
                            Create Alert
                        </span>
                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


<script>

/* =========================================================
   MODAL FUNCTIONS
========================================================= */

function openAddModal() {

    document.getElementById("modalTitle").textContent =
        "Create Emergency Alert";

    document.getElementById("formAction").value = "add";

    document.getElementById("alertId").value = "";

    document.getElementById("alertType").value = "";

    document.getElementById("alertMessage").value = "";

    document.getElementById("issuedAt").value =
        "<?= $currentDateTime ?>";

    document.getElementById("recipientsCount").value = "0";

    document.getElementById("isResolved").checked = false;

    document.getElementById("submitText").textContent =
        "Create Alert";

    updateCharacterCount();

    document.getElementById("alertModal").classList.add("show");
}


function openEditModal(alert) {

    document.getElementById("modalTitle").textContent =
        "Edit Emergency Alert";

    document.getElementById("formAction").value = "edit";

    document.getElementById("alertId").value =
        alert.alert_id;

    document.getElementById("alertType").value =
        alert.alert_type;

    document.getElementById("alertMessage").value =
        alert.message;

    let issuedDate = alert.issued_at
        ? alert.issued_at.substring(0, 16).replace(" ", "T")
        : "";

    document.getElementById("issuedAt").value =
        issuedDate;

    document.getElementById("recipientsCount").value =
        alert.recipients_count;

    document.getElementById("isResolved").checked =
        parseInt(alert.is_resolved) === 1;

    document.getElementById("submitText").textContent =
        "Save Changes";

    updateCharacterCount();

    document.getElementById("alertModal").classList.add("show");
}


function closeModal() {

    document
        .getElementById("alertModal")
        .classList.remove("show");
}


/* =========================================================
   CHARACTER COUNT
========================================================= */

function updateCharacterCount() {

    const message =
        document.getElementById("alertMessage").value;

    document.getElementById("characterCount").textContent =
        message.length;
}


/* =========================================================
   DELETE CONFIRMATION
========================================================= */

function confirmDelete() {

    return confirm(
        "Are you sure you want to delete this emergency alert?"
    );
}


/* =========================================================
   CLOSE MODAL WHEN CLICKING OUTSIDE
========================================================= */

document.getElementById("alertModal").addEventListener(
    "click",
    function(event) {

        if (event.target === this) {
            closeModal();
        }

    }
);


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Escape") {
            closeModal();
        }

    }
);

</script>

</body>
</html>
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
    die("Access denied. Only administrators and communication officers can manage announcements.");
}

$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";

$message = "";
$messageType = "";


/* =========================================================
   ADD ANNOUNCEMENT
   ========================================================= */

if (isset($_POST["add_announcement"])) {

    $title = trim($_POST["title"] ?? "");
    $body = trim($_POST["body"] ?? "");
    $audience = $_POST["audience"] ?? "";
    $termId = !empty($_POST["term_id"]) ? (int)$_POST["term_id"] : null;
    $publishDate = $_POST["publish_date"] ?? "";
    $expiryDate = !empty($_POST["expiry_date"]) ? $_POST["expiry_date"] : null;
    $priority = $_POST["priority"] ?? "Normal";

    if (
        $title === "" ||
        $body === "" ||
        $audience === "" ||
        $publishDate === ""
    ) {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO announcements
                (
                    title,
                    body,
                    audience,
                    term_id,
                    publish_date,
                    expiry_date,
                    priority
                )
                VALUES
                (
                    :title,
                    :body,
                    :audience,
                    :term_id,
                    :publish_date,
                    :expiry_date,
                    :priority
                )
            ");

            $stmt->execute([
                ":title" => $title,
                ":body" => $body,
                ":audience" => $audience,
                ":term_id" => $termId,
                ":publish_date" => $publishDate,
                ":expiry_date" => $expiryDate,
                ":priority" => $priority
            ]);

            $message = "Announcement added successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Unable to add announcement. Please check the information.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   UPDATE ANNOUNCEMENT
   ========================================================= */

if (isset($_POST["update_announcement"])) {

    $announcementId = (int)($_POST["announcement_id"] ?? 0);

    $title = trim($_POST["title"] ?? "");
    $body = trim($_POST["body"] ?? "");
    $audience = $_POST["audience"] ?? "";
    $termId = !empty($_POST["term_id"]) ? (int)$_POST["term_id"] : null;
    $publishDate = $_POST["publish_date"] ?? "";
    $expiryDate = !empty($_POST["expiry_date"]) ? $_POST["expiry_date"] : null;
    $priority = $_POST["priority"] ?? "Normal";

    if (
        $announcementId <= 0 ||
        $title === "" ||
        $body === "" ||
        $audience === "" ||
        $publishDate === ""
    ) {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } else {

        try {

            $stmt = $pdo->prepare("
                UPDATE announcements
                SET
                    title = :title,
                    body = :body,
                    audience = :audience,
                    term_id = :term_id,
                    publish_date = :publish_date,
                    expiry_date = :expiry_date,
                    priority = :priority,
                    updated_at = CURRENT_TIMESTAMP
                WHERE announcement_id = :announcement_id
            ");

            $stmt->execute([
                ":title" => $title,
                ":body" => $body,
                ":audience" => $audience,
                ":term_id" => $termId,
                ":publish_date" => $publishDate,
                ":expiry_date" => $expiryDate,
                ":priority" => $priority,
                ":announcement_id" => $announcementId
            ]);

            $message = "Announcement updated successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Unable to update announcement.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   DELETE ANNOUNCEMENT
   ========================================================= */

if (isset($_POST["delete_announcement"])) {

    $announcementId = (int)($_POST["announcement_id"] ?? 0);

    if ($announcementId > 0) {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM announcements
                WHERE announcement_id = :announcement_id
            ");

            $stmt->execute([
                ":announcement_id" => $announcementId
            ]);

            $message = "Announcement deleted successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Unable to delete this announcement.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   SEARCH AND FILTER
   ========================================================= */

$search = trim($_GET["search"] ?? "");
$audienceFilter = $_GET["audience"] ?? "";
$priorityFilter = $_GET["priority"] ?? "";


/* =========================================================
   GET ANNOUNCEMENTS
   ========================================================= */

$sql = "
    SELECT
        announcement_id,
        title,
        body,
        audience,
        term_id,
        publish_date,
        expiry_date,
        priority,
        created_at,
        updated_at
    FROM announcements
    WHERE 1=1
";

$params = [];


if ($search !== "") {

    $sql .= "
        AND (
            title LIKE :search
            OR body LIKE :search
        )
    ";

    $params[":search"] = "%" . $search . "%";
}


if ($audienceFilter !== "") {

    $sql .= "
        AND audience = :audience
    ";

    $params[":audience"] = $audienceFilter;
}


if ($priorityFilter !== "") {

    $sql .= "
        AND priority = :priority
    ";

    $params[":priority"] = $priorityFilter;
}


$sql .= "
    ORDER BY publish_date DESC, announcement_id DESC
";


$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();


/* =========================================================
   STATISTICS
   ========================================================= */

$totalAnnouncements = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements")
    ->fetchColumn();

$totalParents = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements WHERE audience = 'Parents'")
    ->fetchColumn();

$totalStudents = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements WHERE audience = 'Students'")
    ->fetchColumn();

$totalStaff = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements WHERE audience = 'Staff'")
    ->fetchColumn();

$totalUrgent = (int)$pdo
    ->query("SELECT COUNT(*) FROM announcements WHERE priority = 'Urgent'")
    ->fetchColumn();


/* =========================================================
   TERMS
   ========================================================= */

$terms = [];

try {

    $termStmt = $pdo->query("
        SELECT
            term_id,
            academic_year,
            term_name
        FROM terms
        ORDER BY academic_year DESC, term_id DESC
    ");

    $terms = $termStmt->fetchAll();

} catch (PDOException $e) {

    $terms = [];
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
Announcements | Precious Moments Schools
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
    font-family: Arial, Helvetica, sans-serif;
    background: #eef3f8;
    color: #17233c;
}


/* =========================================================
   SIDEBAR
   ========================================================= */

.sidebar {
    position: fixed;
    left: 0;
    top: 0;

    width: 250px;
    height: 100vh;

    background: #071a36;
    color: white;

    padding: 22px 15px;

    overflow-y: auto;

    box-shadow: 4px 0 18px rgba(0,0,0,0.15);
}


.logo-area {
    text-align: center;

    padding-bottom: 22px;

    border-bottom: 1px solid rgba(255,255,255,0.12);

    margin-bottom: 22px;
}


.logo-circle {
    width: 68px;
    height: 68px;

    margin: auto;

    border-radius: 50%;

    background: linear-gradient(
        135deg,
        #d9aa28,
        #f3d477
    );

    color: #071a36;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 25px;
    font-weight: bold;

    border: 4px solid rgba(255,255,255,0.9);

    box-shadow: 0 5px 15px rgba(0,0,0,0.25);
}


.school-name {
    margin-top: 12px;

    font-size: 15px;

    font-weight: bold;

    color: white;
}


.system-name {
    font-size: 11px;

    color: #cbd7e8;

    margin-top: 5px;

    line-height: 1.4;
}


.nav-title {
    font-size: 10px;

    color: #91a4bd;

    text-transform: uppercase;

    letter-spacing: 1px;

    margin: 18px 12px 8px;
}


.nav-link {
    display: flex;

    align-items: center;

    gap: 12px;

    text-decoration: none;

    color: #dce6f4;

    padding: 12px 14px;

    border-radius: 9px;

    margin-bottom: 5px;

    font-size: 13px;

    transition: 0.2s;
}


.nav-link:hover {
    background: #102c53;
    color: white;
}


.nav-link.active {
    background: #d9aa28;

    color: #071a36;

    font-weight: bold;

    box-shadow: 0 4px 10px rgba(217,170,40,0.22);
}


.nav-icon {
    width: 22px;

    text-align: center;

    font-size: 16px;
}


/* =========================================================
   MAIN
   ========================================================= */

.main {
    margin-left: 250px;

    min-height: 100vh;

    padding: 25px 30px;
}


/* =========================================================
   TOP BAR
   ========================================================= */

.topbar {
    background: white;

    border-radius: 14px;

    padding: 18px 22px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 25px;

    box-shadow: 0 4px 15px rgba(24,45,75,0.07);

    border-left: 5px solid #d9aa28;
}


.page-title {
    font-size: 22px;

    font-weight: bold;

    color: #071a36;
}


.page-subtitle {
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
    width: 42px;
    height: 42px;

    border-radius: 50%;

    background: #071a36;

    color: #f1ce62;

    display: flex;

    align-items: center;
    justify-content: center;

    font-weight: bold;
}


.user-name {
    font-size: 13px;

    font-weight: bold;

    color: #071a36;
}


.user-role {
    font-size: 11px;

    color: #7c8799;

    margin-top: 2px;
}


/* =========================================================
   STATISTICS
   ========================================================= */

.stats {
    display: grid;

    grid-template-columns: repeat(5, 1fr);

    gap: 16px;

    margin-bottom: 25px;
}


.stat-card {
    background: white;

    border-radius: 13px;

    padding: 19px;

    box-shadow: 0 4px 15px rgba(24,45,75,0.06);

    border-top: 4px solid #d9aa28;
}


.stat-icon {
    font-size: 22px;

    margin-bottom: 10px;
}


.stat-number {
    font-size: 25px;

    font-weight: bold;

    color: #071a36;
}


.stat-label {
    color: #7a8799;

    font-size: 12px;

    margin-top: 4px;
}


/* =========================================================
   CONTENT CARD
   ========================================================= */

.content-card {
    background: white;

    border-radius: 15px;

    padding: 23px;

    box-shadow: 0 4px 18px rgba(24,45,75,0.07);
}


.card-header {
    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 20px;
}


.card-title {
    font-size: 18px;

    color: #071a36;

    font-weight: bold;
}


.card-description {
    font-size: 12px;

    color: #78869a;

    margin-top: 5px;
}


/* =========================================================
   BUTTONS
   ========================================================= */

.btn {
    border: none;

    border-radius: 8px;

    padding: 10px 15px;

    cursor: pointer;

    font-size: 12px;

    font-weight: bold;

    text-decoration: none;

    display: inline-block;

    transition: 0.2s;
}


.btn-primary {
    background: #d9aa28;

    color: #071a36;
}


.btn-primary:hover {
    background: #efc94d;
}


.btn-edit {
    background: #e7f0fa;

    color: #174875;
}


.btn-delete {
    background: #fbe5e5;

    color: #a32626;
}


.btn-small {
    padding: 7px 10px;

    font-size: 11px;
}


/* =========================================================
   SEARCH
   ========================================================= */

.search-area {
    background: #f5f8fc;

    border: 1px solid #e1e8f0;

    border-radius: 11px;

    padding: 15px;

    margin-bottom: 20px;
}


.search-form {
    display: grid;

    grid-template-columns: 2fr 1fr 1fr auto auto;

    gap: 10px;

    align-items: end;
}


.form-group {
    margin-bottom: 13px;
}


.form-group label {
    display: block;

    font-size: 11px;

    font-weight: bold;

    color: #52647b;

    margin-bottom: 6px;
}


.form-control {
    width: 100%;

    border: 1px solid #d6deea;

    background: white;

    padding: 11px 12px;

    border-radius: 8px;

    outline: none;

    font-size: 13px;

    color: #17233c;
}


.form-control:focus {
    border-color: #d9aa28;

    box-shadow: 0 0 0 3px rgba(217,170,40,0.12);
}


/* =========================================================
   ALERTS
   ========================================================= */

.alert {
    padding: 13px 15px;

    border-radius: 9px;

    margin-bottom: 18px;

    font-size: 13px;

    font-weight: bold;
}


.alert-success {
    background: #e6f6ec;

    color: #176b38;

    border-left: 4px solid #2da85b;
}


.alert-error {
    background: #fdeaea;

    color: #9d2727;

    border-left: 4px solid #d14343;
}


/* =========================================================
   TABLE
   ========================================================= */

.table-container {
    overflow-x: auto;
}


table {
    width: 100%;

    border-collapse: collapse;

    min-width: 1100px;
}


thead {
    background: #071a36;

    color: white;
}


th {
    padding: 13px 12px;

    text-align: left;

    font-size: 11px;

    text-transform: uppercase;

    letter-spacing: 0.4px;
}


td {
    padding: 13px 12px;

    border-bottom: 1px solid #edf1f6;

    font-size: 12px;

    color: #34445b;

    vertical-align: top;
}


tbody tr:hover {
    background: #fafbfd;
}


.announcement-title {
    font-weight: bold;

    color: #071a36;

    max-width: 220px;
}


.message-preview {
    max-width: 310px;

    line-height: 1.5;

    color: #68778b;
}


.audience-badge,
.priority-badge {
    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


.audience-parents {
    background: #fff2cc;

    color: #765b00;
}


.audience-students {
    background: #e5f1ff;

    color: #17528b;
}


.audience-staff {
    background: #e9e7ff;

    color: #463d91;
}


.audience-all {
    background: #e4f5eb;

    color: #17633a;
}


.priority-normal {
    background: #edf1f5;

    color: #536276;
}


.priority-high {
    background: #fff0d1;

    color: #8a5c00;
}


.priority-urgent {
    background: #fde0e0;

    color: #a32626;
}


.actions {
    display: flex;

    gap: 6px;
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

    background: rgba(4,15,32,0.68);

    align-items: center;

    justify-content: center;

    padding: 20px;
}


.modal-box {
    background: white;

    width: 100%;

    max-width: 650px;

    border-radius: 16px;

    padding: 25px;

    box-shadow: 0 15px 50px rgba(0,0,0,0.25);

    max-height: 92vh;

    overflow-y: auto;
}


.modal-header {
    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 20px;

    border-bottom: 1px solid #edf1f6;

    padding-bottom: 15px;
}


.modal-title {
    color: #071a36;

    font-size: 19px;

    font-weight: bold;
}


.close {
    border: none;

    background: #eef2f7;

    width: 32px;

    height: 32px;

    border-radius: 50%;

    cursor: pointer;

    font-size: 18px;

    color: #4b5a70;
}


.form-row {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 14px;
}


textarea.form-control {
    resize: vertical;

    min-height: 130px;

    line-height: 1.5;
}


.form-actions {
    display: flex;

    justify-content: flex-end;

    gap: 10px;

    margin-top: 20px;
}


/* =========================================================
   EMPTY
   ========================================================= */

.empty {
    text-align: center;

    padding: 45px 20px;

    color: #7b899b;
}


.empty-icon {
    font-size: 42px;

    margin-bottom: 10px;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media(max-width: 1150px) {

    .stats {
        grid-template-columns: repeat(3, 1fr);
    }

    .search-form {
        grid-template-columns: 1fr 1fr;
    }
}


@media(max-width: 800px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;

        padding: 18px;
    }

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .topbar {
        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }
}


@media(max-width: 600px) {

    .sidebar {
        position: relative;

        width: 100%;

        height: auto;
    }

    .main {
        margin-left: 0;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .search-form {
        grid-template-columns: 1fr;
    }

    .form-row {
        grid-template-columns: 1fr;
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

        <div class="logo-circle">
            PM
        </div>

        <div class="school-name">
            Precious Moments Schools
        </div>

        <div class="system-name">
            School Communication Notification System
        </div>

    </div>


    <div class="nav-title">
        Main Menu
    </div>


    <a href="admin_dashboard.php" class="nav-link">
        <span class="nav-icon">📊</span>
        Dashboard
    </a>


    <a href="users.php" class="nav-link">
        <span class="nav-icon">👤</span>
        Users
    </a>


    <a href="contacts.php" class="nav-link">
        <span class="nav-icon">📱</span>
        Contacts
    </a>


    <a href="classes.php" class="nav-link">
        <span class="nav-icon">🏫</span>
        Classes
    </a>


    <a href="announcements.php" class="nav-link active">
        <span class="nav-icon">📢</span>
        Announcements
    </a>


    <a href="messages.php" class="nav-link">
        <span class="nav-icon">💬</span>
        Messages
    </a>


    <a href="campaigns.php" class="nav-link">
        <span class="nav-icon">📣</span>
        Campaigns
    </a>


    <a href="emergency_alerts.php" class="nav-link">
        <span class="nav-icon">🚨</span>
        Emergency Alerts
    </a>


    <div class="nav-title">
        Account
    </div>


    <a href="logout.php" class="nav-link">
        <span class="nav-icon">🚪</span>
        Logout
    </a>

</div>



<!-- =====================================================
     MAIN
     ===================================================== -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div>

            <div class="page-title">
                Announcements
            </div>

            <div class="page-subtitle">
                Create and manage important school announcements.
            </div>

        </div>


        <div class="user-area">

            <div class="user-avatar">

                <?php
                echo strtoupper(substr($loggedInFullName, 0, 1));
                ?>

            </div>


            <div>

                <div class="user-name">

                    <?php
                    echo htmlspecialchars($loggedInFullName);
                    ?>

                </div>

                <div class="user-role">
                    Administrator
                </div>

            </div>

        </div>

    </div>



    <!-- ALERT -->

    <?php if ($message !== ""): ?>

        <div class="alert <?php echo $messageType === "success" ? "alert-success" : "alert-error"; ?>">

            <?php
            echo htmlspecialchars($message);
            ?>

        </div>

    <?php endif; ?>



    <!-- =================================================
         STATISTICS
         ================================================= -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                📢
            </div>

            <div class="stat-number">
                <?php echo $totalAnnouncements; ?>
            </div>

            <div class="stat-label">
                Total Announcements
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                👨‍👩‍👧
            </div>

            <div class="stat-number">
                <?php echo $totalParents; ?>
            </div>

            <div class="stat-label">
                For Parents
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🎓
            </div>

            <div class="stat-number">
                <?php echo $totalStudents; ?>
            </div>

            <div class="stat-label">
                For Students
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                👩‍🏫
            </div>

            <div class="stat-number">
                <?php echo $totalStaff; ?>
            </div>

            <div class="stat-label">
                For Staff
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🚨
            </div>

            <div class="stat-number">
                <?php echo $totalUrgent; ?>
            </div>

            <div class="stat-label">
                Urgent Announcements
            </div>

        </div>

    </div>



    <!-- =================================================
         ANNOUNCEMENT MANAGEMENT
         ================================================= -->

    <div class="content-card">


        <div class="card-header">

            <div>

                <div class="card-title">
                    School Announcements
                </div>

                <div class="card-description">
                    Publish important information to parents, students, staff or everyone.
                </div>

            </div>


            <button
                class="btn btn-primary"
                onclick="openAddModal()"
            >
                + New Announcement
            </button>

        </div>



        <!-- SEARCH AND FILTER -->

        <div class="search-area">

            <form method="GET" class="search-form">


                <div class="form-group">

                    <label>
                        Search
                    </label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search announcement title or message..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                </div>


                <div class="form-group">

                    <label>
                        Audience
                    </label>

                    <select
                        name="audience"
                        class="form-control"
                    >

                        <option value="">
                            All Audiences
                        </option>

                        <option
                            value="Parents"
                            <?php echo $audienceFilter === "Parents" ? "selected" : ""; ?>
                        >
                            Parents
                        </option>

                        <option
                            value="Students"
                            <?php echo $audienceFilter === "Students" ? "selected" : ""; ?>
                        >
                            Students
                        </option>

                        <option
                            value="Staff"
                            <?php echo $audienceFilter === "Staff" ? "selected" : ""; ?>
                        >
                            Staff
                        </option>

                        <option
                            value="All"
                            <?php echo $audienceFilter === "All" ? "selected" : ""; ?>
                        >
                            Everyone
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>
                        Priority
                    </label>

                    <select
                        name="priority"
                        class="form-control"
                    >

                        <option value="">
                            All Priorities
                        </option>

                        <option
                            value="Normal"
                            <?php echo $priorityFilter === "Normal" ? "selected" : ""; ?>
                        >
                            Normal
                        </option>

                        <option
                            value="High"
                            <?php echo $priorityFilter === "High" ? "selected" : ""; ?>
                        >
                            High
                        </option>

                        <option
                            value="Urgent"
                            <?php echo $priorityFilter === "Urgent" ? "selected" : ""; ?>
                        >
                            Urgent
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        🔎 Search
                    </button>

                </div>


                <div class="form-group">

                    <a
                        href="announcements.php"
                        class="btn"
                        style="background:#e9eef5;color:#33445c;"
                    >
                        Reset
                    </a>

                </div>

            </form>

        </div>



        <!-- =================================================
             TABLE
             ================================================= -->

        <div class="table-container">


            <?php if (count($announcements) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Announcement</th>

                            <th>Message</th>

                            <th>Audience</th>

                            <th>Priority</th>

                            <th>Publish Date</th>

                            <th>Expiry Date</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php foreach ($announcements as $announcement): ?>


                        <tr>


                            <td>

                                <?php
                                echo (int)$announcement["announcement_id"];
                                ?>

                            </td>


                            <td>

                                <div class="announcement-title">

                                    <?php
                                    echo htmlspecialchars(
                                        $announcement["title"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <div class="message-preview">

                                    <?php

                                    $preview = $announcement["body"];

                                    if (strlen($preview) > 110) {

                                        $preview =
                                            substr($preview, 0, 110)
                                            . "...";

                                    }

                                    echo htmlspecialchars($preview);

                                    ?>

                                </div>

                            </td>


                            <td>

                                <?php

                                $audienceClass =
                                    "audience-" .
                                    strtolower(
                                        $announcement["audience"]
                                    );

                                ?>

                                <span
                                    class="audience-badge <?php echo $audienceClass; ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $announcement["audience"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php

                                $priorityClass =
                                    "priority-" .
                                    strtolower(
                                        $announcement["priority"]
                                    );

                                ?>

                                <span
                                    class="priority-badge <?php echo $priorityClass; ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $announcement["priority"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php
                                echo date(
                                    "d M Y",
                                    strtotime(
                                        $announcement["publish_date"]
                                    )
                                );
                                ?>

                            </td>


                            <td>

                                <?php

                                if (!empty($announcement["expiry_date"])) {

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $announcement["expiry_date"]
                                        )
                                    );

                                } else {

                                    echo "No expiry";

                                }

                                ?>

                            </td>


                            <td>

                                <div class="actions">


                                    <button
                                        class="btn btn-small btn-edit"
                                        onclick='openEditModal(
                                            <?php echo json_encode($announcement); ?>
                                        )'
                                    >
                                        ✏️ Edit
                                    </button>


                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this announcement?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="announcement_id"
                                            value="<?php echo (int)$announcement["announcement_id"]; ?>"
                                        >


                                        <button
                                            type="submit"
                                            name="delete_announcement"
                                            class="btn btn-small btn-delete"
                                        >
                                            🗑️ Delete
                                        </button>

                                    </form>


                                </div>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">
                        📢
                    </div>

                    <strong>
                        No announcements found
                    </strong>

                    <p style="margin-top:6px;">
                        Try changing your search or create a new announcement.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </div>

</div>



<!-- =====================================================
     ADD ANNOUNCEMENT MODAL
     ===================================================== -->

<div class="modal" id="addModal">

    <div class="modal-box">


        <div class="modal-header">

            <div class="modal-title">
                Create Announcement
            </div>

            <button
                class="close"
                onclick="closeAddModal()"
            >
                ×
            </button>

        </div>


        <form method="POST">


            <div class="form-group">

                <label>
                    Announcement Title *
                </label>

                <input
                    type="text"
                    name="title"
                    class="form-control"
                    placeholder="e.g. Parents Meeting"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Announcement Message *
                </label>

                <textarea
                    name="body"
                    class="form-control"
                    placeholder="Write the full announcement message..."
                    required
                ></textarea>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Audience *
                    </label>

                    <select
                        name="audience"
                        class="form-control"
                        required
                    >

                        <option value="">
                            Select Audience
                        </option>

                        <option value="Parents">
                            Parents
                        </option>

                        <option value="Students">
                            Students
                        </option>

                        <option value="Staff">
                            Staff
                        </option>

                        <option value="All">
                            Everyone
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>
                        Priority *
                    </label>

                    <select
                        name="priority"
                        class="form-control"
                        required
                    >

                        <option value="Normal">
                            Normal
                        </option>

                        <option value="High">
                            High
                        </option>

                        <option value="Urgent">
                            Urgent
                        </option>

                    </select>

                </div>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Publish Date *
                    </label>

                    <input
                        type="date"
                        name="publish_date"
                        class="form-control"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Expiry Date
                    </label>

                    <input
                        type="date"
                        name="expiry_date"
                        class="form-control"
                    >

                </div>

            </div>


            <div class="form-group">

                <label>
                    Academic Term
                </label>

                <select
                    name="term_id"
                    class="form-control"
                >

                    <option value="">
                        No Term Selected
                    </option>


                    <?php foreach ($terms as $term): ?>

                        <option value="<?php echo (int)$term["term_id"]; ?>">

                            <?php
                            echo htmlspecialchars(
                                $term["academic_year"]
                                . " - "
                                . $term["term_name"]
                            );
                            ?>

                        </option>

                    <?php endforeach; ?>


                </select>

            </div>


            <div class="form-actions">

                <button
                    type="button"
                    class="btn"
                    style="background:#e9eef5;color:#33445c;"
                    onclick="closeAddModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    name="add_announcement"
                    class="btn btn-primary"
                >
                    Publish Announcement
                </button>

            </div>


        </form>

    </div>

</div>



<!-- =====================================================
     EDIT ANNOUNCEMENT MODAL
     ===================================================== -->

<div class="modal" id="editModal">

    <div class="modal-box">


        <div class="modal-header">

            <div class="modal-title">
                Edit Announcement
            </div>

            <button
                class="close"
                onclick="closeEditModal()"
            >
                ×
            </button>

        </div>


        <form method="POST">


            <input
                type="hidden"
                name="announcement_id"
                id="edit_announcement_id"
            >


            <div class="form-group">

                <label>
                    Announcement Title *
                </label>

                <input
                    type="text"
                    name="title"
                    id="edit_title"
                    class="form-control"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Announcement Message *
                </label>

                <textarea
                    name="body"
                    id="edit_body"
                    class="form-control"
                    required
                ></textarea>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Audience *
                    </label>

                    <select
                        name="audience"
                        id="edit_audience"
                        class="form-control"
                        required
                    >

                        <option value="Parents">
                            Parents
                        </option>

                        <option value="Students">
                            Students
                        </option>

                        <option value="Staff">
                            Staff
                        </option>

                        <option value="All">
                            Everyone
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>
                        Priority *
                    </label>

                    <select
                        name="priority"
                        id="edit_priority"
                        class="form-control"
                        required
                    >

                        <option value="Normal">
                            Normal
                        </option>

                        <option value="High">
                            High
                        </option>

                        <option value="Urgent">
                            Urgent
                        </option>

                    </select>

                </div>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Publish Date *
                    </label>

                    <input
                        type="date"
                        name="publish_date"
                        id="edit_publish_date"
                        class="form-control"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Expiry Date
                    </label>

                    <input
                        type="date"
                        name="expiry_date"
                        id="edit_expiry_date"
                        class="form-control"
                    >

                </div>

            </div>


            <div class="form-group">

                <label>
                    Academic Term
                </label>

                <select
                    name="term_id"
                    id="edit_term_id"
                    class="form-control"
                >

                    <option value="">
                        No Term Selected
                    </option>


                    <?php foreach ($terms as $term): ?>

                        <option
                            value="<?php echo (int)$term["term_id"]; ?>"
                        >

                            <?php
                            echo htmlspecialchars(
                                $term["academic_year"]
                                . " - "
                                . $term["term_name"]
                            );
                            ?>

                        </option>

                    <?php endforeach; ?>


                </select>

            </div>


            <div class="form-actions">

                <button
                    type="button"
                    class="btn"
                    style="background:#e9eef5;color:#33445c;"
                    onclick="closeEditModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    name="update_announcement"
                    class="btn btn-primary"
                >
                    Save Changes
                </button>

            </div>


        </form>

    </div>

</div>



<script>

/* =========================================================
   ADD MODAL
   ========================================================= */

function openAddModal() {

    document.getElementById("addModal").style.display = "flex";

}


function closeAddModal() {

    document.getElementById("addModal").style.display = "none";

}


/* =========================================================
   EDIT MODAL
   ========================================================= */

function openEditModal(data) {

    document.getElementById("edit_announcement_id").value =
        data.announcement_id;

    document.getElementById("edit_title").value =
        data.title;

    document.getElementById("edit_body").value =
        data.body;

    document.getElementById("edit_audience").value =
        data.audience;

    document.getElementById("edit_priority").value =
        data.priority;

    document.getElementById("edit_publish_date").value =
        data.publish_date;

    document.getElementById("edit_expiry_date").value =
        data.expiry_date ?? "";

    document.getElementById("edit_term_id").value =
        data.term_id ?? "";

    document.getElementById("editModal").style.display = "flex";

}


function closeEditModal() {

    document.getElementById("editModal").style.display = "none";

}


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
   ========================================================= */

window.onclick = function(event) {

    const addModal =
        document.getElementById("addModal");

    const editModal =
        document.getElementById("editModal");


    if (event.target === addModal) {

        closeAddModal();

    }


    if (event.target === editModal) {

        closeEditModal();

    }

};

</script>


</body>

</html>
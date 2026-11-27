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

if (($_SESSION["role"] ?? "") !== "Administrator") {
    die("Access denied. Administrator access required.");
}

$userId = $_SESSION["user_id"];
$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";
$loggedInUsername = $_SESSION["username"] ?? "admin";

$successMessage = "";
$errorMessage = "";


/* =========================================================
   GET CURRENT USER
========================================================= */

$stmt = $pdo->prepare(
    "SELECT user_id, username, full_name, role, is_active, last_login
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);

$stmt->execute([
    ":user_id" => $userId
]);

$currentUser = $stmt->fetch();

if (!$currentUser) {
    session_destroy();
    header("Location: login.php");
    exit;
}


/* =========================================================
   UPDATE ADMINISTRATOR PROFILE
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "update_profile"
) {

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");

    if ($fullName === "" || $username === "") {

        $errorMessage = "Full name and username are required.";

    } else {

        /* Check whether another user already has the username */

        $checkStmt = $pdo->prepare(
            "SELECT user_id
             FROM users
             WHERE username = :username
             AND user_id != :user_id
             LIMIT 1"
        );

        $checkStmt->execute([
            ":username" => $username,
            ":user_id" => $userId
        ]);

        if ($checkStmt->fetch()) {

            $errorMessage = "That username is already being used.";

        } else {

            $updateStmt = $pdo->prepare(
                "UPDATE users
                 SET
                    full_name = :full_name,
                    username = :username,
                    updated_at = NOW()
                 WHERE user_id = :user_id"
            );

            $updateStmt->execute([
                ":full_name" => $fullName,
                ":username" => $username,
                ":user_id" => $userId
            ]);

            /* Update session information */

            $_SESSION["full_name"] = $fullName;
            $_SESSION["username"] = $username;

            $loggedInFullName = $fullName;
            $loggedInUsername = $username;

            $successMessage = "Administrator profile updated successfully.";

            /* Refresh current user */

            $stmt = $pdo->prepare(
                "SELECT user_id, username, full_name, role, is_active, last_login
                 FROM users
                 WHERE user_id = :user_id
                 LIMIT 1"
            );

            $stmt->execute([
                ":user_id" => $userId
            ]);

            $currentUser = $stmt->fetch();
        }
    }
}


/* =========================================================
   CHANGE PASSWORD
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "change_password"
) {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {

        $errorMessage = "Please fill in all password fields.";

    } elseif (!password_verify(
        $currentPassword,
        $currentUser["password_hash"] ?? ""
    )) {

        /*
         * We need password_hash, so retrieve it separately.
         */

        $passwordStmt = $pdo->prepare(
            "SELECT password_hash
             FROM users
             WHERE user_id = :user_id
             LIMIT 1"
        );

        $passwordStmt->execute([
            ":user_id" => $userId
        ]);

        $passwordRow = $passwordStmt->fetch();

        if (
            !$passwordRow ||
            !password_verify(
                $currentPassword,
                $passwordRow["password_hash"]
            )
        ) {

            $errorMessage = "The current password is incorrect.";

        } elseif (strlen($newPassword) < 6) {

            $errorMessage = "The new password must contain at least 6 characters.";

        } elseif ($newPassword !== $confirmPassword) {

            $errorMessage = "The new passwords do not match.";

        } else {

            $newPasswordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $updatePassword = $pdo->prepare(
                "UPDATE users
                 SET
                    password_hash = :password_hash,
                    updated_at = NOW()
                 WHERE user_id = :user_id"
            );

            $updatePassword->execute([
                ":password_hash" => $newPasswordHash,
                ":user_id" => $userId
            ]);

            $successMessage = "Password changed successfully.";
        }

    } elseif (strlen($newPassword) < 6) {

        $errorMessage = "The new password must contain at least 6 characters.";

    } elseif ($newPassword !== $confirmPassword) {

        $errorMessage = "The new passwords do not match.";

    } else {

        $newPasswordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $updatePassword = $pdo->prepare(
            "UPDATE users
             SET
                password_hash = :password_hash,
                updated_at = NOW()
             WHERE user_id = :user_id"
        );

        $updatePassword->execute([
            ":password_hash" => $newPasswordHash,
            ":user_id" => $userId
        ]);

        $successMessage = "Password changed successfully.";
    }
}


/* =========================================================
   REFRESH USER DATA
========================================================= */

$stmt = $pdo->prepare(
    "SELECT user_id, username, full_name, role, is_active, last_login
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);

$stmt->execute([
    ":user_id" => $userId
]);

$currentUser = $stmt->fetch();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Settings | Precious Moments Schools</title>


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
input {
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
    border: 4px solid white;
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
        rgba(212,175,55,0.30),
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
    padding: 30px;
}


/* =========================================================
   ALERT MESSAGES
========================================================= */

.success-message {
    background: #e7f7ed;
    border: 1px solid #8ed5a5;
    color: #196b35;
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.error-message {
    background: #ffe8e6;
    border: 1px solid #efaaa5;
    color: #a52720;
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
}


/* =========================================================
   PAGE HEADER
========================================================= */

.page-header {
    margin-bottom: 25px;
}

.page-header h2 {
    color: #0b1f3a;
    font-size: 24px;
}

.page-header p {
    color: #718096;
    font-size: 13px;
    margin-top: 5px;
}


/* =========================================================
   SETTINGS GRID
========================================================= */

.settings-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}


/* =========================================================
   SETTINGS CARD
========================================================= */

.settings-card {
    background: white;
    border-radius: 14px;
    border: 1px solid #e1e8f0;
    border-top: 4px solid #d4af37;
    box-shadow: 0 5px 16px rgba(16,42,67,0.06);
    overflow: hidden;
}

.card-header {
    padding: 20px 22px;
    background: linear-gradient(
        90deg,
        #fffaf0,
        #ffffff
    );
    border-bottom: 1px solid #e7edf3;
}

.card-header-content {
    display: flex;
    align-items: center;
    gap: 13px;
}

.card-icon {
    width: 45px;
    height: 45px;
    border-radius: 11px;
    background: rgba(212,175,55,0.18);
    color: #9b7911;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.card-header h3 {
    color: #0b1f3a;
    font-size: 17px;
}

.card-header p {
    color: #718096;
    font-size: 11px;
    margin-top: 3px;
}

.card-body {
    padding: 22px;
}


/* =========================================================
   FORM
========================================================= */

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    color: #425466;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
}

.form-control {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #ccd6e0;
    border-radius: 8px;
    outline: none;
    color: #172b4d;
    background: white;
}

.form-control:focus {
    border-color: #d4af37;
    box-shadow: 0 0 0 3px rgba(212,175,55,0.13);
}

.form-control:disabled {
    background: #f1f4f7;
    color: #718096;
}

.form-note {
    color: #8a99a8;
    font-size: 11px;
    margin-top: 5px;
}


/* =========================================================
   GOLD BUTTON
========================================================= */

.gold-btn {
    background: linear-gradient(
        135deg,
        #c9a227,
        #e4c34f
    );
    color: #0b1f3a;
    border: none;
    padding: 12px 19px;
    border-radius: 8px;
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
   SYSTEM INFORMATION
========================================================= */

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f5;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #718096;
    font-size: 12px;
}

.info-value {
    color: #172b4d;
    font-size: 13px;
    font-weight: 700;
    text-align: right;
}

.role-badge {
    display: inline-block;
    background: #fff4c7;
    color: #876b09;
    border: 1px solid #ead47c;
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 800;
}


/* =========================================================
   SECURITY BOX
========================================================= */

.security-box {
    background: #fffaf0;
    border: 1px solid #ead47c;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 18px;
}

.security-box strong {
    display: block;
    color: #876b09;
    font-size: 13px;
    margin-bottom: 5px;
}

.security-box p {
    color: #6f6250;
    font-size: 11px;
    line-height: 1.5;
}


/* =========================================================
   SCHOOL INFORMATION
========================================================= */

.school-info {
    background: linear-gradient(
        135deg,
        #0b1f3a,
        #102a43
    );
    color: white;
    border-radius: 14px;
    padding: 24px;
    margin-top: 22px;
    border: 2px solid #d4af37;
    box-shadow: 0 7px 20px rgba(11,31,58,0.15);
}

.school-info h3 {
    color: #f3d675;
    margin-bottom: 8px;
}

.school-info p {
    color: #dce6f2;
    font-size: 13px;
    line-height: 1.6;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1000px) {

    .settings-grid {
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

    .content {
        padding: 20px;
    }

    .topbar {
        padding: 15px 20px;
    }
}

@media (max-width: 650px) {

    .wrapper {
        display: block;
    }

    .sidebar {
        position: relative;
        width: 100%;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .user-details {
        text-align: left;
    }

    .info-row {
        flex-direction: column;
        gap: 5px;
    }

    .info-value {
        text-align: left;
    }
}

</style>

</head>


<body>

<div class="wrapper">


<!-- =========================================================
     SIDEBAR
========================================================== -->

<aside class="sidebar">

    <div class="school-brand">

        <div class="logo">
            PM
        </div>

        <h2>
            Precious Moments Schools
        </h2>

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

        <a href="emergency_alerts.php">
            <span class="nav-icon">🚨</span>
            Emergency Alerts
        </a>


        <div class="menu-title">
            Account
        </div>


        <a href="settings.php" class="active">
            <span class="nav-icon">⚙️</span>
            Settings
        </a>

        <a href="logout.php">
            <span class="nav-icon">🚪</span>
            Logout
        </a>

    </nav>

</aside>


<!-- =========================================================
     MAIN
========================================================== -->

<main class="main">


<!-- TOPBAR -->

<header class="topbar">

    <div class="page-title">

        <h1>
            Settings
        </h1>

        <p>
            Manage your administrator account and system information.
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

            <?= strtoupper(
                substr($loggedInFullName, 0, 1)
            ) ?>

        </div>

    </div>

</header>


<!-- CONTENT -->

<section class="content">


<?php if ($successMessage !== ""): ?>

    <div class="success-message">

        ✓
        <?= htmlspecialchars($successMessage) ?>

    </div>

<?php endif; ?>


<?php if ($errorMessage !== ""): ?>

    <div class="error-message">

        ⚠
        <?= htmlspecialchars($errorMessage) ?>

    </div>

<?php endif; ?>


<!-- PAGE HEADER -->

<div class="page-header">

    <h2>
        System Settings
    </h2>

    <p>
        Update your administrator information and security settings.
    </p>

</div>


<!-- SETTINGS GRID -->

<div class="settings-grid">


<!-- =====================================================
     PROFILE CARD
====================================================== -->

<div class="settings-card">

    <div class="card-header">

        <div class="card-header-content">

            <div class="card-icon">
                👤
            </div>

            <div>

                <h3>
                    Administrator Profile
                </h3>

                <p>
                    Update your account information.
                </p>

            </div>

        </div>

    </div>


    <div class="card-body">

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="update_profile"
            >


            <div class="form-group">

                <label>
                    Full Name
                </label>

                <input
                    type="text"
                    name="full_name"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        $currentUser["full_name"]
                    ) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        $currentUser["username"]
                    ) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Role
                </label>

                <input
                    type="text"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        $currentUser["role"]
                    ) ?>"
                    disabled
                >

                <div class="form-note">
                    Your administrator role cannot be changed from this page.
                </div>

            </div>


            <button
                type="submit"
                class="gold-btn"
            >
                Save Profile Changes
            </button>

        </form>

    </div>

</div>


<!-- =====================================================
     PASSWORD CARD
====================================================== -->

<div class="settings-card">

    <div class="card-header">

        <div class="card-header-content">

            <div class="card-icon">
                🔐
            </div>

            <div>

                <h3>
                    Change Password
                </h3>

                <p>
                    Keep your administrator account secure.
                </p>

            </div>

        </div>

    </div>


    <div class="card-body">


        <div class="security-box">

            <strong>
                🔒 Password Security
            </strong>

            <p>
                Use a password with at least 6 characters.
                Avoid sharing your administrator password with other users.
            </p>

        </div>


        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="change_password"
            >


            <div class="form-group">

                <label>
                    Current Password
                </label>

                <input
                    type="password"
                    name="current_password"
                    class="form-control"
                    placeholder="Enter current password"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    New Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    id="newPassword"
                    class="form-control"
                    placeholder="Enter new password"
                    minlength="6"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Confirm New Password
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    id="confirmPassword"
                    class="form-control"
                    placeholder="Confirm new password"
                    minlength="6"
                    required
                >

            </div>


            <button
                type="submit"
                class="gold-btn"
            >
                Change Password
            </button>

        </form>

    </div>

</div>


<!-- =====================================================
     ACCOUNT INFORMATION
====================================================== -->

<div class="settings-card">

    <div class="card-header">

        <div class="card-header-content">

            <div class="card-icon">
                ℹ️
            </div>

            <div>

                <h3>
                    Account Information
                </h3>

                <p>
                    Details about your current account.
                </p>

            </div>

        </div>

    </div>


    <div class="card-body">


        <div class="info-row">

            <span class="info-label">
                User ID
            </span>

            <span class="info-value">
                #<?= (int)$currentUser["user_id"] ?>
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Username
            </span>

            <span class="info-value">
                <?= htmlspecialchars(
                    $currentUser["username"]
                ) ?>
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Full Name
            </span>

            <span class="info-value">
                <?= htmlspecialchars(
                    $currentUser["full_name"]
                ) ?>
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Account Role
            </span>

            <span class="info-value">

                <span class="role-badge">
                    <?= htmlspecialchars(
                        $currentUser["role"]
                    ) ?>
                </span>

            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Account Status
            </span>

            <span class="info-value">

                <?php if ((int)$currentUser["is_active"] === 1): ?>

                    <span class="role-badge">
                        Active
                    </span>

                <?php else: ?>

                    Inactive

                <?php endif; ?>

            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Last Login
            </span>

            <span class="info-value">

                <?php if ($currentUser["last_login"]): ?>

                    <?= htmlspecialchars(
                        date(
                            "d M Y, H:i",
                            strtotime(
                                $currentUser["last_login"]
                            )
                        )
                    ) ?>

                <?php else: ?>

                    First login

                <?php endif; ?>

            </span>

        </div>

    </div>

</div>


<!-- =====================================================
     SYSTEM INFORMATION
====================================================== -->

<div class="settings-card">

    <div class="card-header">

        <div class="card-header-content">

            <div class="card-icon">
                🏫
            </div>

            <div>

                <h3>
                    System Information
                </h3>

                <p>
                    Basic information about the school communication system.
                </p>

            </div>

        </div>

    </div>


    <div class="card-body">


        <div class="info-row">

            <span class="info-label">
                School
            </span>

            <span class="info-value">
                Precious Moments Schools
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                System
            </span>

            <span class="info-value">
                School Communication Notification System
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Database
            </span>

            <span class="info-value">
                school_communication_db
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Platform
            </span>

            <span class="info-value">
                PHP + MariaDB
            </span>

        </div>


        <div class="info-row">

            <span class="info-label">
                Access Level
            </span>

            <span class="info-value">
                Administrator
            </span>

        </div>

    </div>

</div>

</div>


<!-- SCHOOL INFORMATION -->

<div class="school-info">

    <h3>
        Precious Moments Schools
    </h3>

    <p>
        School Communication Notification System
    </p>

    <p>
        This system is designed to support organized communication
        between the school, parents, students and staff through
        announcements, messages, campaigns and emergency alerts.
    </p>

</div>


</section>

</main>

</div>


<script>

/* =========================================================
   PASSWORD MATCH CHECK
========================================================= */

document.querySelectorAll("form").forEach(function(form) {

    form.addEventListener("submit", function(event) {

        const newPassword =
            document.getElementById("newPassword");

        const confirmPassword =
            document.getElementById("confirmPassword");

        if (
            newPassword &&
            confirmPassword &&
            newPassword.value !== confirmPassword.value
        ) {

            event.preventDefault();

            alert("The new passwords do not match.");

        }

    });

});

</script>

</body>
</html>
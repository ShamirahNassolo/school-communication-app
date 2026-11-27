<?php
session_start();
require_once "database.php";

/* =========================
   ADMINISTRATOR SECURITY
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["role"] !== "Administrator") {
    die("Access denied. Only Administrators can access this page.");
}

/* =========================
   VARIABLES
========================= */

$message = "";
$error = "";

/* Correct PHP variable for logged-in user's full name */
$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";


/* =========================
   ADD NEW USER
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_user"])) {

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if ($fullName === "" || $username === "" || $password === "" || $role === "") {

        $error = "Please fill in all required fields.";

    } else {

        try {

            /* Check if username already exists */
            $check = $pdo->prepare(
                "SELECT user_id FROM users WHERE username = ?"
            );

            $check->execute([$username]);

            if ($check->fetch()) {

                $error = "That username already exists.";

            } else {

                /* Securely hash password */
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                /* IMPORTANT:
                   Database column is full_name
                */

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (
                        username,
                        password_hash,
                        full_name,
                        role,
                        is_active
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        TRUE
                    )
                ");

                $stmt->execute([
                    $username,
                    $passwordHash,
                    $fullName,
                    $role
                ]);

                $message = "User added successfully.";
            }

        } catch (PDOException $e) {

            $error = "Unable to add user: " . $e->getMessage();
        }
    }
}


/* =========================
   DELETE USER
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_user"])) {

    $userId = (int) ($_POST["user_id"] ?? 0);

    /* Prevent administrator from deleting their own account */
    if ($userId === (int) $_SESSION["user_id"]) {

        $error = "You cannot delete your own account.";

    } else {

        try {

            $stmt = $pdo->prepare(
                "DELETE FROM users WHERE user_id = ?"
            );

            $stmt->execute([$userId]);

            $message = "User deleted successfully.";

        } catch (PDOException $e) {

            $error = "This user cannot be deleted because the account may be linked to other records.";
        }
    }
}


/* =========================
   ACTIVATE / DEACTIVATE USER
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_user"])) {

    $userId = (int) ($_POST["user_id"] ?? 0);

    /* Prevent administrator from disabling their own account */
    if ($userId === (int) $_SESSION["user_id"]) {

        $error = "You cannot deactivate your own account.";

    } else {

        try {

            $stmt = $pdo->prepare("
                UPDATE users
                SET is_active = NOT is_active
                WHERE user_id = ?
            ");

            $stmt->execute([$userId]);

            $message = "User status updated successfully.";

        } catch (PDOException $e) {

            $error = "Unable to update user status.";
        }
    }
}


/* =========================
   GET ALL USERS
========================= */

try {

    $stmt = $pdo->query("
        SELECT
            user_id,
            username,
            full_name,
            role,
            is_active,
            last_login,
            created_at
        FROM users
        ORDER BY user_id DESC
    ");

    $users = $stmt->fetchAll();

} catch (PDOException $e) {

    $users = [];
    $error = "Unable to load users: " . $e->getMessage();
}


/* =========================
   COUNT USERS
========================= */

$totalUsers = count($users);

$activeUsers = 0;
$inactiveUsers = 0;

foreach ($users as $user) {

    if ($user["is_active"]) {
        $activeUsers++;
    } else {
        $inactiveUsers++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Users | Precious Moments School Communication System</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {

    font-family: Arial, Helvetica, sans-serif;

    background:
        linear-gradient(
            135deg,
            #dce7f2 0%,
            #eef3f8 50%,
            #d7e2ee 100%
        );

    color: #17233c;

    min-height: 100vh;
}


/* =========================
   SIDEBAR
========================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 245px;
    height: 100vh;

    background:
        linear-gradient(
            180deg,
            #071b38,
            #0c2b52,
            #08203f
        );

    color: white;

    padding: 25px 15px;

    box-shadow: 5px 0 20px rgba(0,0,0,0.18);

    overflow-y: auto;
}


.logo {

    width: 62px;
    height: 62px;

    border-radius: 50%;

    background: linear-gradient(
        135deg,
        #d4af37,
        #f4d675
    );

    color: #071b38;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 24px;
    font-weight: bold;

    margin: 0 auto 12px;

    box-shadow: 0 5px 15px rgba(0,0,0,0.25);
}


.school-name {

    text-align: center;

    font-size: 16px;

    font-weight: bold;

    margin-bottom: 4px;
}


.system-name {

    text-align: center;

    font-size: 11px;

    color: #b9cbe0;

    line-height: 1.4;

    margin-bottom: 30px;
}


.menu-title {

    font-size: 10px;

    color: #9db3cc;

    letter-spacing: 1px;

    margin: 18px 10px 8px;

    text-transform: uppercase;
}


.sidebar a {

    display: block;

    text-decoration: none;

    color: #dce7f4;

    padding: 12px 13px;

    margin-bottom: 5px;

    border-radius: 9px;

    font-size: 13px;

    transition: 0.25s;
}


.sidebar a:hover {

    background: rgba(255,255,255,0.10);

    color: white;

    transform: translateX(3px);
}


.sidebar a.active {

    background:
        linear-gradient(
            90deg,
            #d4af37,
            #e6c65b
        );

    color: #071b38;

    font-weight: bold;

    box-shadow: 0 5px 12px rgba(0,0,0,0.2);
}


/* =========================
   MAIN
========================= */

.main {

    margin-left: 245px;

    min-height: 100vh;

    padding: 25px 30px;
}


/* =========================
   TOP BAR
========================= */

.topbar {

    background: #102c50;

    color: white;

    border-radius: 15px;

    padding: 18px 22px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;

    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}


.topbar h1 {

    font-size: 22px;

    margin-bottom: 4px;
}


.topbar p {

    color: #b8cbe0;

    font-size: 12px;
}


.admin-info {

    text-align: right;

    font-size: 12px;

    color: #dce7f4;
}


.admin-info strong {

    color: #f0cf61;

    display: block;

    font-size: 13px;
}


/* =========================
   ALERTS
========================= */

.alert {

    padding: 13px 17px;

    border-radius: 9px;

    margin-bottom: 20px;

    font-size: 13px;

    font-weight: bold;
}


.success {

    background: #d9f2e3;

    color: #146c43;

    border-left: 5px solid #198754;
}


.error {

    background: #f8dfe1;

    color: #842029;

    border-left: 5px solid #dc3545;
}


/* =========================
   SUMMARY CARDS
========================= */

.summary-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}


.summary-card {

    background: #f7faff;

    border: 1px solid #c7d5e5;

    border-radius: 14px;

    padding: 20px;

    box-shadow: 0 7px 18px rgba(25,55,90,0.10);

    position: relative;

    overflow: hidden;
}


.summary-card::after {

    content: "";

    position: absolute;

    right: -25px;
    bottom: -35px;

    width: 100px;
    height: 100px;

    border-radius: 50%;

    background: rgba(212,175,55,0.12);
}


.summary-card h3 {

    font-size: 12px;

    color: #64758a;

    margin-bottom: 10px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}


.summary-number {

    font-size: 30px;

    font-weight: bold;

    color: #102c50;
}


/* =========================
   CONTENT HEADER
========================= */

.content-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 15px;
}


.content-header h2 {

    font-size: 19px;

    color: #102c50;
}


.content-header p {

    color: #68788c;

    font-size: 12px;

    margin-top: 3px;
}


/* =========================
   BUTTON
========================= */

.btn {

    border: none;

    cursor: pointer;

    border-radius: 8px;

    padding: 11px 17px;

    font-size: 13px;

    font-weight: bold;

    transition: 0.2s;
}


.btn-primary {

    background: #d4af37;

    color: #071b38;

    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
}


.btn-primary:hover {

    background: #e5c75b;

    transform: translateY(-1px);
}


.btn-danger {

    background: #b83232;

    color: white;
}


.btn-danger:hover {

    background: #922525;
}


.btn-status {

    background: #284d73;

    color: white;
}


.btn-status:hover {

    background: #1c3c5c;
}


.btn-small {

    padding: 7px 10px;

    font-size: 11px;
}


/* =========================
   TABLE CONTAINER
========================= */

.table-card {

    background: #f8fbff;

    border: 1px solid #c9d6e4;

    border-radius: 15px;

    box-shadow: 0 8px 20px rgba(25,55,90,0.10);

    overflow: hidden;
}


.table-wrapper {

    overflow-x: auto;
}


table {

    width: 100%;

    border-collapse: collapse;
}


thead {

    background: #102c50;

    color: white;
}


th {

    padding: 14px 13px;

    text-align: left;

    font-size: 11px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}


td {

    padding: 14px 13px;

    border-bottom: 1px solid #dbe4ed;

    font-size: 13px;

    color: #34465d;
}


tbody tr:hover {

    background: #edf4fb;
}


.user-name {

    font-weight: bold;

    color: #102c50;
}


.username {

    color: #61738a;

    font-size: 12px;
}


.role {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    background: #e4edf7;

    color: #244a70;

    font-size: 11px;

    font-weight: bold;
}


.status {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: bold;
}


.status-active {

    background: #d8f1e3;

    color: #146c43;
}


.status-inactive {

    background: #f3dddd;

    color: #8a2525;
}


.actions {

    display: flex;

    gap: 6px;

    flex-wrap: wrap;
}


/* =========================
   MODAL
========================= */

.modal {

    display: none;

    position: fixed;

    inset: 0;

    background: rgba(4,18,37,0.70);

    z-index: 1000;

    align-items: center;

    justify-content: center;

    padding: 20px;
}


.modal-box {

    width: 100%;

    max-width: 520px;

    background: #f5f9fd;

    border-radius: 17px;

    box-shadow: 0 20px 50px rgba(0,0,0,0.30);

    overflow: hidden;
}


.modal-header {

    background: #102c50;

    color: white;

    padding: 19px 22px;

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


.form-group {

    margin-bottom: 16px;
}


.form-group label {

    display: block;

    font-size: 12px;

    font-weight: bold;

    color: #30465e;

    margin-bottom: 7px;
}


.form-group input,
.form-group select {

    width: 100%;

    padding: 11px 12px;

    border: 1px solid #b9c9d9;

    border-radius: 8px;

    background: white;

    font-size: 13px;

    outline: none;
}


.form-group input:focus,
.form-group select:focus {

    border-color: #d4af37;

    box-shadow: 0 0 0 3px rgba(212,175,55,0.13);
}


.form-actions {

    display: flex;

    justify-content: flex-end;

    gap: 10px;

    margin-top: 20px;
}


.btn-cancel {

    background: #dce4ec;

    color: #243b55;
}


/* =========================
   EMPTY
========================= */

.empty {

    padding: 40px;

    text-align: center;

    color: #6d7f93;

    font-size: 13px;
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width: 900px) {

    .sidebar {

        width: 210px;
    }

    .main {

        margin-left: 210px;

        padding: 20px;
    }

    .summary-grid {

        grid-template-columns: 1fr;
    }
}


@media(max-width: 700px) {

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

        gap: 12px;
    }

    .admin-info {

        text-align: left;
    }

    .content-header {

        flex-direction: column;

        align-items: flex-start;

        gap: 12px;
    }
}

</style>

</head>

<body>


<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

    <div class="logo">
        PM
    </div>

    <div class="school-name">
        Precious Moments
    </div>

    <div class="system-name">
        School Communication System
    </div>


    <div class="menu-title">
        Main
    </div>

    <a href="admin_dashboard.php">
        🏠 Dashboard
    </a>


    <div class="menu-title">
        Management
    </div>

    <a href="users.php" class="active">
        👥 Users
    </a>

    <a href="contacts.php">
        📇 Contacts
    </a>

    <a href="classes.php">
        🎓 Classes
    </a>


    <div class="menu-title">
        Communication
    </div>

    <a href="announcements.php">
        📢 Announcements
    </a>

    <a href="messages.php">
        💬 Messages
    </a>

    <a href="campaigns.php">
        📣 Campaigns
    </a>

    <a href="emergency_alerts.php">
        🚨 Emergency Alerts
    </a>


    <div class="menu-title">
        Account
    </div>

    <a href="logout.php">
        🚪 Logout
    </a>

</div>


<!-- =========================
     MAIN CONTENT
========================= -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div>

            <h1>User Management</h1>

            <p>
                Manage accounts that can access the school communication system.
            </p>

        </div>

        <div class="admin-info">

            Logged in as

            <strong>
                <?php echo htmlspecialchars($loggedInFullName); ?>
            </strong>

            Administrator

        </div>

    </div>


    <!-- ALERTS -->

    <?php if ($message): ?>

        <div class="alert success">

            ✓ <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="alert error">

            ✕ <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <!-- SUMMARY -->

    <div class="summary-grid">

        <div class="summary-card">

            <h3>Total Users</h3>

            <div class="summary-number">
                <?php echo $totalUsers; ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>Active Accounts</h3>

            <div class="summary-number">
                <?php echo $activeUsers; ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>Inactive Accounts</h3>

            <div class="summary-number">
                <?php echo $inactiveUsers; ?>
            </div>

        </div>

    </div>


    <!-- CONTENT HEADER -->

    <div class="content-header">

        <div>

            <h2>System Users</h2>

            <p>
                Administrators and staff members with system login accounts.
            </p>

        </div>


        <button
            class="btn btn-primary"
            onclick="openModal()"
        >
            + Add New User
        </button>

    </div>


    <!-- USERS TABLE -->

    <div class="table-card">

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Full Name</th>

                        <th>Username</th>

                        <th>Role</th>

                        <th>Status</th>

                        <th>Last Login</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($user["user_id"]); ?>
                            </td>


                            <!-- IMPORTANT:
                                 Database field is full_name
                            -->

                            <td class="user-name">

                                <?php
                                echo htmlspecialchars(
                                    $user["full_name"]
                                );
                                ?>

                            </td>


                            <td class="username">

                                @<?php
                                echo htmlspecialchars(
                                    $user["username"]
                                );
                                ?>

                            </td>


                            <td>

                                <span class="role">

                                    <?php
                                    echo htmlspecialchars(
                                        $user["role"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php if ($user["is_active"]): ?>

                                    <span class="status status-active">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status status-inactive">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php

                                if ($user["last_login"]) {

                                    echo date(
                                        "d M Y, H:i",
                                        strtotime(
                                            $user["last_login"]
                                        )
                                    );

                                } else {

                                    echo "Never logged in";

                                }

                                ?>

                            </td>


                            <td>

                                <div class="actions">


                                    <!-- Activate / Deactivate -->

                                    <?php if (
                                        $user["user_id"]
                                        !=
                                        $_SESSION["user_id"]
                                    ): ?>

                                        <form
                                            method="POST"
                                            style="display:inline;"
                                        >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?php
                                                echo htmlspecialchars(
                                                    $user["user_id"]
                                                );
                                                ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="toggle_user"
                                                class="btn btn-status btn-small"
                                            >

                                                <?php
                                                echo $user["is_active"]
                                                    ? "Deactivate"
                                                    : "Activate";
                                                ?>

                                            </button>

                                        </form>


                                        <!-- Delete -->

                                        <form
                                            method="POST"
                                            style="display:inline;"
                                            onsubmit="return confirm('Are you sure you want to delete this user?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?php
                                                echo htmlspecialchars(
                                                    $user["user_id"]
                                                );
                                                ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_user"
                                                class="btn btn-danger btn-small"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span
                                            style="
                                            font-size:11px;
                                            color:#718096;
                                            "
                                        >
                                            Current Account
                                        </span>

                                    <?php endif; ?>


                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="7"
                            class="empty"
                        >
                            No users have been found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- =========================
     ADD USER MODAL
========================= -->

<div
    class="modal"
    id="userModal"
>

    <div class="modal-box">


        <div class="modal-header">

            <h2>Add New User</h2>

            <span
                class="close"
                onclick="closeModal()"
            >
                ×
            </span>

        </div>


        <div class="modal-body">

            <form method="POST">


                <!-- FULL NAME -->

                <div class="form-group">

                    <label>
                        Full Name
                    </label>

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter user's full name"
                        required
                    >

                </div>


                <!-- USERNAME -->

                <div class="form-group">

                    <label>
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        placeholder="Enter username"
                        required
                    >

                </div>


                <!-- PASSWORD -->

                <div class="form-group">

                    <label>
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Enter password"
                        required
                    >

                </div>


                <!-- ROLE -->

                <div class="form-group">

                    <label>
                        Role
                    </label>

                    <select
                        name="role"
                        required
                    >

                        <option value="">
                            Select User Role
                        </option>

                        <option value="Administrator">
                            Administrator
                        </option>

                        <option value="Head Teacher">
                            Head Teacher
                        </option>

                        <option value="Communication Officer">
                            Communication Officer
                        </option>

                        <option value="Bursar">
                            Bursar
                        </option>

                        <option value="Class Teacher">
                            Class Teacher
                        </option>

                    </select>

                </div>


                <div class="form-actions">

                    <button
                        type="button"
                        class="btn btn-cancel"
                        onclick="closeModal()"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        name="add_user"
                        class="btn btn-primary"
                    >
                        Add User
                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


<script>

function openModal() {

    document.getElementById("userModal").style.display = "flex";

}


function closeModal() {

    document.getElementById("userModal").style.display = "none";

}


/* Close modal when clicking outside */

window.onclick = function(event) {

    const modal = document.getElementById("userModal");

    if (event.target === modal) {

        modal.style.display = "none";

    }

};

</script>


</body>

</html>
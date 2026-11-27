<?php
session_start();
require_once "database.php";

/* =========================================================
   SECURITY - ADMINISTRATOR ONLY
   ========================================================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["role"] !== "Administrator") {
    die("Access denied. Only administrators can manage classes.");
}

$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";

$message = "";
$messageType = "";


/* =========================================================
   ADD CLASS
   ========================================================= */

if (isset($_POST["add_class"])) {

    $className = trim($_POST["class_name"] ?? "");
    $stream = trim($_POST["stream"] ?? "");
    $schoolLevel = $_POST["school_level"] ?? "";
    $classTeacher = trim($_POST["class_teacher"] ?? "");
    $capacity = $_POST["capacity"] ?? "";

    if (
        $className === "" ||
        $schoolLevel === "" ||
        $classTeacher === "" ||
        $capacity === ""
    ) {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } elseif (!is_numeric($capacity) || $capacity <= 0) {

        $message = "Capacity must be a valid number greater than zero.";
        $messageType = "error";

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO classes
                (class_name, stream, school_level, class_teacher, capacity)
                VALUES
                (:class_name, :stream, :school_level, :class_teacher, :capacity)
            ");

            $stmt->execute([
                ":class_name" => $className,
                ":stream" => $stream !== "" ? $stream : null,
                ":school_level" => $schoolLevel,
                ":class_teacher" => $classTeacher,
                ":capacity" => (int)$capacity
            ]);

            $message = "Class added successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Unable to add class. Please check the information.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   UPDATE CLASS
   ========================================================= */

if (isset($_POST["update_class"])) {

    $classId = (int)($_POST["class_id"] ?? 0);
    $className = trim($_POST["class_name"] ?? "");
    $stream = trim($_POST["stream"] ?? "");
    $schoolLevel = $_POST["school_level"] ?? "";
    $classTeacher = trim($_POST["class_teacher"] ?? "");
    $capacity = $_POST["capacity"] ?? "";

    if (
        $classId <= 0 ||
        $className === "" ||
        $schoolLevel === "" ||
        $classTeacher === "" ||
        $capacity === ""
    ) {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } elseif (!is_numeric($capacity) || $capacity <= 0) {

        $message = "Capacity must be a valid number greater than zero.";
        $messageType = "error";

    } else {

        try {

            $stmt = $pdo->prepare("
                UPDATE classes
                SET
                    class_name = :class_name,
                    stream = :stream,
                    school_level = :school_level,
                    class_teacher = :class_teacher,
                    capacity = :capacity,
                    updated_at = CURRENT_TIMESTAMP
                WHERE class_id = :class_id
            ");

            $stmt->execute([
                ":class_name" => $className,
                ":stream" => $stream !== "" ? $stream : null,
                ":school_level" => $schoolLevel,
                ":class_teacher" => $classTeacher,
                ":capacity" => (int)$capacity,
                ":class_id" => $classId
            ]);

            $message = "Class updated successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            $message = "Unable to update class.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   DELETE CLASS
   ========================================================= */

if (isset($_POST["delete_class"])) {

    $classId = (int)($_POST["class_id"] ?? 0);

    if ($classId > 0) {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM classes
                WHERE class_id = :class_id
            ");

            $stmt->execute([
                ":class_id" => $classId
            ]);

            $message = "Class deleted successfully.";
            $messageType = "success";

        } catch (PDOException $e) {

            /*
             * A class may already be connected to contacts.
             * In that case the database foreign key will prevent deletion.
             */

            $message = "This class cannot be deleted because it is already connected to other records such as contacts.";
            $messageType = "error";
        }
    }
}


/* =========================================================
   SEARCH AND FILTER
   ========================================================= */

$search = trim($_GET["search"] ?? "");
$levelFilter = $_GET["level"] ?? "";


/* =========================================================
   GET CLASSES
   ========================================================= */

$sql = "
    SELECT
        class_id,
        class_name,
        stream,
        school_level,
        class_teacher,
        capacity,
        created_at,
        updated_at
    FROM classes
    WHERE 1=1
";

$params = [];


if ($search !== "") {

    $sql .= "
        AND (
            class_name LIKE :search
            OR stream LIKE :search
            OR class_teacher LIKE :search
        )
    ";

    $params[":search"] = "%" . $search . "%";
}


if ($levelFilter !== "") {

    $sql .= "
        AND school_level = :level
    ";

    $params[":level"] = $levelFilter;
}


$sql .= "
    ORDER BY
        FIELD(school_level, 'Nursery', 'Primary', 'Secondary'),
        class_id ASC
";


$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();


/* =========================================================
   STATISTICS
   ========================================================= */

$totalClasses = (int)$pdo
    ->query("SELECT COUNT(*) FROM classes")
    ->fetchColumn();

$totalNursery = (int)$pdo
    ->query("SELECT COUNT(*) FROM classes WHERE school_level = 'Nursery'")
    ->fetchColumn();

$totalPrimary = (int)$pdo
    ->query("SELECT COUNT(*) FROM classes WHERE school_level = 'Primary'")
    ->fetchColumn();

$totalSecondary = (int)$pdo
    ->query("SELECT COUNT(*) FROM classes WHERE school_level = 'Secondary'")
    ->fetchColumn();

$totalCapacity = (int)$pdo
    ->query("SELECT COALESCE(SUM(capacity), 0) FROM classes")
    ->fetchColumn();

?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Classes | Precious Moments School Communication System</title>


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
   STAT CARDS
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
   SEARCH AREA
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

    grid-template-columns: 2fr 1fr auto auto;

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

    min-width: 900px;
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
}


tbody tr:hover {
    background: #fafbfd;
}


.class-name {
    font-weight: bold;

    color: #071a36;
}


.level-badge {
    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


.nursery {
    background: #fff4cf;

    color: #806100;
}


.primary {
    background: #e5f1ff;

    color: #17528b;
}


.secondary {
    background: #e9e7ff;

    color: #463d91;
}


.capacity {
    font-weight: bold;

    color: #071a36;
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

    max-width: 550px;

    border-radius: 16px;

    padding: 25px;

    box-shadow: 0 15px 50px rgba(0,0,0,0.25);

    max-height: 90vh;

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


.form-actions {
    display: flex;

    justify-content: flex-end;

    gap: 10px;

    margin-top: 20px;
}


/* =========================================================
   EMPTY STATE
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

@media(max-width: 1100px) {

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
            School Communication System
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


    <a href="classes.php" class="nav-link active">

        <span class="nav-icon">🏫</span>

        Classes

    </a>


    <a href="announcements.php" class="nav-link">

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
     MAIN CONTENT
     ===================================================== -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div>

            <div class="page-title">
                Classes
            </div>

            <div class="page-subtitle">
                Manage school classes, streams, teachers and class capacity.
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
                    <?php echo htmlspecialchars($loggedInFullName); ?>
                </div>

                <div class="user-role">
                    Administrator
                </div>

            </div>

        </div>

    </div>



    <!-- ALERT MESSAGE -->

    <?php if ($message !== ""): ?>

        <div class="alert <?php echo $messageType === "success" ? "alert-success" : "alert-error"; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>



    <!-- =================================================
         STATISTICS
         ================================================= -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                🏫
            </div>

            <div class="stat-number">
                <?php echo $totalClasses; ?>
            </div>

            <div class="stat-label">
                Total Classes
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🧒
            </div>

            <div class="stat-number">
                <?php echo $totalNursery; ?>
            </div>

            <div class="stat-label">
                Nursery Classes
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                📚
            </div>

            <div class="stat-number">
                <?php echo $totalPrimary; ?>
            </div>

            <div class="stat-label">
                Primary Classes
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🎓
            </div>

            <div class="stat-number">
                <?php echo $totalSecondary; ?>
            </div>

            <div class="stat-label">
                Secondary Classes
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                👥
            </div>

            <div class="stat-number">
                <?php echo $totalCapacity; ?>
            </div>

            <div class="stat-label">
                Total Capacity
            </div>

        </div>

    </div>



    <!-- =================================================
         CLASS MANAGEMENT
         ================================================= -->

    <div class="content-card">


        <div class="card-header">

            <div>

                <div class="card-title">
                    School Classes
                </div>

                <div class="card-description">
                    Add and manage Nursery, Primary and Secondary classes.
                </div>

            </div>


            <button
                class="btn btn-primary"
                onclick="openAddModal()"
            >
                + Add Class
            </button>

        </div>



        <!-- SEARCH -->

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
                        placeholder="Search class, stream or teacher..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                </div>


                <div class="form-group">

                    <label>
                        School Level
                    </label>

                    <select name="level" class="form-control">

                        <option value="">
                            All Levels
                        </option>

                        <option
                            value="Nursery"
                            <?php echo $levelFilter === "Nursery" ? "selected" : ""; ?>
                        >
                            Nursery
                        </option>

                        <option
                            value="Primary"
                            <?php echo $levelFilter === "Primary" ? "selected" : ""; ?>
                        >
                            Primary
                        </option>

                        <option
                            value="Secondary"
                            <?php echo $levelFilter === "Secondary" ? "selected" : ""; ?>
                        >
                            Secondary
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
                        href="classes.php"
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

            <?php if (count($classes) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Class</th>

                            <th>Stream</th>

                            <th>Level</th>

                            <th>Class Teacher</th>

                            <th>Capacity</th>

                            <th>Created</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php foreach ($classes as $class): ?>

                        <tr>

                            <td>
                                <?php echo (int)$class["class_id"]; ?>
                            </td>


                            <td>

                                <div class="class-name">

                                    <?php
                                    echo htmlspecialchars($class["class_name"]);
                                    ?>

                                </div>

                            </td>


                            <td>

                                <?php
                                echo $class["stream"]
                                    ? htmlspecialchars($class["stream"])
                                    : "—";
                                ?>

                            </td>


                            <td>

                                <?php

                                $levelClass = strtolower($class["school_level"]);

                                ?>

                                <span class="level-badge <?php echo $levelClass; ?>">

                                    <?php
                                    echo htmlspecialchars($class["school_level"]);
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars($class["class_teacher"]);
                                ?>

                            </td>


                            <td>

                                <span class="capacity">

                                    <?php
                                    echo (int)$class["capacity"];
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php

                                echo date(
                                    "d M Y",
                                    strtotime($class["created_at"])
                                );

                                ?>

                            </td>


                            <td>

                                <div class="actions">


                                    <button
                                        class="btn btn-small btn-edit"
                                        onclick='openEditModal(
                                            <?php echo json_encode($class); ?>
                                        )'
                                    >
                                        ✏️ Edit
                                    </button>


                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this class?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="class_id"
                                            value="<?php echo (int)$class["class_id"]; ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_class"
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
                        🏫
                    </div>

                    <strong>
                        No classes found
                    </strong>

                    <p style="margin-top:6px;">
                        Try changing your search or add a new class.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>



<!-- =====================================================
     ADD CLASS MODAL
     ===================================================== -->

<div class="modal" id="addModal">

    <div class="modal-box">

        <div class="modal-header">

            <div class="modal-title">
                Add New Class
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
                    Class Name *
                </label>

                <input
                    type="text"
                    name="class_name"
                    class="form-control"
                    placeholder="e.g. P.1"
                    required
                >

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Stream
                    </label>

                    <input
                        type="text"
                        name="stream"
                        class="form-control"
                        placeholder="e.g. A, B, East"
                    >

                </div>


                <div class="form-group">

                    <label>
                        School Level *
                    </label>

                    <select
                        name="school_level"
                        class="form-control"
                        required
                    >

                        <option value="">
                            Select Level
                        </option>

                        <option value="Nursery">
                            Nursery
                        </option>

                        <option value="Primary">
                            Primary
                        </option>

                        <option value="Secondary">
                            Secondary
                        </option>

                    </select>

                </div>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Class Teacher *
                    </label>

                    <input
                        type="text"
                        name="class_teacher"
                        class="form-control"
                        placeholder="e.g. Moses Okello"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Capacity *
                    </label>

                    <input
                        type="number"
                        name="capacity"
                        class="form-control"
                        min="1"
                        placeholder="e.g. 50"
                        required
                    >

                </div>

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
                    name="add_class"
                    class="btn btn-primary"
                >
                    Add Class
                </button>

            </div>


        </form>

    </div>

</div>



<!-- =====================================================
     EDIT CLASS MODAL
     ===================================================== -->

<div class="modal" id="editModal">

    <div class="modal-box">

        <div class="modal-header">

            <div class="modal-title">
                Edit Class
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
                name="class_id"
                id="edit_class_id"
            >


            <div class="form-group">

                <label>
                    Class Name *
                </label>

                <input
                    type="text"
                    name="class_name"
                    id="edit_class_name"
                    class="form-control"
                    required
                >

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Stream
                    </label>

                    <input
                        type="text"
                        name="stream"
                        id="edit_stream"
                        class="form-control"
                    >

                </div>


                <div class="form-group">

                    <label>
                        School Level *
                    </label>

                    <select
                        name="school_level"
                        id="edit_school_level"
                        class="form-control"
                        required
                    >

                        <option value="Nursery">
                            Nursery
                        </option>

                        <option value="Primary">
                            Primary
                        </option>

                        <option value="Secondary">
                            Secondary
                        </option>

                    </select>

                </div>

            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        Class Teacher *
                    </label>

                    <input
                        type="text"
                        name="class_teacher"
                        id="edit_class_teacher"
                        class="form-control"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Capacity *
                    </label>

                    <input
                        type="number"
                        name="capacity"
                        id="edit_capacity"
                        class="form-control"
                        min="1"
                        required
                    >

                </div>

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
                    name="update_class"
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

function openEditModal(classData) {

    document.getElementById("edit_class_id").value =
        classData.class_id;

    document.getElementById("edit_class_name").value =
        classData.class_name;

    document.getElementById("edit_stream").value =
        classData.stream ?? "";

    document.getElementById("edit_school_level").value =
        classData.school_level;

    document.getElementById("edit_class_teacher").value =
        classData.class_teacher;

    document.getElementById("edit_capacity").value =
        classData.capacity;

    document.getElementById("editModal").style.display = "flex";

}


function closeEditModal() {

    document.getElementById("editModal").style.display = "none";

}


/* =========================================================
   CLOSE MODALS WHEN CLICKING OUTSIDE
   ========================================================= */

window.onclick = function(event) {

    const addModal = document.getElementById("addModal");

    const editModal = document.getElementById("editModal");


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
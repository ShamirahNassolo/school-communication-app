<?php

session_start();

require_once "database.php";


/* =========================
   SECURITY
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

$loggedInFullName = $_SESSION["full_name"] ?? "Administrator";


/* =========================
   ADD CONTACT
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_contact"])) {

    $fullName = trim($_POST["full_name"] ?? "");
    $contactType = $_POST["contact_type"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $classId = !empty($_POST["class_id"])
        ? (int) $_POST["class_id"]
        : null;

    $preferredChannel = $_POST["preferred_channel"] ?? "SMS";

    /*
        Language is automatically English.
        Device token is left NULL because it will
        only be generated later by a mobile app.
    */

    $language = "English";

    $isSubscribed = isset($_POST["is_subscribed"]) ? 1 : 0;


    if (
        $fullName === "" ||
        $contactType === "" ||
        $phone === ""
    ) {

        $error = "Please enter the full name, contact type and phone number.";

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO contacts
                (
                    full_name,
                    contact_type,
                    phone,
                    email,
                    device_token,
                    class_id,
                    preferred_channel,
                    language,
                    is_subscribed
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    NULL,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt->execute([
                $fullName,
                $contactType,
                $phone,
                $email !== "" ? $email : null,
                $classId,
                $preferredChannel,
                $language,
                $isSubscribed
            ]);

            $message = "Contact added successfully.";

        } catch (PDOException $e) {

            $error = "Unable to add contact: " . $e->getMessage();
        }
    }
}


/* =========================
   DELETE CONTACT
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_contact"])) {

    $contactId = (int) ($_POST["contact_id"] ?? 0);

    if ($contactId > 0) {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM contacts
                WHERE contact_id = ?
            ");

            $stmt->execute([$contactId]);

            $message = "Contact deleted successfully.";

        } catch (PDOException $e) {

            $error = "This contact cannot be deleted because it may already be linked to messages or other records.";
        }
    }
}


/* =========================
   TOGGLE SUBSCRIPTION
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset($_POST["toggle_subscription"])
) {

    $contactId = (int) ($_POST["contact_id"] ?? 0);

    try {

        $stmt = $pdo->prepare("
            UPDATE contacts
            SET is_subscribed = NOT is_subscribed
            WHERE contact_id = ?
        ");

        $stmt->execute([$contactId]);

        $message = "Contact subscription status updated.";

    } catch (PDOException $e) {

        $error = "Unable to update subscription status.";
    }
}


/* =========================
   GET CLASSES
========================= */

try {

    $classStmt = $pdo->query("
        SELECT
            class_id,
            class_name,
            stream
        FROM classes
        ORDER BY class_name ASC, stream ASC
    ");

    $classes = $classStmt->fetchAll();

} catch (PDOException $e) {

    $classes = [];

    $error = "Unable to load classes.";
}


/* =========================
   SEARCH AND FILTER
========================= */

$search = trim($_GET["search"] ?? "");
$filterType = $_GET["contact_type"] ?? "";


$sql = "
    SELECT
        c.contact_id,
        c.full_name,
        c.contact_type,
        c.phone,
        c.email,
        c.class_id,
        c.preferred_channel,
        c.language,
        c.is_subscribed,
        c.created_at,
        c.updated_at,
        cl.class_name,
        cl.stream
    FROM contacts c

    LEFT JOIN classes cl
        ON c.class_id = cl.class_id

    WHERE 1=1
";

$params = [];


/* Search */

if ($search !== "") {

    $sql .= "
        AND (
            c.full_name LIKE ?
            OR c.phone LIKE ?
            OR c.email LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}


/* Contact type */

if ($filterType !== "") {

    $sql .= "
        AND c.contact_type = ?
    ";

    $params[] = $filterType;
}


$sql .= "
    ORDER BY c.contact_id DESC
";


try {

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $contacts = $stmt->fetchAll();

} catch (PDOException $e) {

    $contacts = [];

    $error = "Unable to load contacts: " . $e->getMessage();
}


/* =========================
   COUNTS
========================= */

$totalContacts = count($contacts);

$parentCount = 0;
$staffCount = 0;
$studentCount = 0;
$supplierCount = 0;
$officialCount = 0;
$otherCount = 0;

foreach ($contacts as $contact) {

    switch ($contact["contact_type"]) {

        case "Parent":
            $parentCount++;
            break;

        case "Staff":
            $staffCount++;
            break;

        case "Student":
            $studentCount++;
            break;

        case "Supplier":
            $supplierCount++;
            break;

        case "Official":
            $officialCount++;
            break;

        case "Other":
            $otherCount++;
            break;
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
Contacts | Precious Moments School Communication System
</title>


<style>

/* =========================
   RESET
========================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


/* =========================
   BODY
========================= */

body {

    font-family: Arial, Helvetica, sans-serif;

    background:
        linear-gradient(
            135deg,
            #dce7f2,
            #eef3f8,
            #d7e2ee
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

    background:
        linear-gradient(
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

    box-shadow:
        0 5px 15px rgba(0,0,0,0.25);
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

    box-shadow:
        0 5px 12px rgba(0,0,0,0.2);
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

    box-shadow:
        0 8px 20px rgba(0,0,0,0.12);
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
   SUMMARY
========================= */

.summary-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 24px;
}


.summary-card {

    background: #f7faff;

    border: 1px solid #c7d5e5;

    border-radius: 14px;

    padding: 18px;

    box-shadow:
        0 7px 18px rgba(25,55,90,0.10);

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

    background:
        rgba(212,175,55,0.16);
}


.summary-card h3 {

    font-size: 11px;

    color: #64758a;

    margin-bottom: 9px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}


.summary-number {

    font-size: 28px;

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
   BUTTONS
========================= */

.btn {

    border: none;

    cursor: pointer;

    border-radius: 8px;

    padding: 10px 15px;

    font-size: 12px;

    font-weight: bold;

    transition: 0.2s;
}


.btn-primary {

    background:
        linear-gradient(
            135deg,
            #d4af37,
            #e7c85d
        );

    color: #071b38;

    box-shadow:
        0 4px 10px rgba(0,0,0,0.12);
}


.btn-primary:hover {

    transform: translateY(-1px);

    background:
        linear-gradient(
            135deg,
            #e5c75b,
            #f1d879
        );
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

    padding: 7px 9px;

    font-size: 10px;
}


/* =========================
   SEARCH AREA
========================= */

.search-card {

    background: #f8fbff;

    border: 1px solid #c9d6e4;

    border-radius: 14px;

    padding: 16px;

    margin-bottom: 18px;

    box-shadow:
        0 6px 16px rgba(25,55,90,0.08);
}


.search-form {

    display: grid;

    grid-template-columns: 2fr 1fr auto auto;

    gap: 10px;

    align-items: end;
}


.form-group label {

    display: block;

    font-size: 11px;

    font-weight: bold;

    color: #30465e;

    margin-bottom: 6px;
}


.form-group input,
.form-group select {

    width: 100%;

    padding: 10px 11px;

    border: 1px solid #b9c9d9;

    border-radius: 8px;

    background: white;

    font-size: 12px;

    outline: none;
}


.form-group input:focus,
.form-group select:focus {

    border-color: #d4af37;

    box-shadow:
        0 0 0 3px rgba(212,175,55,0.13);
}


.btn-reset {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    text-decoration: none;

    background: #dce4ec;

    color: #243b55;

    padding: 10px 15px;

    border-radius: 8px;

    font-size: 12px;

    font-weight: bold;
}


/* =========================
   TABLE
========================= */

.table-card {

    background: #f8fbff;

    border: 1px solid #c9d6e4;

    border-radius: 15px;

    box-shadow:
        0 8px 20px rgba(25,55,90,0.10);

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

    padding: 14px 12px;

    text-align: left;

    font-size: 10px;

    text-transform: uppercase;

    letter-spacing: 0.5px;
}


td {

    padding: 13px 12px;

    border-bottom:
        1px solid #dbe4ed;

    font-size: 12px;

    color: #34465d;
}


tbody tr:hover {

    background: #edf4fb;
}


.contact-name {

    font-weight: bold;

    color: #102c50;
}


.contact-phone {

    font-weight: bold;

    color: #345978;
}


.contact-email {

    font-size: 11px;

    color: #6b7c90;
}


.type-badge {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


.type-parent {

    background: #e8dcf7;

    color: #5b3682;
}


.type-staff {

    background: #d9e8f7;

    color: #25527a;
}


.type-student {

    background: #d9f1e4;

    color: #24633f;
}


.type-supplier {

    background: #f6e6c9;

    color: #76541d;
}


.type-official {

    background: #dce2eb;

    color: #35445a;
}


.type-other {

    background: #e8e8e8;

    color: #555;
}


.channel {

    font-weight: bold;

    color: #536b83;
}


.subscription {

    display: inline-block;

    padding: 5px 8px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: bold;
}


.subscribed {

    background: #d8f1e3;

    color: #146c43;
}


.not-subscribed {

    background: #f3dddd;

    color: #8a2525;
}


.actions {

    display: flex;

    gap: 5px;

    flex-wrap: wrap;
}


.empty {

    padding: 40px;

    text-align: center;

    color: #6d7f93;

    font-size: 13px;
}


/* =========================
   MODAL
========================= */

.modal {

    display: none;

    position: fixed;

    inset: 0;

    background:
        rgba(4,18,37,0.72);

    z-index: 1000;

    align-items: center;

    justify-content: center;

    padding: 20px;
}


.modal-box {

    width: 100%;

    max-width: 570px;

    max-height: 90vh;

    overflow-y: auto;

    background: #f5f9fd;

    border-radius: 17px;

    box-shadow:
        0 20px 50px rgba(0,0,0,0.30);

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

    color: #e1c353;
}


.modal-body {

    padding: 23px;
}


.modal-grid {

    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 14px;
}


.full-width {

    grid-column: 1 / -1;
}


.form-group {

    margin-bottom: 3px;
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

    box-shadow:
        0 0 0 3px rgba(212,175,55,0.13);
}


.checkbox-row {

    display: flex;

    align-items: center;

    gap: 8px;

    margin-top: 15px;

    padding: 12px;

    background: #e9f0f7;

    border-radius: 8px;
}


.checkbox-row input {

    width: 17px;

    height: 17px;
}


.checkbox-row label {

    font-size: 12px;

    color: #344b63;

    font-weight: bold;
}


.form-note {

    font-size: 10px;

    color: #718096;

    margin-top: 5px;

    line-height: 1.4;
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
   RESPONSIVE
========================= */

@media(max-width: 1100px) {

    .summary-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .search-form {

        grid-template-columns:
            1fr 1fr;
    }
}


@media(max-width: 900px) {

    .sidebar {

        width: 210px;
    }

    .main {

        margin-left: 210px;

        padding: 20px;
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

    .summary-grid {

        grid-template-columns: 1fr;
    }

    .search-form {

        grid-template-columns: 1fr;
    }

    .modal-grid {

        grid-template-columns: 1fr;
    }

    .full-width {

        grid-column: auto;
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

    <a href="users.php">
        👥 Users
    </a>

    <a href="contacts.php" class="active">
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
     MAIN
========================= -->

<div class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div>

            <h1>
                Contacts
            </h1>

            <p>
                Manage parents, students, staff, suppliers and official contacts.
            </p>

        </div>


        <div class="admin-info">

            Logged in as

            <strong>
                <?php
                echo htmlspecialchars($loggedInFullName);
                ?>
            </strong>

            Administrator

        </div>

    </div>


    <!-- ALERTS -->

    <?php if ($message): ?>

        <div class="alert success">

            ✓
            <?php
            echo htmlspecialchars($message);
            ?>

        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="alert error">

            ✕
            <?php
            echo htmlspecialchars($error);
            ?>

        </div>

    <?php endif; ?>


    <!-- =========================
         SUMMARY
    ========================= -->

    <div class="summary-grid">


        <div class="summary-card">

            <h3>
                Total Contacts
            </h3>

            <div class="summary-number">
                <?php echo $totalContacts; ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Parents
            </h3>

            <div class="summary-number">
                <?php echo $parentCount; ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Staff
            </h3>

            <div class="summary-number">
                <?php echo $staffCount; ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Students
            </h3>

            <div class="summary-number">
                <?php echo $studentCount; ?>
            </div>

        </div>

    </div>


    <!-- =========================
         HEADER
    ========================= -->

    <div class="content-header">

        <div>

            <h2>
                Communication Contacts
            </h2>

            <p>
                People and organizations registered to receive school communication.
            </p>

        </div>


        <button
            class="btn btn-primary"
            onclick="openContactModal()"
        >
            + Add Contact
        </button>

    </div>


    <!-- =========================
         SEARCH
    ========================= -->

    <div class="search-card">

        <form
            method="GET"
            class="search-form"
        >


            <div class="form-group">

                <label>
                    Search
                </label>

                <input
                    type="text"
                    name="search"
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search by name, phone or email..."
                >

            </div>


            <div class="form-group">

                <label>
                    Contact Type
                </label>

                <select name="contact_type">

                    <option value="">
                        All Contacts
                    </option>

                    <option
                        value="Parent"
                        <?php
                        echo $filterType === "Parent"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Parents
                    </option>

                    <option
                        value="Staff"
                        <?php
                        echo $filterType === "Staff"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Staff
                    </option>

                    <option
                        value="Student"
                        <?php
                        echo $filterType === "Student"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Students
                    </option>

                    <option
                        value="Supplier"
                        <?php
                        echo $filterType === "Supplier"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Suppliers
                    </option>

                    <option
                        value="Official"
                        <?php
                        echo $filterType === "Official"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Officials
                    </option>

                    <option
                        value="Other"
                        <?php
                        echo $filterType === "Other"
                            ? "selected"
                            : "";
                        ?>
                    >
                        Other
                    </option>

                </select>

            </div>


            <button
                type="submit"
                class="btn btn-primary"
            >
                Search
            </button>


            <a
                href="contacts.php"
                class="btn-reset"
            >
                Reset
            </a>


        </form>

    </div>


    <!-- =========================
         CONTACT TABLE
    ========================= -->

    <div class="table-card">

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Contact
                        </th>

                        <th>
                            Type
                        </th>

                        <th>
                            Phone
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Class
                        </th>

                        <th>
                            Channel
                        </th>

                        <th>
                            Subscription
                        </th>

                        <th>
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($contacts) > 0): ?>


                    <?php foreach ($contacts as $contact): ?>

                        <tr>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $contact["contact_id"]
                                );
                                ?>

                            </td>


                            <td>

                                <div class="contact-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $contact["full_name"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <?php

                                $typeClass = "";

                                switch ($contact["contact_type"]) {

                                    case "Parent":
                                        $typeClass = "type-parent";
                                        break;

                                    case "Staff":
                                        $typeClass = "type-staff";
                                        break;

                                    case "Student":
                                        $typeClass = "type-student";
                                        break;

                                    case "Supplier":
                                        $typeClass = "type-supplier";
                                        break;

                                    case "Official":
                                        $typeClass = "type-official";
                                        break;

                                    default:
                                        $typeClass = "type-other";
                                }

                                ?>

                                <span
                                    class="type-badge <?php echo $typeClass; ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $contact["contact_type"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <span class="contact-phone">

                                    <?php
                                    echo htmlspecialchars(
                                        $contact["phone"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <span class="contact-email">

                                    <?php

                                    echo $contact["email"]
                                        ? htmlspecialchars(
                                            $contact["email"]
                                        )
                                        : "—";

                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php

                                if ($contact["class_name"]) {

                                    echo htmlspecialchars(
                                        $contact["class_name"]
                                    );

                                    if ($contact["stream"]) {

                                        echo " - "
                                            . htmlspecialchars(
                                                $contact["stream"]
                                            );
                                    }

                                } else {

                                    echo "—";
                                }

                                ?>

                            </td>


                            <td>

                                <span class="channel">

                                    <?php
                                    echo htmlspecialchars(
                                        $contact["preferred_channel"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php if ($contact["is_subscribed"]): ?>

                                    <span
                                        class="subscription subscribed"
                                    >
                                        Subscribed
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="subscription not-subscribed"
                                    >
                                        Not Subscribed
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <div class="actions">


                                    <!-- SUBSCRIPTION -->

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                    >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?php
                                            echo htmlspecialchars(
                                                $contact["contact_id"]
                                            );
                                            ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="toggle_subscription"
                                            class="btn btn-status btn-small"
                                        >

                                            <?php

                                            echo $contact["is_subscribed"]
                                                ? "Unsubscribe"
                                                : "Subscribe";

                                            ?>

                                        </button>

                                    </form>


                                    <!-- DELETE -->

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this contact?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?php
                                            echo htmlspecialchars(
                                                $contact["contact_id"]
                                            );
                                            ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_contact"
                                            class="btn btn-danger btn-small"
                                        >
                                            Delete
                                        </button>

                                    </form>


                                </div>

                            </td>


                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>

                    <tr>

                        <td
                            colspan="9"
                            class="empty"
                        >

                            No contacts found.

                        </td>

                    </tr>

                <?php endif; ?>


                </tbody>

            </table>

        </div>

    </div>


</div>


<!-- =========================
     ADD CONTACT MODAL
========================= -->

<div
    class="modal"
    id="contactModal"
>

    <div class="modal-box">


        <div class="modal-header">

            <h2>
                Add New Contact
            </h2>

            <span
                class="close"
                onclick="closeContactModal()"
            >
                ×
            </span>

        </div>


        <div class="modal-body">


            <form method="POST">


                <div class="modal-grid">


                    <!-- FULL NAME -->

                    <div class="form-group full-width">

                        <label>
                            Full Name *
                        </label>

                        <input
                            type="text"
                            name="full_name"
                            placeholder="Enter full name"
                            required
                        >

                    </div>


                    <!-- CONTACT TYPE -->

                    <div class="form-group">

                        <label>
                            Contact Type *
                        </label>

                        <select
                            name="contact_type"
                            required
                        >

                            <option value="">
                                Select Type
                            </option>

                            <option value="Parent">
                                Parent
                            </option>

                            <option value="Staff">
                                Staff
                            </option>

                            <option value="Student">
                                Student
                            </option>

                            <option value="Supplier">
                                Supplier
                            </option>

                            <option value="Official">
                                Official
                            </option>

                            <option value="Other">
                                Other
                            </option>

                        </select>

                    </div>


                    <!-- PHONE -->

                    <div class="form-group">

                        <label>
                            Phone Number *
                        </label>

                        <input
                            type="text"
                            name="phone"
                            placeholder="e.g. 0703124586"
                            required
                        >

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label>
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            placeholder="example@gmail.com"
                        >

                    </div>


                    <!-- CLASS -->

                    <div class="form-group">

                        <label>
                            Class
                        </label>

                        <select name="class_id">

                            <option value="">
                                No Class
                            </option>


                            <?php foreach ($classes as $class): ?>

                                <option
                                    value="<?php
                                    echo htmlspecialchars(
                                        $class["class_id"]
                                    );
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $class["class_name"]
                                    );

                                    if ($class["stream"]) {

                                        echo " - "
                                            . htmlspecialchars(
                                                $class["stream"]
                                            );
                                    }

                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <div class="form-note">

                            Leave blank for suppliers and officials.

                        </div>

                    </div>


                    <!-- PREFERRED CHANNEL -->

                    <div class="form-group">

                        <label>
                            Preferred Channel
                        </label>

                        <select
                            name="preferred_channel"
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

                            <option value="Any">
                                Any
                            </option>

                        </select>

                    </div>


                </div>


                <!-- SUBSCRIPTION -->

                <div class="checkbox-row">

                    <input
                        type="checkbox"
                        name="is_subscribed"
                        id="is_subscribed"
                        checked
                    >

                    <label for="is_subscribed">

                        Allow this contact to receive school communication

                    </label>

                </div>


                <div class="form-note">

                    Language will automatically be set to English.
                    Device token will remain empty until a supported
                    mobile application provides one.

                </div>


                <!-- BUTTONS -->

                <div class="form-actions">

                    <button
                        type="button"
                        class="btn btn-cancel"
                        onclick="closeContactModal()"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        name="add_contact"
                        class="btn btn-primary"
                    >
                        Add Contact
                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


<script>


/* =========================
   CONTACT MODAL
========================= */

function openContactModal() {

    document.getElementById("contactModal").style.display = "flex";

}


function closeContactModal() {

    document.getElementById("contactModal").style.display = "none";

}


/* Close when clicking outside */

window.onclick = function(event) {

    const modal =
        document.getElementById("contactModal");

    if (event.target === modal) {

        modal.style.display = "none";

    }

};


</script>


</body>

</html>
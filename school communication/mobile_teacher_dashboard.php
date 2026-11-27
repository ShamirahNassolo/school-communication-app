
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

require_once "database.php";

function sendResponse($data, $status = 200)
{
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

try {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        sendResponse([
            "success" => false,
            "message" => "Invalid request data."
        ], 400);
    }

    $userId = filter_var(
        $input["user_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $section = $input["section"] ?? "dashboard";

    $allowedSections = [
        "dashboard",
        "class",
        "term",
        "announcements",
        "communication",
        "summary"
    ];

    if (!$userId || $userId < 1) {
        sendResponse([
            "success" => false,
            "message" => "A valid user ID is required. Please sign in again."
        ], 400);
    }

    if (!in_array($section, $allowedSections, true)) {
        sendResponse([
            "success" => false,
            "message" => "Invalid dashboard section."
        ], 400);
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY THE CLASS TEACHER ACCOUNT
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT user_id, full_name, role, is_active
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user["role"] !== "Class Teacher") {
        sendResponse([
            "success" => false,
            "message" => "Access denied. A Class Teacher account is required."
        ], 403);
    }

    if ((int)$user["is_active"] !== 1) {
        sendResponse([
            "success" => false,
            "message" => "This account is inactive. Contact the administrator."
        ], 403);
    }

    $teacherName = $user["full_name"];

    /*
    |--------------------------------------------------------------------------
    | FIND THE TEACHER'S ASSIGNED CLASS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            class_id,
            class_name,
            stream,
            school_level,
            class_teacher,
            capacity
        FROM classes
        WHERE class_teacher = ?
        LIMIT 1
    ");

    $stmt->execute([$teacherName]);
    $teacherClass = $stmt->fetch(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | COUNT CLASS CONTACTS
    |--------------------------------------------------------------------------
    */

    $classContacts = 0;

    if ($teacherClass) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM contacts
            WHERE class_id = ?
        ");

        $stmt->execute([$teacherClass["class_id"]]);
        $classContacts = (int)$stmt->fetchColumn();
    }

    /*
    |--------------------------------------------------------------------------
    | GENERAL SCHOOL COUNTS
    |--------------------------------------------------------------------------
    */

    $totalContacts = (int)$pdo
        ->query("SELECT COUNT(*) FROM contacts")
        ->fetchColumn();

    $totalAnnouncements = (int)$pdo
        ->query("SELECT COUNT(*) FROM announcements")
        ->fetchColumn();

    $totalMessages = (int)$pdo
        ->query("SELECT COUNT(*) FROM messages")
        ->fetchColumn();

    $deliveredMessages = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Delivered'
        ")
        ->fetchColumn();

    $queuedMessages = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'Queued'
        ")
        ->fetchColumn();

    /*
    |--------------------------------------------------------------------------
    | CURRENT ACADEMIC TERM
    |--------------------------------------------------------------------------
    */

    $currentTerm = $pdo->query("
        SELECT academic_year, term_name, start_date, end_date
        FROM terms
        WHERE is_current = 1
        ORDER BY term_id DESC
        LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD STATISTICS
    |--------------------------------------------------------------------------
    */

    $stats = [
        "assignedClass" => $teacherClass ? 1 : 0,
        "classContacts" => $classContacts,
        "totalContacts" => $totalContacts,
        "totalAnnouncements" => $totalAnnouncements,
        "totalMessages" => $totalMessages,
        "deliveredMessages" => $deliveredMessages,
        "queuedMessages" => $queuedMessages
    ];

    /*
    |--------------------------------------------------------------------------
    | FETCH RECORDS FOR THE REQUESTED SECTION
    |--------------------------------------------------------------------------
    */

    $records = [];
    $classInfo = null;

    if ($section === "class") {

        $classInfo = $teacherClass ?: null;

        if ($teacherClass) {
            $stmt = $pdo->prepare("
                SELECT contact_id, full_name, contact_type, phone
                FROM contacts
                WHERE class_id = ?
                ORDER BY full_name ASC
                LIMIT 200
            ");

            $stmt->execute([$teacherClass["class_id"]]);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

    } elseif ($section === "term") {

        if ($currentTerm) {
            $records = [$currentTerm];
        }

    } elseif ($section === "announcements") {

        $records = $pdo->query("
            SELECT
                announcement_id,
                title,
                body,
                audience,
                priority,
                publish_date,
                expiry_date
            FROM announcements
            ORDER BY publish_date DESC, announcement_id DESC
            LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($section === "communication") {

        $records = $pdo->query("
            SELECT
                m.message_id,
                m.channel,
                m.subject,
                m.body,
                m.status,
                m.queued_at,
                c.full_name
            FROM messages m
            LEFT JOIN contacts c
                ON m.contact_id = c.contact_id
            ORDER BY m.message_id DESC
            LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);

    }

    /*
    |--------------------------------------------------------------------------
    | SEND THE RESPONSE TO THE MOBILE APP
    |--------------------------------------------------------------------------
    */

    sendResponse([
        "success" => true,
        "message" => "Teacher dashboard information loaded.",
        "user" => [
            "user_id" => (int)$user["user_id"],
            "full_name" => $teacherName,
            "role" => $user["role"]
        ],
        "stats" => $stats,
        "teacherClass" => $teacherClass ?: null,
        "currentTerm" => $currentTerm ?: null,
        "classInfo" => $classInfo,
        "records" => $records
    ]);

} catch (Throwable $e) {

    error_log("Mobile teacher dashboard error: " . $e->getMessage());

    sendResponse([
        "success" => false,
        "message" => "The dashboard could not load information from the database. Check the PHP error log."
    ], 500);
}

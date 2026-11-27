<?php

header("Content-Type: application/json");

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

require_once "database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$action = $data["action"] ?? "list";

try {

    /* =========================
       LIST ANNOUNCEMENTS
    ========================== */

    if ($action === "list") {

        $search = trim($data["search"] ?? "");
        $audience = trim($data["audience"] ?? "");

        $sql = "
            SELECT
                a.announcement_id,
                a.title,
                a.body,
                a.audience,
                a.term_id,
                a.publish_date,
                a.expiry_date,
                a.priority,
                t.academic_year,
                t.term_name
            FROM announcements a
            LEFT JOIN terms t
                ON a.term_id = t.term_id
            WHERE 1=1
        ";

        $params = [];

        if ($search !== "") {

            $sql .= "
                AND (
                    a.title LIKE ?
                    OR a.body LIKE ?
                )
            ";

            $searchValue = "%" . $search . "%";

            $params[] = $searchValue;
            $params[] = $searchValue;
        }

        if ($audience !== "") {

            $sql .= " AND a.audience = ?";

            $params[] = $audience;
        }

        $sql .= "
            ORDER BY a.publish_date DESC,
                     a.announcement_id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $announcements = $stmt->fetchAll();

        $termStmt = $pdo->query("
            SELECT
                term_id,
                academic_year,
                term_name,
                start_date,
                end_date,
                is_current
            FROM terms
            ORDER BY academic_year DESC, term_id DESC
        ");

        $terms = $termStmt->fetchAll();

        $total = count($announcements);

        $parents = 0;
        $students = 0;
        $staff = 0;
        $all = 0;
        $highPriority = 0;

        foreach ($announcements as $announcement) {

            switch ($announcement["audience"]) {

                case "Parents":
                    $parents++;
                    break;

                case "Students":
                    $students++;
                    break;

                case "Staff":
                    $staff++;
                    break;

                case "All":
                    $all++;
                    break;
            }

            if ($announcement["priority"] === "High") {
                $highPriority++;
            }
        }

        echo json_encode([
            "success" => true,
            "announcements" => $announcements,

            "counts" => [
                "total" => $total,
                "parents" => $parents,
                "students" => $students,
                "staff" => $staff,
                "all" => $all,
                "high_priority" => $highPriority
            ],

            "terms" => $terms
        ]);

        exit;
    }


    /* =========================
       ADD ANNOUNCEMENT
    ========================== */

    if ($action === "add") {

        $title = trim($data["title"] ?? "");
        $body = trim($data["body"] ?? "");
        $audience = trim($data["audience"] ?? "");
        $termId = !empty($data["term_id"])
            ? (int)$data["term_id"]
            : null;

        $publishDate = trim($data["publish_date"] ?? "");
        $expiryDate = trim($data["expiry_date"] ?? "");
        $priority = trim($data["priority"] ?? "Normal");

        if (
            $title === "" ||
            $body === "" ||
            $audience === "" ||
            $publishDate === "" ||
            $expiryDate === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" => "Please fill in all required announcement fields."
            ]);

            exit;
        }

        $allowedAudiences = [
            "Parents",
            "Students",
            "Staff",
            "All"
        ];

        if (!in_array($audience, $allowedAudiences, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid announcement audience."
            ]);

            exit;
        }

        $allowedPriorities = [
            "Normal",
            "High",
            "Urgent"
        ];

        if (!in_array($priority, $allowedPriorities, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid announcement priority."
            ]);

            exit;
        }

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
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $title,
            $body,
            $audience,
            $termId,
            $publishDate,
            $expiryDate,
            $priority
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Announcement added successfully.",
            "announcement_id" => $pdo->lastInsertId()
        ]);

        exit;
    }


    /* =========================
       UPDATE ANNOUNCEMENT
    ========================== */

    if ($action === "update") {

        $announcementId =
            (int)($data["announcement_id"] ?? 0);

        $title = trim($data["title"] ?? "");
        $body = trim($data["body"] ?? "");
        $audience = trim($data["audience"] ?? "");

        $termId = !empty($data["term_id"])
            ? (int)$data["term_id"]
            : null;

        $publishDate =
            trim($data["publish_date"] ?? "");

        $expiryDate =
            trim($data["expiry_date"] ?? "");

        $priority =
            trim($data["priority"] ?? "Normal");

        if ($announcementId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid announcement ID."
            ]);

            exit;
        }

        if (
            $title === "" ||
            $body === "" ||
            $audience === "" ||
            $publishDate === "" ||
            $expiryDate === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" => "Please fill in all required announcement fields."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE announcements
            SET
                title = ?,
                body = ?,
                audience = ?,
                term_id = ?,
                publish_date = ?,
                expiry_date = ?,
                priority = ?
            WHERE announcement_id = ?
        ");

        $stmt->execute([
            $title,
            $body,
            $audience,
            $termId,
            $publishDate,
            $expiryDate,
            $priority,
            $announcementId
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Announcement updated successfully."
        ]);

        exit;
    }


    /* =========================
       DELETE ANNOUNCEMENT
    ========================== */

    if ($action === "delete") {

        $announcementId =
            (int)($data["announcement_id"] ?? 0);

        if ($announcementId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid announcement ID."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            DELETE FROM announcements
            WHERE announcement_id = ?
        ");

        $stmt->execute([
            $announcementId
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Announcement deleted successfully."
        ]);

        exit;
    }


    echo json_encode([
        "success" => false,
        "message" => "Unknown action."
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to process announcement request."
    ]);
}
?>
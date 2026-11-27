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
       LIST CLASSES
    ========================== */

    if ($action === "list") {

        $search = trim($data["search"] ?? "");
        $schoolLevel = trim($data["school_level"] ?? "");

        $sql = "
            SELECT
                class_id,
                class_name,
                stream,
                school_level,
                class_teacher,
                capacity,
                created_at
            FROM classes
            WHERE 1=1
        ";

        $params = [];

        if ($search !== "") {
            $sql .= "
                AND (
                    class_name LIKE ?
                    OR stream LIKE ?
                    OR class_teacher LIKE ?
                )
            ";

            $searchValue = "%" . $search . "%";

            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
        }

        if ($schoolLevel !== "") {
            $sql .= " AND school_level = ?";
            $params[] = $schoolLevel;
        }

        $sql .= "
            ORDER BY
                CASE school_level
                    WHEN 'Nursery' THEN 1
                    WHEN 'Primary' THEN 2
                    WHEN 'Secondary' THEN 3
                    ELSE 4
                END,
                class_name ASC,
                stream ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $classes = $stmt->fetchAll();

        /* Summary counts */

        $total = 0;
        $nursery = 0;
        $primary = 0;
        $secondary = 0;

        foreach ($classes as $class) {

            $total++;

            if ($class["school_level"] === "Nursery") {
                $nursery++;
            }

            if ($class["school_level"] === "Primary") {
                $primary++;
            }

            if ($class["school_level"] === "Secondary") {
                $secondary++;
            }
        }

        echo json_encode([
            "success" => true,
            "classes" => $classes,
            "counts" => [
                "total" => $total,
                "nursery" => $nursery,
                "primary" => $primary,
                "secondary" => $secondary
            ]
        ]);

        exit;
    }


    /* =========================
       ADD CLASS
    ========================== */

    if ($action === "add") {

        $className = trim($data["class_name"] ?? "");
        $stream = trim($data["stream"] ?? "");
        $schoolLevel = trim($data["school_level"] ?? "");
        $classTeacher = trim($data["class_teacher"] ?? "");

        $capacityValue = $data["capacity"] ?? null;

        if ($capacityValue === "" || $capacityValue === null) {
            $capacity = null;
        } else {
            $capacity = (int)$capacityValue;
        }

        if ($className === "" || $schoolLevel === "") {

            echo json_encode([
                "success" => false,
                "message" => "Please enter the class name and school level."
            ]);

            exit;
        }

        $allowedLevels = [
            "Nursery",
            "Primary",
            "Secondary"
        ];

        if (!in_array($schoolLevel, $allowedLevels, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid school level."
            ]);

            exit;
        }

        if ($capacity !== null && $capacity < 0) {

            echo json_encode([
                "success" => false,
                "message" => "Capacity cannot be negative."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO classes
            (
                class_name,
                stream,
                school_level,
                class_teacher,
                capacity
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $className,
            $stream !== "" ? $stream : null,
            $schoolLevel,
            $classTeacher !== "" ? $classTeacher : null,
            $capacity
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Class added successfully.",
            "class_id" => $pdo->lastInsertId()
        ]);

        exit;
    }


    /* =========================
       UPDATE CLASS
    ========================== */

    if ($action === "update") {

        $classId = (int)($data["class_id"] ?? 0);

        $className = trim($data["class_name"] ?? "");
        $stream = trim($data["stream"] ?? "");
        $schoolLevel = trim($data["school_level"] ?? "");
        $classTeacher = trim($data["class_teacher"] ?? "");

        $capacityValue = $data["capacity"] ?? null;

        if ($capacityValue === "" || $capacityValue === null) {
            $capacity = null;
        } else {
            $capacity = (int)$capacityValue;
        }

        if ($classId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid class ID."
            ]);

            exit;
        }

        if ($className === "" || $schoolLevel === "") {

            echo json_encode([
                "success" => false,
                "message" => "Please enter the class name and school level."
            ]);

            exit;
        }

        $allowedLevels = [
            "Nursery",
            "Primary",
            "Secondary"
        ];

        if (!in_array($schoolLevel, $allowedLevels, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid school level."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE classes
            SET
                class_name = ?,
                stream = ?,
                school_level = ?,
                class_teacher = ?,
                capacity = ?
            WHERE class_id = ?
        ");

        $stmt->execute([
            $className,
            $stream !== "" ? $stream : null,
            $schoolLevel,
            $classTeacher !== "" ? $classTeacher : null,
            $capacity,
            $classId
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Class updated successfully."
        ]);

        exit;
    }


    /* =========================
       DELETE CLASS
    ========================== */

    if ($action === "delete") {

        $classId = (int)($data["class_id"] ?? 0);

        if ($classId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid class ID."
            ]);

            exit;
        }

        try {

            $stmt = $pdo->prepare("
                DELETE FROM classes
                WHERE class_id = ?
            ");

            $stmt->execute([$classId]);

            echo json_encode([
                "success" => true,
                "message" => "Class deleted successfully."
            ]);

        } catch (PDOException $e) {

            echo json_encode([
                "success" => false,
                "message" => "This class cannot be deleted because it may already be linked to contacts or other records."
            ]);
        }

        exit;
    }


    echo json_encode([
        "success" => false,
        "message" => "Unknown action."
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to process class request."
    ]);
}
?>
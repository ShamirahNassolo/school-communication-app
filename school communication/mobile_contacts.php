<?php

header("Content-Type: application/json");

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

require_once "database.php";


/* =========================
   ONLY POST REQUESTS
========================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


/* =========================
   GET DATA FROM APP
========================= */

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$action = $data["action"] ?? "list";


try {


    /* =====================================================
       1. LOAD CONTACTS
    ===================================================== */

    if ($action === "list") {

        $search = trim(
            $data["search"] ?? ""
        );

        $contactType =
            $data["contact_type"] ?? "";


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


        /* SEARCH */

        if ($search !== "") {

            $sql .= "
                AND (
                    c.full_name LIKE ?
                    OR c.phone LIKE ?
                    OR c.email LIKE ?
                )
            ";

            $searchValue =
                "%" . $search . "%";

            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
        }


        /* CONTACT TYPE FILTER */

        if ($contactType !== "") {

            $sql .= "
                AND c.contact_type = ?
            ";

            $params[] = $contactType;
        }


        $sql .= "
            ORDER BY c.contact_id DESC
        ";


        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);

        $contacts = $stmt->fetchAll();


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


        /* =========================
           GET CLASSES
        ========================= */

        $classStmt = $pdo->query("
            SELECT
                class_id,
                class_name,
                stream
            FROM classes
            ORDER BY class_name ASC, stream ASC
        ");

        $classes = $classStmt->fetchAll();


        /* =========================
           RESPONSE
        ========================= */

        echo json_encode([

            "success" => true,

            "contacts" => $contacts,

            "counts" => [

                "total" => $totalContacts,

                "parents" => $parentCount,

                "staff" => $staffCount,

                "students" => $studentCount,

                "suppliers" => $supplierCount,

                "officials" => $officialCount,

                "other" => $otherCount
            ],

            "classes" => $classes

        ]);

        exit;
    }



    /* =====================================================
       2. ADD CONTACT
    ===================================================== */

    if ($action === "add") {

        $fullName =
            trim($data["full_name"] ?? "");

        $contactType =
            $data["contact_type"] ?? "";

        $phone =
            trim($data["phone"] ?? "");

        $email =
            trim($data["email"] ?? "");

        $classId =
            !empty($data["class_id"])
                ? (int) $data["class_id"]
                : null;

        $preferredChannel =
            $data["preferred_channel"] ?? "SMS";

        $isSubscribed =
            isset($data["is_subscribed"])
                ? (int) $data["is_subscribed"]
                : 1;


        /* LANGUAGE */

        $language = "English";


        /* VALIDATION */

        if (
            $fullName === "" ||
            $contactType === "" ||
            $phone === ""
        ) {

            echo json_encode([

                "success" => false,

                "message" =>
                    "Please enter the full name, contact type and phone number."
            ]);

            exit;
        }


        /* INSERT */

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

            $email !== ""
                ? $email
                : null,

            $classId,

            $preferredChannel,

            $language,

            $isSubscribed

        ]);


        echo json_encode([

            "success" => true,

            "message" =>
                "Contact added successfully.",

            "contact_id" =>
                $pdo->lastInsertId()

        ]);

        exit;
    }



    /* =====================================================
       3. DELETE CONTACT
    ===================================================== */

    if ($action === "delete") {

        $contactId =
            (int) ($data["contact_id"] ?? 0);


        if ($contactId <= 0) {

            echo json_encode([

                "success" => false,

                "message" =>
                    "Invalid contact ID."

            ]);

            exit;
        }


        try {

            $stmt = $pdo->prepare("

                DELETE FROM contacts

                WHERE contact_id = ?

            ");

            $stmt->execute([
                $contactId
            ]);


            echo json_encode([

                "success" => true,

                "message" =>
                    "Contact deleted successfully."

            ]);

        } catch (PDOException $e) {

            echo json_encode([

                "success" => false,

                "message" =>
                    "This contact cannot be deleted because it may already be linked to messages or other records."

            ]);
        }

        exit;
    }



    /* =====================================================
       4. TOGGLE SUBSCRIPTION
    ===================================================== */

    if ($action === "toggle_subscription") {

        $contactId =
            (int) ($data["contact_id"] ?? 0);


        if ($contactId <= 0) {

            echo json_encode([

                "success" => false,

                "message" =>
                    "Invalid contact ID."

            ]);

            exit;
        }


        $stmt = $pdo->prepare("

            UPDATE contacts

            SET is_subscribed =
                NOT is_subscribed

            WHERE contact_id = ?

        ");


        $stmt->execute([
            $contactId
        ]);


        echo json_encode([

            "success" => true,

            "message" =>
                "Contact subscription status updated."

        ]);

        exit;
    }



    /* =====================================================
       UNKNOWN ACTION
    ===================================================== */

    echo json_encode([

        "success" => false,

        "message" =>
            "Unknown action."

    ]);

} catch (PDOException $e) {


    echo json_encode([

        "success" => false,

        "message" =>
            "Unable to process contact request."

    ]);
}

?>
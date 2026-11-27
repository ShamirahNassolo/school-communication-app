
<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'database.php';

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Only POST requests are allowed.');
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(false, 'Invalid JSON request.');
}

$userId = filter_var(
    $input['user_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$userId || $userId < 1) {
    respond(false, 'A valid user ID is required.');
}

try {
    // Confirm that the user exists and is active.
    $userStmt = $pdo->prepare(
        "SELECT user_id, role
         FROM users
         WHERE user_id = ? AND is_active = 1"
    );
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        respond(false, 'User not found or account is inactive.');
    }

    $action = $input['action'] ?? 'list';

    // Retrieve saved emergency alerts.
    if ($action === 'list') {
        $stmt = $pdo->query(
            "SELECT
                ea.alert_id,
                ea.alert_type,
                ea.message,
                ea.issued_at,
                ea.issued_by,
                ea.recipients_count,
                ea.is_resolved,
                ea.created_at,
                ea.updated_at,
                u.full_name AS issuer_name
             FROM emergency_alerts ea
             LEFT JOIN users u
                ON ea.issued_by = u.user_id
             ORDER BY ea.issued_at DESC, ea.alert_id DESC"
        );

        $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        respond(true, 'Emergency alerts retrieved.', [
            'alerts' => $alerts
        ]);
    }

    // Only authorised management roles can create or resolve alerts.
    $allowedRoles = [
        'Administrator',
        'Head Teacher',
        'Communication Officer'
    ];

    if (!in_array($user['role'], $allowedRoles, true)) {
        respond(false, 'Your role is not authorised to manage emergency alerts.');
    }

    // Create a new emergency alert.
    if ($action === 'create') {
        $type = $input['alert_type'] ?? '';
        $message = trim($input['message'] ?? '');

        $validTypes = [
            'Weather',
            'Security',
            'Health',
            'Fire',
            'Closure',
            'Other'
        ];

        if (!in_array($type, $validTypes, true)) {
            respond(false, 'Please select a valid emergency category.');
        }

        if ($message === '' || strlen($message) > 320) {
            respond(false, 'The message must contain 1 to 320 characters.');
        }

        $recipientsCount = null;

        $stmt = $pdo->prepare(
            "INSERT INTO emergency_alerts
                (alert_type, message, issued_at, issued_by,
                 recipients_count, is_resolved, created_at)
             VALUES (?, ?, NOW(), ?, ?, 0, NOW())"
        );

        $stmt->execute([
            $type,
            $message,
            $userId,
            $recipientsCount
        ]);

        $alertId = (int) $pdo->lastInsertId();

        // Record the action in the audit log.
        $audit = $pdo->prepare(
            "INSERT INTO audit_log
                (user_id, action, table_affected, record_id, details)
             VALUES (?, 'INSERT', 'emergency_alerts', ?, ?)"
        );

        $audit->execute([
            $userId,
            (string) $alertId,
            'Created emergency alert: ' . $type
        ]);

        respond(true, 'Emergency alert saved successfully.', [
            'alert_id' => $alertId
        ]);
    }

    // Mark an existing emergency as resolved.
    if ($action === 'resolve') {
        $alertId = filter_var(
            $input['alert_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$alertId || $alertId < 1) {
            respond(false, 'A valid alert ID is required.');
        }

        $check = $pdo->prepare(
            "SELECT alert_id, is_resolved
             FROM emergency_alerts
             WHERE alert_id = ?"
        );
        $check->execute([$alertId]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            respond(false, 'Emergency alert not found.');
        }

        if ((int) $existing['is_resolved'] === 1) {
            respond(true, 'This alert is already resolved.');
        }

        $stmt = $pdo->prepare(
            "UPDATE emergency_alerts
             SET is_resolved = 1, updated_at = NOW()
             WHERE alert_id = ?"
        );
        $stmt->execute([$alertId]);

        $audit = $pdo->prepare(
            "INSERT INTO audit_log
                (user_id, action, table_affected, record_id, details)
             VALUES (?, 'UPDATE', 'emergency_alerts', ?, ?)"
        );
        $audit->execute([
            $userId,
            (string) $alertId,
            'Marked emergency alert as resolved.'
        ]);

        respond(true, 'Emergency alert marked as resolved.');
    }

    respond(false, 'Unknown action.');

} catch (PDOException $e) {
    error_log('Emergency alerts API error: ' . $e->getMessage());
    http_response_code(500);
    respond(false, 'A database error occurred while processing the request.');
}

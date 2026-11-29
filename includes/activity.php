<?php
function logActivity(
    $conn,
    $user_id,
    $action,
    $entity_type = null,
    $entity_id = null,
    $details = null
) {
    $user_id = (int) $user_id;
    if ($user_id <= 0 || $action === "") {
        return false;
    }

    $stmt = $conn->prepare(
        "INSERT INTO activity_logs
         (user_id, action, entity_type, entity_id, details)
         VALUES (?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        error_log("Activity log prepare error: " . $conn->error);
        return false;
    }

    $entity_id = ($entity_id === null || $entity_id === "") ? null : (int) $entity_id;

    $stmt->bind_param("issis", $user_id, $action, $entity_type, $entity_id, $details);
    $result = $stmt->execute();

    if (!$result) {
        error_log("Activity log insert error: " . $stmt->error);
    }

    $stmt->close();
    return $result;
}
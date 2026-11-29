<?php
/**
 * Notification Helper Functions
 */

function createNotification(
    $conn,
    $user_id,
    $title,
    $message,
    $type = 'info',
    $related_id = null
) {
    $stmt = $conn->prepare(
        "INSERT INTO notifications
        (user_id, title, message, type, related_id, is_read, created_at)
        VALUES (?, ?, ?, ?, ?, 0, NOW())"
    );

    if (!$stmt) {
        error_log("Notification prepare error: " . $conn->error);
        return false;
    }

    $stmt->bind_param(
        "isssi",
        $user_id,
        $title,
        $message,
        $type,
        $related_id
    );

    $result = $stmt->execute();

    if (!$result) {
        error_log("Notification insert error: " . $stmt->error);
    }

    $stmt->close();
    return $result;
}

function getUnreadNotifications($conn, $user_id) {
    $stmt = $conn->prepare(
        "SELECT *
         FROM notifications
         WHERE user_id = ? AND is_read = 0
         ORDER BY created_at DESC
         LIMIT 15"
    );

    if (!$stmt) {
        return [];
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $result;
}

function getUnreadCount($conn, $user_id) {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM notifications
         WHERE user_id = ? AND is_read = 0"
    );

    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($result['total'] ?? 0);
}

function markAsRead($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare(
        "UPDATE notifications
         SET is_read = 1
         WHERE notification_id = ? AND user_id = ?"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ii", $notification_id, $user_id);
    $result = $stmt->execute();
    $stmt->close();

    return $result;
}

function markAllAsRead($conn, $user_id) {
    $stmt = $conn->prepare(
        "UPDATE notifications
         SET is_read = 1
         WHERE user_id = ? AND is_read = 0"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("i", $user_id);
    $result = $stmt->execute();
    $stmt->close();

    return $result;
}
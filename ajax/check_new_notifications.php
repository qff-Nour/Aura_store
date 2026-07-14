<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['new' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Dynamically ensure the column exists
    try {
        $pdo->exec("ALTER TABLE notifications ADD COLUMN is_toast_shown TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) {
        // Column likely already exists
    }

    // Fetch the single latest unread notification that has not been shown as toast yet
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 AND is_toast_shown = 0 ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $notif = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($notif) {
        // Mark as toast shown immediately to prevent double fires
        $stmt_update = $pdo->prepare("UPDATE notifications SET is_toast_shown = 1 WHERE id = ?");
        $stmt_update->execute([$notif['id']]);

        echo json_encode([
            'new' => true,
            'title' => $notif['title'],
            'message' => $notif['message']
        ]);
    } else {
        echo json_encode(['new' => false]);
    }
} catch (PDOException $e) {
    echo json_encode(['new' => false, 'error' => $e->getMessage()]);
}

<?php
/**
 * Creative Nursery - Notifications API
 * Handles AJAX requests for the notification bell system
 */

require_once '../includes/admin-header-minimal.php';

header('Content-Type: application/json');

// Minimal auth check - user must be logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['teacher_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['admin_id'] ?? $_SESSION['teacher_id'] ?? 0;
$user_role = isset($_SESSION['admin_id']) ? 'admin' : 'teacher';
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'unread_count':
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND (target_role = ? OR target_role = 'all')");
            $stmt->execute([$user_role]);
            $count = $stmt->fetchColumn();
            echo json_encode(['count' => (int)$count]);
        } catch (Exception $e) {
            echo json_encode(['count' => 0]);
        }
        break;

    case 'list':
        $limit = (int)($_GET['limit'] ?? 15);
        $limit = min($limit, 50);
        try {
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE target_role = ? OR target_role = 'all' ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $user_role, PDO::PARAM_STR);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $notifications = $stmt->fetchAll();
            echo json_encode(['notifications' => $notifications]);
        } catch (Exception $e) {
            echo json_encode(['notifications' => [], 'error' => $e->getMessage()]);
        }
        break;

    case 'mark_read':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false]);
            }
        } else {
            echo json_encode(['error' => 'Invalid ID']);
        }
        break;

    case 'mark_all_read':
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE target_role = ? OR target_role = 'all'");
            $stmt->execute([$user_role]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false]);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}

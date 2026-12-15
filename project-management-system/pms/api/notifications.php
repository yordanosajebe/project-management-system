<?php
/**
 * Notifications API
 * Fetch and manage user notifications
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'fetch';

$pdo = getDB();

try {
    switch ($action) {
        case 'fetch':
            // Fetch latest notifications
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            
            $stmt = $pdo->prepare(
                "SELECT * FROM notifications 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC 
                 LIMIT ?"
            );
            $stmt->execute([$userId, $limit]);
            $notifications = $stmt->fetchAll();
            
            // Get unread count
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) as unread_count 
                 FROM notifications 
                 WHERE user_id = ? AND is_read = 0"
            );
            $stmt->execute([$userId]);
            $unreadCount = $stmt->fetch()['unread_count'];
            
            echo json_encode([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => (int)$unreadCount
            ]);
            break;
            
        case 'mark_read':
            // Mark notification as read
            $notificationId = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;
            
            if ($notificationId > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE notifications 
                     SET is_read = 1, read_at = NOW() 
                     WHERE id = ? AND user_id = ?"
                );
                $stmt->execute([$notificationId, $userId]);
                
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
            }
            break;
            
        case 'mark_all_read':
            // Mark all notifications as read
            $stmt = $pdo->prepare(
                "UPDATE notifications 
                 SET is_read = 1, read_at = NOW() 
                 WHERE user_id = ? AND is_read = 0"
            );
            $stmt->execute([$userId]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            // Delete notification
            $notificationId = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;
            
            if ($notificationId > 0) {
                $stmt = $pdo->prepare(
                    "DELETE FROM notifications 
                     WHERE id = ? AND user_id = ?"
                );
                $stmt->execute([$notificationId, $userId]);
                
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

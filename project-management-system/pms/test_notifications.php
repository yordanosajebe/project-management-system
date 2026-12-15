<?php
/**
 * Test Real-Time Notifications
 * Creates sample notifications to test the system
 */
session_start();
require_once __DIR__ . '/config/base.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

require_once __DIR__ . '/config/notifications.php';

$userId = $_SESSION['user_id'];

echo "<h1>Notification System Test</h1>";
echo "<p>User ID: <strong>$userId</strong></p>";
echo "<hr>";

// Test 1: Task Assignment
echo "<h3>1. Creating Task Assignment Notification...</h3>";
if (notifyTaskAssignment($userId, 'Design Homepage', 'Website Redesign', 1)) {
    echo "✅ Task assignment notification created!<br>";
} else {
    echo "❌ Failed to create task assignment notification<br>";
}

// Test 2: Project Update
echo "<h3>2. Creating Project Update Notification...</h3>";
if (notifyProjectUpdate($userId, 'Website Redesign', 'Project status changed to Active', 1)) {
    echo "✅ Project update notification created!<br>";
} else {
    echo "❌ Failed to create project update notification<br>";
}

// Test 3: Comment Notification
echo "<h3>3. Creating Comment Notification...</h3>";
if (notifyNewComment($userId, 'Jane Smith', 'Design Homepage', 1)) {
    echo "✅ Comment notification created!<br>";
} else {
    echo "❌ Failed to create comment notification<br>";
}

// Test 4: Deadline Reminder
echo "<h3>4. Creating Deadline Reminder...</h3>";
if (notifyDeadlineReminder($userId, 'Design Homepage', '2024-12-31', 1)) {
    echo "✅ Deadline reminder created!<br>";
} else {
    echo "❌ Failed to create deadline reminder<br>";
}

// Test 5: System Notification
echo "<h3>5. Creating System Notification...</h3>";
if (notifySystem($userId, 'Welcome to ProManage', 'Your account is ready to use!', BASE . '/pages/dashboard.php')) {
    echo "✅ System notification created!<br>";
} else {
    echo "❌ Failed to create system notification<br>";
}

echo "<hr>";
echo "<h3>✅ All notifications created successfully!</h3>";
echo "<p><strong>What to do next:</strong></p>";
echo "<ol>";
echo "<li>Look at the notification bell icon in the navbar (top right)</li>";
echo "<li>You should see a red badge with the number of unread notifications</li>";
echo "<li>The badge updates automatically every 10 seconds</li>";
echo "<li>Click the bell icon to go to the notifications page</li>";
echo "<li>Click on any notification to mark it as read</li>";
echo "</ol>";
echo "<br>";
echo "<a href='" . BASE . "/pages/dashboard.php' style='display:inline-block; padding:12px 24px; background:#1e3d59; color:white; text-decoration:none; border-radius:8px; font-weight:600;'>Go to Dashboard →</a>";
?>

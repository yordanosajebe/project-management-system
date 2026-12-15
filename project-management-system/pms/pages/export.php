<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }
requireRole('admin', 'manager');

require_once __DIR__ . '/../config/database.php';

$type = $_GET['type'] ?? '';
$pdo  = getDB();

if ($type === 'projects') {
    $data     = $pdo->query("SELECT p.project_name, c.client_name, p.budget, p.start_date, p.end_date, p.status, p.created_at FROM project p LEFT JOIN client c ON p.client_id=c.client_id WHERE p.deleted_at IS NULL ORDER BY p.created_at DESC")->fetchAll();
    $headers  = ['Project Name','Client','Budget','Start Date','End Date','Status','Created At'];
    $filename = 'projects_' . date('Y-m-d');
} elseif ($type === 'tasks') {
    $data     = $pdo->query("SELECT t.task_name, p.project_name, e.full_name AS assigned_to, t.deadline, t.priority, t.status, t.created_at FROM task t LEFT JOIN project p ON t.project_id=p.project_id LEFT JOIN employee e ON t.assigned_to=e.employee_id WHERE t.deleted_at IS NULL ORDER BY t.created_at DESC")->fetchAll();
    $headers  = ['Task Name','Project','Assigned To','Deadline','Priority','Status','Created At'];
    $filename = 'tasks_' . date('Y-m-d');
} elseif ($type === 'employees') {
    $data     = $pdo->query("SELECT e.full_name, e.email, e.phone, e.job_title, e.role, d.dept_name, m.name AS manager FROM employee e LEFT JOIN department d ON e.dept_id=d.dept_id LEFT JOIN manager m ON e.manager_id=m.manager_id WHERE e.deleted_at IS NULL ORDER BY e.full_name")->fetchAll();
    $headers  = ['Full Name','Email','Phone','Job Title','Role','Department','Manager'];
    $filename = 'employees_' . date('Y-m-d');
} else {
    // Show export page
    $pageTitle = 'Export Reports';
    include __DIR__ . '/../includes/header.php';
    ?>
    <div class="pms-content">

                <div class="page-header">
                    <div>
                        <h1>📤 Export Reports</h1>
                        <p>Download data as CSV</p>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px,1fr)); gap:20px;">

                    <div class="card" style="text-align:center; padding:36px 24px;">
                        <div style="font-size:52px; margin-bottom:14px;">📁</div>
                        <h3 style="color:var(--text); margin-bottom:8px;">Projects</h3>
                        <p style="color:var(--text-muted); font-size:13px; margin-bottom:20px;">Export all projects with client, budget, dates and status</p>
                        <a href="?type=projects" class="btn btn-primary" style="width:100%; justify-content:center;">⬇️ Download CSV</a>
                    </div>

                    <div class="card" style="text-align:center; padding:36px 24px;">
                        <div style="font-size:52px; margin-bottom:14px;">✅</div>
                        <h3 style="color:var(--text); margin-bottom:8px;">Tasks</h3>
                        <p style="color:var(--text-muted); font-size:13px; margin-bottom:20px;">Export all tasks with project, assignee, priority and status</p>
                        <a href="?type=tasks" class="btn btn-primary" style="width:100%; justify-content:center;">⬇️ Download CSV</a>
                    </div>

                    <div class="card" style="text-align:center; padding:36px 24px;">
                        <div style="font-size:52px; margin-bottom:14px;">👥</div>
                        <h3 style="color:var(--text); margin-bottom:8px;">Employees</h3>
                        <p style="color:var(--text-muted); font-size:13px; margin-bottom:20px;">Export all team members with roles and departments</p>
                        <a href="?type=employees" class="btn btn-primary" style="width:100%; justify-content:center;">⬇️ Download CSV</a>
                    </div>

                </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
    <?php exit; ?>
<?php } ?>

<?php
// Output CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
header('Pragma: no-cache');
$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
fputcsv($out, $headers);
foreach ($data as $row) fputcsv($out, array_values($row));
fclose($out);
exit;

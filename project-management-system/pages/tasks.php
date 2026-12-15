<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tasks - PMS</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.tasks-page { width: 90%; max-width: 900px; margin: 40px auto 80px; }
h2 { color: #1e3d59; margin-bottom: 20px; font-size: 28px; text-align: center; }

.create-form {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    margin-bottom: 24px;
}
.input-row {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 10px;
    align-items: end;
}
.input-row input, .input-row select {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    transition: 0.3s;
}
.input-row input:focus, .input-row select:focus { border-color: #1e3d59; }

#search {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 16px;
    font-size: 14px;
    outline: none;
}
#search:focus { border-color: #1e3d59; }

.btn { padding: 11px 16px; background: #1e3d59; color: #fff; border: none; border-radius: 8px; cursor: pointer; transition: 0.2s; white-space: nowrap; }
.btn:hover { background: #16324a; transform: translateY(-1px); }

#taskMsg { font-size: 13px; font-weight: bold; margin-top: 8px; }

.task-item {
    background: #fff;
    padding: 14px 16px;
    margin-bottom: 12px;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.07);
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: 0.2s;
}
.task-item:hover { transform: translateY(-2px); }

.delete-btn {
    background: #ef4444;
    color: #fff;
    border: none;
    padding: 5px 9px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    transition: 0.2s;
}
.delete-btn:hover { background: #dc2626; }

@media (max-width: 600px) {
    .input-row { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<div id="header"></div>

<div class="tasks-page">
    <h2>✅ Task Manager</h2>

    <!-- SEARCH -->
    <input id="search" onkeyup="searchTasks()" placeholder="🔍 Search tasks..." />

    <!-- ADD TASK FORM -->
    <div class="create-form">
        <div class="input-row">
            <input id="taskInput"    placeholder="Task name *" />
            <select id="taskProject"><option value="">— Project —</option></select>
            <input id="taskDeadline" type="date" title="Deadline" />
        </div>
        <div style="margin-top:10px;">
            <button class="btn" onclick="addTask()">➕ Add Task</button>
            <span id="taskMsg" style="margin-left:12px;"></span>
        </div>
    </div>

    <!-- TASK LIST -->
    <div id="taskList"></div>
</div>

<div id="footer"></div>

<script src="../js/api.js"></script>
<script src="../js/app.js"></script>
<script src="../js/tasks.js"></script>
<script>
fetch("../components/header.html").then(r=>r.text()).then(h=>document.getElementById("header").innerHTML=h);
fetch("../components/footer.html").then(r=>r.text()).then(f=>document.getElementById("footer").innerHTML=f);
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kanban Board - PMS</title>

<link rel="stylesheet" href="../css/style.css">

<style>

/* =========================
   PAGE HEADER
========================= */
.page-header {
    padding: 50px 0 20px;
    text-align: center;
}
.page-header h1 { font-size: 36px; color: #1e3d59; }
.page-header p  { color: #666; margin-top: 8px; font-size: 15px; }

/* =========================
   KANBAN BOARD GRID
========================= */
.kanban-wrap {
    padding: 20px 0 80px;
}

.kanban {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

/* =========================
   COLUMN DESIGN
========================= */
.column {
    background: #ffffff;
    border-radius: 14px;
    padding: 15px;
    min-height: 500px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    display: flex;
    flex-direction: column;
}

/* COLUMN HEADER */
.column h3 {
    text-align: center;
    color: #1e3d59;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

/* =========================
   TASK CARD
========================= */
.task {
    background: #1e3d59;
    color: white;
    padding: 12px;
    border-radius: 10px;
    margin-bottom: 10px;
    cursor: grab;
    font-size: 14px;
    transition: 0.3s;
    box-shadow: 0 4px 10px rgba(0,0,0,0.15);
}

.task:hover {
    transform: scale(1.03);
}

.task:active {
    cursor: grabbing;
}

/* =========================
   DROP AREA HIGHLIGHT
========================= */
.column.drag-over {
    background: #eaf3ff;
    border: 2px dashed #1e3d59;
}

/* =========================
   ADD BUTTON STYLE
========================= */
.add-task {
    margin-top: auto;
    text-align: center;
    padding: 10px;
    border-top: 1px solid #eee;
}

.add-task button {
    padding: 8px 12px;
    border: none;
    background: #1e3d59;
    color: white;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
}

.add-task button:hover {
    background: #16324a;
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 768px) {
    .kanban {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<!-- HEADER -->
<div id="header"></div>

<!-- PAGE HEADER -->
<section class="container page-header">
    <h1>🗂️ Kanban Board</h1>
    <p>Drag and drop tasks between columns to track progress visually.</p>
</section>

<section class="container kanban-wrap">

    <!-- TO DO -->
    <div class="column" ondrop="drop(event,'todo')" ondragover="allowDrop(event)" ondragenter="dragEnter(event)" ondragleave="dragLeave(event)">
        <h3>📝 To Do</h3>

        <div id="todo">
            <div class="task" draggable="true" ondragstart="drag(event)" id="task1">
                Design login page
            </div>

            <div class="task" draggable="true" ondragstart="drag(event)" id="task2">
                Create database schema
            </div>
        </div>

        <div class="add-task">
            <button>+ Add Task</button>
        </div>
    </div>

    <!-- DOING -->
    <div class="column" ondrop="drop(event,'doing')" ondragover="allowDrop(event)" ondragenter="dragEnter(event)" ondragleave="dragLeave(event)">
        <h3>⚙️ Doing</h3>

        <div id="doing">
            <div class="task" draggable="true" ondragstart="drag(event)" id="task3">
                Build dashboard UI
            </div>
        </div>

        <div class="add-task">
            <button>+ Add Task</button>
        </div>
    </div>

    <!-- DONE -->
    <div class="column" ondrop="drop(event,'done')" ondragover="allowDrop(event)" ondragenter="dragEnter(event)" ondragleave="dragLeave(event)">
        <h3>✅ Done</h3>

        <div id="done">
            <div class="task" draggable="true" ondragstart="drag(event)" id="task4">
                Setup project structure
            </div>
        </div>

        <div class="add-task">
            <button>+ Add Task</button>
        </div>
    </div>

</div>
</section>

<!-- FOOTER -->
<div id="footer"></div>

<script>
fetch("../components/header.html").then(r=>r.text()).then(h=>document.getElementById("header").innerHTML=h);
fetch("../components/footer.html").then(r=>r.text()).then(f=>document.getElementById("footer").innerHTML=f);

/* =========================
   DRAG START
========================= */
function drag(event) {
    event.dataTransfer.setData("text", event.target.id);
}

/* =========================
   ALLOW DROP
========================= */
function allowDrop(event) {
    event.preventDefault();
}

/* =========================
   DROP ELEMENT
========================= */
function drop(event, columnId) {
    event.preventDefault();

    const data = event.dataTransfer.getData("text");
    const task = document.getElementById(data);
    document.getElementById(columnId).appendChild(task);

    document.querySelectorAll('.column').forEach(col => {
        col.classList.remove('drag-over');
    });
}

/* =========================
   VISUAL FEEDBACK
========================= */
function dragEnter(event) {
    event.currentTarget.classList.add('drag-over');
}

function dragLeave(event) {
    event.currentTarget.classList.remove('drag-over');
}

</script>

</body>
</html>
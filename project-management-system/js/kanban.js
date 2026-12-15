function allowDrop(ev) {
    ev.preventDefault();
}

function drag(ev, index) {
    ev.dataTransfer.setData("taskIndex", index);
}

function drop(ev, status) {
    ev.preventDefault();

    let index = ev.dataTransfer.getData("taskIndex");
    let tasks = JSON.parse(localStorage.getItem("tasks"));

    tasks[index].status = status;

    localStorage.setItem("tasks", JSON.stringify(tasks));
    loadKanban();
}

function loadKanban() {
    let tasks = JSON.parse(localStorage.getItem("tasks")) || [];

    ["todo","doing","done"].forEach(status => {
        let column = document.getElementById(status);
        column.innerHTML = "";

        tasks.forEach((t, i) => {
            if (t.status === status) {
                column.innerHTML += `
                <div class="card" draggable="true"
                    ondragstart="drag(event, ${i})">
                    ${t.title}
                </div>`;
            }
        });
    });
}

loadKanban();
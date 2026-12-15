async function loadComponent(id, file) {
    const res = await fetch(file);
    const html = await res.text();
    document.getElementById(id).innerHTML = html;
}

function initLayout() {
    const body = document.body;

    // Add header
    const headerDiv = document.createElement("div");
    headerDiv.id = "header";
    body.prepend(headerDiv);

    // Add footer
    const footerDiv = document.createElement("div");
    footerDiv.id = "footer";
    body.appendChild(footerDiv);

    loadComponent("header", "/project-management-system/components/header.html");
    loadComponent("footer", "/project-management-system/components/footer.html");
}

initLayout();
function toggleMenu() {
    const nav = document.querySelector("nav");
    nav.classList.toggle("show");
}
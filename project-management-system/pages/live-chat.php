<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Live Chat - PMS</title>

<link rel="stylesheet" href="../css/style.css">

<style>

/* =========================
   PAGE HEADER
========================= */
.page-header {
    padding: 60px 0 20px;
    text-align: center;
}

.page-header h1 {
    font-size: 38px;
    color: #1e3d59;
    font-weight: 700;
}

.page-header p {
    color: #666;
    margin-top: 10px;
    font-size: 16px;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
}

/* =========================
   CHAT LAYOUT
========================= */
.chat-section {
    padding: 40px 0 80px;
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 20px;
}

/* =========================
   USERS PANEL
========================= */
.chat-users {
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    padding: 15px;
    height: fit-content;
    position: sticky;
    top: 90px;
}

.chat-users h3 {
    color: #1e3d59;
    margin-bottom: 12px;
    font-size: 16px;
}

/* USER ITEM */
.user {
    display: flex;
    align-items: center;
    padding: 10px;
    border-radius: 10px;
    cursor: pointer;
    transition: 0.3s;
}

.user:hover {
    background: #f4f6f9;
}

.user img {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    margin-right: 10px;
    object-fit: cover;
}

.user span {
    font-size: 14px;
    color: #333;
}

/* ONLINE DOT */
.online {
    width: 9px;
    height: 9px;
    background: #10b981;
    border-radius: 50%;
    display: inline-block;
    margin-left: 6px;
}

/* =========================
   CHAT BOX
========================= */
.chat-box {
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    display: flex;
    flex-direction: column;
    height: 75vh;
    overflow: hidden;
}

/* =========================
   CHAT HEADER
========================= */
.chat-header {
    padding: 15px;
    border-bottom: 1px solid #eee;
    display: flex;
    align-items: center;
    gap: 12px;
    background: #fff;
}

.chat-header img {
    width: 42px;
    height: 42px;
    border-radius: 50%;
}

.chat-header strong {
    color: #1e3d59;
}

.chat-header small {
    display: block;
    color: #10b981;
    font-size: 12px;
}

/* =========================
   CHAT MESSAGES
========================= */
.chat-messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f9fafb;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* MESSAGE BUBBLES */
.message {
    max-width: 70%;
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 14px;
    line-height: 1.4;
    word-wrap: break-word;
}

/* OTHER USER */
.them {
    background: #e5e7eb;
    color: #333;
    align-self: flex-start;
}

/* MY MESSAGE */
.me {
    background: #1e3d59;
    color: white;
    align-self: flex-end;
}

/* =========================
   INPUT AREA
========================= */
.chat-input {
    display: flex;
    gap: 10px;
    padding: 12px;
    border-top: 1px solid #eee;
    background: #fff;
}

.chat-input input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    outline: none;
    transition: 0.3s;
}

.chat-input input:focus {
    border-color: #1e3d59;
    box-shadow: 0 0 5px rgba(30,61,89,0.2);
}

/* SEND BUTTON */
.chat-input button {
    padding: 12px 16px;
    background: #1e3d59;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
    font-weight: 600;
}

.chat-input button:hover {
    background: #16324a;
    transform: translateY(-2px);
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 768px) {
    .chat-section {
        grid-template-columns: 1fr;
    }

    .chat-box {
        height: 65vh;
    }
}

</style>

</head>

<body>

<!-- HEADER -->
<div id="header"></div>

<!-- ================= PAGE HEADER ================= -->
<section class="container page-header">
    <h1>Live Chat</h1>
    <p>
        Connect instantly with your team and support agents in real-time communication.
    </p>
</section>

<!-- ================= CHAT SECTION ================= -->
<section class="container chat-section">

    <!-- USERS LIST -->
    <div class="chat-users">

        <h3>Team Online</h3>

        <div class="user">
            <img src="https://i.pravatar.cc/40?img=1">
            <span>John Doe <span class="online"></span></span>
        </div>

        <div class="user">
            <img src="https://i.pravatar.cc/40?img=2">
            <span>Sarah Smith <span class="online"></span></span>
        </div>

        <div class="user">
            <img src="https://i.pravatar.cc/40?img=3">
            <span>Michael Lee</span>
        </div>

        <div class="user">
            <img src="https://i.pravatar.cc/40?img=4">
            <span>Emily Davis <span class="online"></span></span>
        </div>

    </div>

    <!-- CHAT BOX -->
    <div class="chat-box">

        <!-- HEADER -->
        <div class="chat-header">
            <img src="https://i.pravatar.cc/40?img=1">
            <div>
                <strong>John Doe</strong>
                <small>Online</small>
            </div>
        </div>

        <!-- MESSAGES -->
        <div class="chat-messages">

            <div class="message them">
                Hello! How can I help you today?
            </div>

            <div class="message me">
                I need help with project setup.
            </div>

            <div class="message them">
                Sure! Go to dashboard and click "New Project".
            </div>

            <div class="message me">
                Got it, thanks!
            </div>

        </div>

        <!-- INPUT -->
        <div class="chat-input">
            <input type="text" placeholder="Type your message...">
            <button>Send</button>
        </div>

    </div>

</section>

<!-- FOOTER -->
<div id="footer"></div>

<script>
// LOAD HEADER + FOOTER
fetch("../components/header.html")
.then(res => res.text())
.then(data => document.getElementById("header").innerHTML = data);

fetch("../components/footer.html")
.then(res => res.text())
.then(data => document.getElementById("footer").innerHTML = data);


// ======================
// SIMPLE LIVE CHAT LOGIC
// ======================

const input = document.querySelector(".chat-input input");
const button = document.querySelector(".chat-input button");
const chatBox = document.querySelector(".chat-messages");

// Load saved messages
let messages = JSON.parse(localStorage.getItem("chatMessages")) || [];

// Display messages
function renderMessages() {
    chatBox.innerHTML = "";
    messages.forEach(msg => {
        const div = document.createElement("div");
        div.classList.add("message", msg.type);
        div.textContent = msg.text;
        chatBox.appendChild(div);
    });

    chatBox.scrollTop = chatBox.scrollHeight;
}

// Send message
function sendMessage() {
    const text = input.value.trim();
    if (text === "") return;

    // Add my message
    messages.push({ text: text, type: "me" });

    // Fake reply (for demo)
    setTimeout(() => {
        messages.push({ text: "Thanks! We received your message.", type: "them" });
        localStorage.setItem("chatMessages", JSON.stringify(messages));
        renderMessages();
    }, 1000);

    localStorage.setItem("chatMessages", JSON.stringify(messages));

    input.value = "";
    renderMessages();
}

// Click button
button.addEventListener("click", sendMessage);

// Press Enter
input.addEventListener("keypress", function(e) {
    if (e.key === "Enter") {
        sendMessage();
    }
});

// Initial load
renderMessages();
</script>

</body>
</html>
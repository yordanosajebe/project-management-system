<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="0; url=/project-management-system/pms/auth/forgot_password.php">
    <title>Forgot Password — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div id="header"></div>

<div style="text-align:center; padding:80px 20px;">
    <div style="font-size:48px; margin-bottom:16px;">🔒</div>
    <h2 style="color:#1e3d59;">Redirecting to Forgot Password...</h2>
    <p style="color:#666; margin:10px 0 24px;">
        <a href="/project-management-system/pms/auth/forgot_password.php"
           style="color:#1e3d59; font-weight:600;">Click here</a> if not redirected automatically.
    </p>
</div>

<div id="footer"></div>
<script>
fetch("../components/header.html").then(r=>r.text()).then(h=>document.getElementById("header").innerHTML=h);
fetch("../components/footer.html").then(r=>r.text()).then(f=>document.getElementById("footer").innerHTML=f);
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'ProManage' ?> — ProManage</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if (isset($custom_styles)): ?>
    <style><?= $custom_styles ?></style>
    <?php endif; ?>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">

        <!-- LOGO -->
        <div class="auth-logo">
            <a href="/project-management-system/index.html" style="display:block; text-align:center; margin-bottom:4px;">
                <img src="/project-management-system/assets/images.jpg"
                     alt="Project Management Solutions Ltd."
                     style="height:52px; width:auto; display:inline-block;">
            </a>
        </div>

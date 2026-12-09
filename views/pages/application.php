?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Class Contribution</title>
    <link rel="icon" type="image/png" href="assets/images/class-contribution-emblem.png?v=1">
    <link rel="stylesheet" href="assets/css/app.css?v=20">
</head>
<body class="<?= $isAuthPage ? 'login-page' : 'app-page' ?>">
<?php if (!$user) {
    require APP_ROOT . '/views/pages/auth.php';
} else {
    require APP_ROOT . '/views/pages/dashboard.php';
}
?>
<script src="assets/js/app.js?v=8" defer></script>
</body>
</html>

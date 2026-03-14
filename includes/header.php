<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename(dirname($_SERVER['SCRIPT_NAME']));
if ($currentPage === 'morse') $currentPage = 'home';
$pageTitle = $pageTitle ?? 'Morse Code Trainer';
$profileName = $_SESSION['profile_name'] ?? null;
$profileId = $_SESSION['profile_id'] ?? null;
$profileColor = $_SESSION['profile_color'] ?? '#6C63FF';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Morse Trainer</title>
    <link rel="stylesheet" href="/morse/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>
<main class="container">

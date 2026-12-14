<?php
function startPage($title, $description) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | PeerTutor</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="brand">PeerTutor</div>

    <nav>
        <a href="index.php">Manage Tutors</a>
        <a href="find.php">Find a Tutor</a>
        <a href="sessions.php">Session Requests</a>
    </nav>
</header>

<main>

    <h1><?= e($title) ?></h1>
    <p class="description"><?= e($description) ?></p>

    <?php if (isset($_SESSION["message"])): ?>
        <div class="message">
            <?= e($_SESSION["message"]) ?>
        </div>
        <?php unset($_SESSION["message"]); ?>
    <?php endif; ?>

<?php
}

function endPage() {
?>
</main>
<script src="main.js"></script>
</body>
</html>
<?php
}
?>
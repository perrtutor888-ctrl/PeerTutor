<?php
require "db.php";
require "header.php";

$search = trim($_GET["search"] ?? "");
$keyword = "%" . $search . "%";

$stmt = $pdo->prepare(
    "select * from tutors
     where tutor_name like ? or subject like ?
     order by tutor_name"
);

$stmt->execute([$keyword, $keyword]);

$tutors = $stmt->fetchAll();

startPage(
    "Find a Tutor",
    "Search for student tutors by name or subject."
);
?>

<section>

    <h2>Search tutors</h2>

    <form method="get" class="search-form">

        <div class="search-field">

            <label>Name or subject</label>

            <input name="search"
                   placeholder="Search by tutor name or subject"
                   value="<?= e($search) ?>">

        </div>

        <div>

            <label>Search</label>

            <button type="submit">Search</button>

            <a href="find.php">Reset</a>

        </div>

    </form>

</section>

<section class="results">

    <h2>Available tutors</h2>

    <?php if (!$tutors): ?>

        <h3>No tutors available<?= $search ? " for this search" : " yet" ?>.</h3>

        <p>
            <?= $search
                ? "Try another name or subject."
                : "Tutor profiles will appear here once added." ?>
        </p>

    <?php else: ?>

        <div class="tutor-grid">

            <?php foreach ($tutors as $tutor): ?>

                <article class="tutor-card">

                    <div class="avatar">
                        <?= e(strtoupper(substr($tutor["tutor_name"], 0, 1))) ?>
                    </div>

                    <h3><?= e($tutor["tutor_name"]) ?></h3>

                    <p>
                        <strong>Subject:</strong>
                        <?= e($tutor["subject"]) ?>
                    </p>

                    <p>
                        <strong>Availability:</strong>
                        <?= e($tutor["availability"]) ?>
                    </p>

                    <p><?= e($tutor["bio"]) ?></p>

                    <a class="button"
                       href="sessions.php?tutor=<?= $tutor["tutor_id"] ?>">
                        Book Session
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<?php endPage(); ?>
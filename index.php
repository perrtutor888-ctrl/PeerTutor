<?php
require "db.php";
require "header.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    checkToken();

    $id = (int)($_POST["tutor_id"] ?? 0);

    if (isset($_POST["delete"])) {

        $stmt = $pdo->prepare(
            "delete from tutors where tutor_id = ?"
        );

        $stmt->execute([$id]);

        go("index.php", "Tutor profile deleted.");
    }

    $name = trim($_POST["tutor_name"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $availability = trim($_POST["availability"] ?? "");
    $bio = trim($_POST["bio"] ?? "");

    if (!$name || !$subject || !$availability || !$bio) {
        go("index.php", "Please complete all fields.");
    }

    if ($id > 0) {

        $stmt = $pdo->prepare(
            "update tutors
             set tutor_name=?, subject=?, availability=?, bio=?
             where tutor_id=?"
        );

        $stmt->execute([
            $name, $subject, $availability, $bio, $id
        ]);

        go("index.php", "Tutor profile updated.");

    } else {

        $stmt = $pdo->prepare(
            "insert into tutors
             (tutor_name, subject, availability, bio)
             values (?, ?, ?, ?)"
        );

        $stmt->execute([
            $name, $subject, $availability, $bio
        ]);

        go("index.php", "Tutor profile added.");
    }
}

$edit = [];

if (isset($_GET["edit"])) {

    $stmt = $pdo->prepare(
        "select * from tutors where tutor_id=?"
    );

    $stmt->execute([(int)$_GET["edit"]]);

    $edit = $stmt->fetch() ?: [];
}

$tutors = $pdo->query(
    "select * from tutors order by tutor_id desc"
)->fetchAll();

startPage(
    "Manage Tutors",
    "Create and maintain student tutor profiles."
);
?>

<div class="split">

    <section>

        <h2><?= $edit ? "Edit tutor" : "Add a tutor" ?></h2>

        <form method="post">

            <input type="hidden" name="token"
                   value="<?= e($_SESSION["token"]) ?>">

            <input type="hidden" name="tutor_id"
                   value="<?= e($edit["tutor_id"] ?? 0) ?>">

            <label>Tutor name</label>

            <input name="tutor_name"
                   placeholder="Enter full name"
                   maxlength="100"
                   value="<?= e($edit["tutor_name"] ?? "") ?>"
                   required>

            <label>Subject</label>

            <input name="subject"
                   placeholder="Enter subject"
                   maxlength="100"
                   value="<?= e($edit["subject"] ?? "") ?>"
                   required>

            <label>Availability</label>

            <input name="availability"
                   placeholder="e.g. Monday 10:00 AM"
                   maxlength="150"
                   value="<?= e($edit["availability"] ?? "") ?>"
                   required>

            <label>Bio</label>

            <textarea name="bio"
                      placeholder="Enter a short introduction"
                      required><?= e($edit["bio"] ?? "") ?></textarea>

            <button type="submit">
                <?= $edit ? "Save Changes" : "Add Tutor" ?>
            </button>

            <?php if ($edit): ?>
                <a href="index.php">Cancel</a>
            <?php endif; ?>

        </form>

    </section>

    <section>

        <h2>Tutor profiles</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Tutor name</th>
                        <th>Subject</th>
                        <th>Availability</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$tutors): ?>

                    <tr>
                        <td colspan="4">No tutor profiles yet.</td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($tutors as $tutor): ?>

                    <tr>

                        <td><?= e($tutor["tutor_name"]) ?></td>
                        <td><?= e($tutor["subject"]) ?></td>
                        <td><?= e($tutor["availability"]) ?></td>

                        <td>

                            <a href="?edit=<?= $tutor["tutor_id"] ?>">
                                Edit
                            </a>

                            <form method="post"
                                  class="inline delete-form">

                                <input type="hidden" name="token"
                                       value="<?= e($_SESSION["token"]) ?>">

                                <input type="hidden" name="tutor_id"
                                       value="<?= $tutor["tutor_id"] ?>">

                                <button name="delete" class="small">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php endPage(); ?>
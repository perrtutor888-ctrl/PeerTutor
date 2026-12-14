<?php
require "db.php";
require "header.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    checkToken();

    $pdo->beginTransaction();

    try {

        if (isset($_POST["decision"])) {

            $id = (int)($_POST["session_id"] ?? 0);
            $decision = $_POST["decision"];

            if (!in_array($decision, ["Accepted", "Rejected"], true)) {
                throw new Exception("Invalid decision.");
            }

            $stmt = $pdo->prepare(
                "select * from session_requests where session_id=?"
            );

            $stmt->execute([$id]);

            $request = $stmt->fetch();

            if (!$request) {
                throw new Exception("Session request not found.");
            }

            $stmt = $pdo->prepare(
                "select tutor_id from tutors
                 where tutor_id=? for update"
            );

            $stmt->execute([$request["tutor_id"]]);

            if (!$stmt->fetch()) {
                throw new Exception("Tutor not found.");
            }

            $stmt = $pdo->prepare(
                "select * from session_requests
                 where session_id=? for update"
            );

            $stmt->execute([$id]);
            $request = $stmt->fetch();

            if (!$request || $request["status"] !== "Pending") {
                throw new Exception("Request has already been processed.");
            }

            if ($decision === "Accepted") {

                $stmt = $pdo->prepare(
                    "select session_id from session_requests
                     where tutor_id=?
                     and session_datetime=?
                     and status='Accepted'
                     and session_id<>?"
                );

                $stmt->execute([
                    $request["tutor_id"],
                    $request["session_datetime"],
                    $id
                ]);

                if ($stmt->fetch()) {
                    throw new Exception(
                        "The tutor already has an accepted session at this time."
                    );
                }
            }

            $stmt = $pdo->prepare(
                "update session_requests
                 set status=? where session_id=?"
            );

            $stmt->execute([$decision, $id]);

            $pdo->commit();

            go(
                "sessions.php",
                "Session request " . strtolower($decision) . "."
            );
        }

        $tutor = (int)($_POST["tutor_id"] ?? 0);
        $student = trim($_POST["student_name"] ?? "");
        $datetime = $_POST["session_datetime"] ?? "";
        $topic = trim($_POST["topic"] ?? "");

        $date = DateTime::createFromFormat(
            "!Y-m-d\\TH:i",
            $datetime
        );

        if (
            !$tutor || !$student || !$topic ||
            !$date || $date->format("Y-m-d\\TH:i") !== $datetime
        ) {
            throw new Exception("Please enter valid session details.");
        }

        if ($date <= new DateTime()) {
            throw new Exception("Please select a future date and time.");
        }

        $datetime = $date->format("Y-m-d H:i:s");

        $stmt = $pdo->prepare(
            "select tutor_id from tutors
             where tutor_id=? for update"
        );

        $stmt->execute([$tutor]);

        if (!$stmt->fetch()) {
            throw new Exception("Tutor not found.");
        }

        $stmt = $pdo->prepare(
            "select session_id from session_requests
             where tutor_id=? and student_name=?
             and session_datetime=?"
        );

        $stmt->execute([$tutor, $student, $datetime]);

        if ($stmt->fetch()) {
            throw new Exception("You have already requested this session.");
        }

        $stmt = $pdo->prepare(
            "select session_id from session_requests
             where tutor_id=? and session_datetime=?
             and status='Accepted'"
        );

        $stmt->execute([$tutor, $datetime]);

        if ($stmt->fetch()) {
            throw new Exception("This session time is already booked.");
        }

        $stmt = $pdo->prepare(
            "insert into session_requests
             (tutor_id, student_name, session_datetime, topic)
             values (?, ?, ?, ?)"
        );

        $stmt->execute([
            $tutor, $student, $datetime, $topic
        ]);

        $pdo->commit();

        go("sessions.php", "Session request submitted.");

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        go("sessions.php", "Unable to process the request.");

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        go("sessions.php", $ex->getMessage());
    }
}

$tutors = $pdo->query(
    "select tutor_id, tutor_name, subject
     from tutors order by tutor_name"
)->fetchAll();

$requests = $pdo->query(
    "select r.*, t.tutor_name
     from session_requests r
     join tutors t on r.tutor_id=t.tutor_id
     order by r.session_id desc"
)->fetchAll();

startPage(
    "Session Requests",
    "Request a study session and review its status."
);
?>

<div class="split">

    <section>

        <h2>Book a session</h2>

        <form method="post">

            <input type="hidden" name="token"
                   value="<?= e($_SESSION["token"]) ?>">

            <label>Select tutor</label>

            <select name="tutor_id" required>

                <option value="">Choose a tutor</option>

                <?php foreach ($tutors as $tutor): ?>

                    <option value="<?= $tutor["tutor_id"] ?>"
                        <?= (int)($_GET["tutor"] ?? 0) ===
                            (int)$tutor["tutor_id"] ? "selected" : "" ?>>

                        <?= e($tutor["tutor_name"]) ?>
                        - <?= e($tutor["subject"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label>Student name</label>

            <input name="student_name"
                   placeholder="Enter full name"
                   maxlength="100"
                   required>

            <label>Session date and time</label>

            <input type="datetime-local"
                   name="session_datetime"
                   required>

            <label>Topic</label>

            <textarea name="topic"
                      placeholder="Enter study topic"
                      maxlength="200"
                      required></textarea>

            <button type="submit">Send Request</button>

        </form>

    </section>

    <section>

        <h2>Session history</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Tutor</th>
                        <th>Student</th>
                        <th>Date / Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (!$requests): ?>

                    <tr>
                        <td colspan="5">No session requests yet.</td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($requests as $request): ?>

                    <tr>

                        <td><?= e($request["tutor_name"]) ?></td>

                        <td><?= e($request["student_name"]) ?></td>

                        <td>
                            <?= e(date(
                                "Y-m-d H:i",
                                strtotime($request["session_datetime"])
                            )) ?>
                        </td>

                        <td><?= e($request["status"]) ?></td>

                        <td>

                            <?php if ($request["status"] === "Pending"): ?>

                                <form method="post" class="inline">

                                    <input type="hidden" name="token"
                                           value="<?= e($_SESSION["token"]) ?>">

                                    <input type="hidden" name="session_id"
                                           value="<?= $request["session_id"] ?>">

                                    <button name="decision"
                                            value="Accepted"
                                            class="small">
                                        Accept
                                    </button>

                                    <button name="decision"
                                            value="Rejected"
                                            class="small">
                                        Reject
                                    </button>

                                </form>

                            <?php else: ?>

                                Completed

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php endPage(); ?>
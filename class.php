<?php
require_once 'includes/layout.php';
$id = (int)($_GET['id'] ?? 0);
$class = q('SELECT * FROM Fitness_Class WHERE class_id = ?', array($id))->fetch();
if (!$class) {
    http_response_code(404);
    page_header('Class not found');
    page_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    require_role('Member');
    $uid = user()['id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'enroll' || $action === 'cancel') {
        $sid = (int)($_POST['session'] ?? 0);
        $s = q('SELECT * FROM Class_Session WHERE session_id = ? AND fitness_class = ?', array($sid, $id))->fetch();
        $old = q('SELECT status FROM Class_Enrollment WHERE member = ? AND class_session = ?', array($uid, $sid))->fetch();
        if (!$s) {
            flash('Session not found.', 'err');
        } elseif ($action === 'cancel') {
            q("UPDATE Class_Enrollment SET status = 'Cancelled' WHERE member = ? AND class_session = ?", array($uid, $sid));
            flash('Enrollment cancelled.');
        } elseif ($s['status'] !== 'Scheduled' || $s['date'] < date('Y-m-d')) {
            flash('This session is not open for enrollment.', 'err');
        } elseif ($old && $old['status'] === 'Active') {
            flash('You are already enrolled in this session.', 'err');
        } elseif ($old) {
            q("UPDATE Class_Enrollment SET status = 'Active', enrollment_date = date('now') WHERE member = ? AND class_session = ?", array($uid, $sid));
            flash('Enrolled!');
        } else {
            q("INSERT INTO Class_Enrollment(member, class_session, status) VALUES (?, ?, 'Active')", array($uid, $sid));
            flash('Enrolled!');
        }
    } elseif ($action === 'review') {
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        if ($rating < 1 || $rating > 5 || mb_strlen($comment) > 500) {
            flash('Invalid review (rating 1-5, comment up to 500 characters).', 'err');
        } else {
            $old = q('SELECT review_id FROM Review WHERE member = ? AND fitness_class = ?', array($uid, $id))->fetch();
            if ($old) q("UPDATE Review SET rating = ?, comment = ?, date = date('now') WHERE review_id = ?", array($rating, $comment, $old['review_id']));
            else q('INSERT INTO Review(rating, comment, member, fitness_class) VALUES (?, ?, ?, ?)', array($rating, $comment, $uid, $id));
            flash('Review saved.');
        }
    }
    redirect('class.php?id=' . $id);
}

$uid = user() ? user()['id'] : 0;
$sessions = q("SELECT s.*, (SELECT COUNT(*) FROM Class_Enrollment e WHERE e.class_session = s.session_id AND e.status = 'Active') AS taken,
               (SELECT e.status FROM Class_Enrollment e WHERE e.class_session = s.session_id AND e.member = ?) AS mine
               FROM Class_Session s WHERE s.fitness_class = ? ORDER BY s.date, s.start_time", array($uid, $id))->fetchAll();
$trainers = q('SELECT u.name, t.specialization, ta.start_date FROM Trainer_Assignment ta
               JOIN Trainer t ON t.id = ta.trainer JOIN User u ON u.id = t.id WHERE ta.fitness_class = ?', array($id))->fetchAll();
$reviews = q('SELECT r.rating, r.comment, r.date, u.name FROM Review r JOIN User u ON u.id = r.member
              WHERE r.fitness_class = ? ORDER BY r.date DESC, r.review_id DESC', array($id))->fetchAll();
$myReview = $uid ? q('SELECT rating, comment FROM Review WHERE member = ? AND fitness_class = ?', array($uid, $id))->fetch() : false;

page_header($class['name']);
?>
<p><?= e($class['description']) ?></p>

<h2>Trainers</h2>
<?php if (!$trainers): ?><p class="muted">No trainers assigned yet.</p><?php endif; ?>
<ul>
<?php foreach ($trainers as $t): ?>
  <li><?= e($t['name']) ?> <span class="muted">(<?= e($t['specialization']) ?>, since <?= e($t['start_date']) ?>)</span></li>
<?php endforeach; ?>
</ul>

<h2>Sessions</h2>
<div class="table-wrap"><table>
<tr><th>Date</th><th>Time</th><th>Status</th><th>Enrolled</th><th></th></tr>
<?php foreach ($sessions as $s): ?>
<tr>
  <td><?= e($s['date']) ?></td><td><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></td>
  <td><span class="tag <?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
  <td><?= (int)$s['taken'] ?></td>
  <td>
<?php if ($uid && $s['status'] === 'Scheduled'): ?>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="session" value="<?= (int)$s['session_id'] ?>">
<?php if ($s['mine'] === 'Active'): ?>
      <input type="hidden" name="action" value="cancel"><button class="small danger">Cancel enrollment</button>
<?php else: ?>
      <input type="hidden" name="action" value="enroll"><button class="small">Enroll</button>
<?php endif; ?>
    </form>
<?php elseif (!$uid && $s['status'] === 'Scheduled'): ?><a href="login.php">Log in to enroll</a><?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$sessions): ?><tr><td colspan="5">No sessions scheduled.</td></tr><?php endif; ?>
</table></div>

<h2>Reviews</h2>
<?php foreach ($reviews as $r): ?>
  <div class="card" style="margin-bottom:.5rem"><strong><?= e($r['name']) ?></strong> — <?= (int)$r['rating'] ?>/5 <span class="muted">(<?= e($r['date']) ?>)</span><br><?= e($r['comment']) ?></div>
<?php endforeach; ?>
<?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php endif; ?>

<?php if ($uid): ?>
<h3>Your review</h3>
<form method="post" class="box">
  <?= csrf_field() ?><input type="hidden" name="action" value="review">
  <label for="rating">Rating</label>
  <select id="rating" name="rating">
<?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"<?= ($myReview && (int)$myReview['rating'] === $i) ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?>
  </select>
  <label for="comment">Comment</label><textarea id="comment" name="comment" rows="3" maxlength="500"><?= e($myReview['comment'] ?? '') ?></textarea>
  <button>Save review</button>
</form>
<?php endif; ?>
<?php page_footer();

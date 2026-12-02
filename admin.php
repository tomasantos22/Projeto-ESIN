<?php
require_once 'includes/layout.php';
require_role('Administrator');
$me = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $target = (int)($_POST['user'] ?? 0);
    $role = $_POST['role'] ?? '';
    if (!q('SELECT 1 FROM User WHERE id = ?', array($target))->fetch()) {
        flash('User not found.', 'err');
    } elseif (($_POST['do'] ?? '') === 'grant' && in_array($role, array('Member', 'Trainer', 'Nutritionist', 'Administrator'), true)) {
        q("INSERT OR IGNORE INTO $role(id) VALUES (?)", array($target));   // $role comes from the whitelist above
        flash("Role $role granted.");
    } elseif (($_POST['do'] ?? '') === 'delete') {
        if ($target === $me) flash('You cannot delete your own account.', 'err');
        else {
            try { q('DELETE FROM User WHERE id = ?', array($target)); flash('User deleted.'); }
            catch (PDOException $ex) { flash('This user cannot be deleted (still referenced by classes or assignments).', 'err'); }
        }
    }
    redirect('admin.php');
}
$users = q('SELECT u.id, u.name, u.email, (m.id IS NOT NULL) AS m, (t.id IS NOT NULL) AS t, (n.id IS NOT NULL) AS n, (a.id IS NOT NULL) AS a
            FROM User u LEFT JOIN Member m ON m.id = u.id LEFT JOIN Trainer t ON t.id = u.id
            LEFT JOIN Nutritionist n ON n.id = u.id LEFT JOIN Administrator a ON a.id = u.id ORDER BY u.name')->fetchAll();
page_header('Administration — users');
admin_nav();
?>
<div class="table-wrap"><table>
<tr><th>Name</th><th>Email</th><th>Roles</th><th>Grant role</th><th></th></tr>
<?php foreach ($users as $u):
    $r = array();
    if ($u['m']) $r[] = 'Member'; if ($u['t']) $r[] = 'Trainer'; if ($u['n']) $r[] = 'Nutritionist'; if ($u['a']) $r[] = 'Administrator'; ?>
<tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(implode(', ', $r)) ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="grant"><input type="hidden" name="user" value="<?= (int)$u['id'] ?>">
<select name="role" style="width:auto">
<?php foreach (array('Member', 'Trainer', 'Nutritionist', 'Administrator') as $role): ?><option><?= $role ?></option><?php endforeach; ?>
</select> <button class="small">Grant</button></form></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="user" value="<?= (int)$u['id'] ?>"><button class="small danger">Delete</button></form></td></tr>
<?php endforeach; ?>
</table></div>
<?php page_footer();

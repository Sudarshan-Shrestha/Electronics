<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_role('admin', '../');

$active = 'users';
$myId = (int) $_SESSION['user_id'];

// ---- Handle actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    if ($targetId === $myId && in_array($action, ['block', 'delete', 'demote'], true)) {
        set_flash('error', "You can't block, demote, or delete your own account.");
    } else {
        switch ($action) {
            case 'block':
                $pdo->prepare("UPDATE users SET status='blocked' WHERE id=?")->execute([$targetId]);
                set_flash('success', 'User blocked.');
                break;
            case 'unblock':
                $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$targetId]);
                set_flash('success', 'User unblocked.');
                break;
            case 'promote':
                $pdo->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$targetId]);
                set_flash('success', 'User promoted to admin.');
                break;
            case 'demote':
                $pdo->prepare("UPDATE users SET role='user' WHERE id=?")->execute([$targetId]);
                set_flash('success', 'Admin demoted to regular user.');
                break;
            case 'delete':
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$targetId]);
                set_flash('success', 'User deleted.');
                break;
        }
    }
    header('Location: users.php');
    exit;
}

$roleFilter = $_GET['role'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM users WHERE 1=1';
$params = [];
if (in_array($roleFilter, ['user', 'admin'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
if ($search !== '') {
    $sql .= ' AND (full_name LIKE ? OR email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage users — TechNova Electronics</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash">
  <?php include '../includes/admin_sidebar.php'; ?>
  <main class="dash-main">
    <div class="dash-topbar">
      <div>
        <h1>Users</h1>
        <p><?= count($users) ?> account(s) registered</p>
      </div>
      <a href="../install/create_admin.php" class="btn btn-outline">Create admin</a>
    </div>

    <?php render_flash(); ?>

    <div class="toolbar">
      <div class="tabs">
        <a href="users.php" class="tab-link <?= $roleFilter==='all'?'active':'' ?>">All</a>
        <a href="users.php?role=user" class="tab-link <?= $roleFilter==='user'?'active':'' ?>">Customers</a>
        <a href="users.php?role=admin" class="tab-link <?= $roleFilter==='admin'?'active':'' ?>">Admins</a>
      </div>
      <form method="get" style="margin-left:auto;display:flex;gap:8px;">
        <?php if ($roleFilter !== 'all'): ?><input type="hidden" name="role" value="<?= h($roleFilter) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Search by name or email…" value="<?= h($search) ?>">
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('search') ?></button>
      </form>
    </div>

    <div class="panel">
      <?php if (!$users): ?>
        <div class="empty-state"><?= icon('users') ?><p>No users found.</p></div>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><b><?= h($u['full_name']) ?></b><?= $u['id']===$myId ? ' <span class="pill cyan">You</span>' : '' ?></td>
                <td class="mono" style="font-size:12.5px;"><?= h($u['email']) ?></td>
                <td><span class="pill <?= $u['role']==='admin' ? 'amber' : '' ?>"><?= h($u['role']) ?></span></td>
                <td><span class="pill <?= $u['status']==='blocked' ? 'red' : '' ?>"><?= h($u['status']) ?></span></td>
                <td class="mono" style="font-size:12px;"><?= h(date('M j, Y', strtotime($u['created_at']))) ?></td>
                <td>
                  <div class="row-actions">
                    <?php if ($u['status'] === 'active'): ?>
                      <form method="post"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="block"><button class="btn btn-outline btn-sm" <?= $u['id']===$myId?'disabled':'' ?>>Block</button></form>
                    <?php else: ?>
                      <form method="post"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="unblock"><button class="btn btn-outline btn-sm">Unblock</button></form>
                    <?php endif; ?>

                    <?php if ($u['role'] === 'user'): ?>
                      <form method="post"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="promote"><button class="btn btn-outline btn-sm">Make admin</button></form>
                    <?php else: ?>
                      <form method="post"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="demote"><button class="btn btn-outline btn-sm" <?= $u['id']===$myId?'disabled':'' ?>>Make user</button></form>
                    <?php endif; ?>

                    <form method="post" data-confirm="Delete <?= h($u['full_name']) ?>'s account permanently?">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <input type="hidden" name="action" value="delete">
                      <button class="btn btn-danger btn-sm" <?= $u['id']===$myId?'disabled':'' ?>><?= icon('trash') ?></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>

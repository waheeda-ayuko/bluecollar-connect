<?php
// Notification module: list and mark as read
require __DIR__ . '/_init.php';
$u = current_user() ?: redirect('login.php');
$st = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT 50');
$st->execute([$u['user_id']]);
$rows = $st->fetchAll();
db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$u['user_id']]);
render_header('Notifications');
echo '<h1>Notifications</h1><div class="card">';
foreach ($rows as $n) {
    echo '<p class="' . ($n['is_read'] ? '' : 'unread') . '">' . e($n['message']) . ' <span class="muted small">' . e($n['created_at']) . '</span>'
        . ($n['link'] ? ' <a href="' . e($n['link']) . '">Open</a>' : '') . '</p>';
}
if (!$rows) echo '<p class="muted">No notifications yet.</p>';
echo '</div>';
render_footer();

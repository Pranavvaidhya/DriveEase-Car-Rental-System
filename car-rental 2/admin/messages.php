<?php
$adminTitle = 'Contact Messages';
require_once 'includes/header.php';
$db = getDB();

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM contact_messages WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('Message deleted.', 'success');
    header('Location: messages.php'); exit;
}
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $db->prepare("UPDATE contact_messages SET is_read=1 WHERE id=?")->execute([(int)$_GET['read']]);
    header('Location: messages.php'); exit;
}

$msgs = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
$unread = count(array_filter($msgs, fn($m) => !$m['is_read']));
?>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-envelope text-accent me-2"></i>Contact Messages</h4>
    <p><?= count($msgs) ?> messages, <?= $unread ?> unread</p>
  </div>
</div>

<div class="admin-table-card">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if(empty($msgs)): ?>
        <tr><td colspan="6"><div class="admin-empty"><i class="fas fa-inbox"></i><h6>No messages yet</h6></div></td></tr>
        <?php else: ?>
        <?php foreach($msgs as $m): ?>
        <tr style="<?= !$m['is_read']?'background:rgba(245,158,11,0.03)':'' ?>">
          <td>
            <strong <?= !$m['is_read']?'style="color:var(--text-primary);"':'' ?>><?= clean($m['name']) ?></strong><br>
            <span style="color:var(--text-muted);font-size:0.75rem;"><?= clean($m['email']) ?></span><br>
            <?php if($m['phone']): ?><span style="color:var(--text-muted);font-size:0.75rem;"><?= clean($m['phone']) ?></span><?php endif; ?>
          </td>
          <td><?= clean($m['subject'] ?? 'General') ?></td>
          <td style="max-width:280px;color:var(--text-secondary);font-size:0.85rem;">
            <?= clean(substr($m['message'],0,100)) ?><?= strlen($m['message'])>100?'...':'' ?>
          </td>
          <td style="font-size:0.8rem;"><?= formatDateTime($m['created_at']) ?></td>
          <td><?= $m['is_read'] ? '<span class="badge badge-secondary">Read</span>' : '<span class="badge badge-warning">Unread</span>' ?></td>
          <td>
            <div style="display:flex;gap:4px;">
              <?php if(!$m['is_read']): ?>
              <a href="?read=<?= $m['id'] ?>" class="btn-action toggle" title="Mark as Read"><i class="fas fa-check"></i></a>
              <?php endif; ?>
              <a href="mailto:<?= clean($m['email']) ?>" class="btn-action view" title="Reply"><i class="fas fa-reply"></i></a>
              <a href="?delete=<?= $m['id'] ?>" class="btn-action delete" title="Delete"
                 onclick="return confirm('Delete this message?')"><i class="fas fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

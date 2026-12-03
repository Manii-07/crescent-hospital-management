<?php
require_once __DIR__.'/../includes/auth.php';
require_role('admin');
$panel=true;
$title='Contact messages';
if(post()) {
    verify_csrf();
    query('UPDATE contact_messages SET is_read=1 WHERE id=?',[(int)($_POST['id']??0)]);
    flash('Message marked as read.');
    redirect('admin/messages.php');
}
include __DIR__.'/../includes/header.php';
$messages=rows('SELECT * FROM contact_messages ORDER BY is_read,id DESC');
foreach($messages as $m):
?><article class="panel-card">
<h2><?= e($m['name']) ?> <?= $m['is_read']?'':'· New' ?></h2>
<p class="hint">
<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> · <?= e($m['created_at']) ?></p>
<p style="white-space:pre-wrap"><?= e($m['message']) ?></p><?php if(!$m['is_read']): ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= $m['id'] ?>">
<button>Mark as read</button>
</form><?php endif; ?></article><?php endforeach;if(!$messages)empty_state('No contact messages yet.');include __DIR__.'/../includes/footer.php'; ?>

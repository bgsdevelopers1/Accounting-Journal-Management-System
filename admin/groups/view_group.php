<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_admin_page();

$group = null;
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $group = $conn->fetchOne('SELECT * FROM group_list WHERE id = ? LIMIT 1', array((int) $_GET['id']));
}
if (!$group) {
    echo '<div class="alert alert-warning mb-0">Account group not found.</div>';
    exit;
}
?>
<style>
  #uni_modal .modal-footer{
    display: none !important;
  }
</style>
<div class="container-fluid">
  <dl>
    <dt class="text-muted">Group</dt>
    <dd class="pl-4 font-weight-bold"><?php echo e($group['name']); ?></dd>
    <dt class="text-muted">Description</dt>
    <dd class="pl-4">
      <p class="mb-2"><small><?php echo nl2br(e($group['description'])); ?></small></p>
    </dd>
    <dt class="text-muted">Group Type</dt>
    <dd class="pl-4">
      <p class="mb-2"><?php echo (int) $group['type'] === 1 ? 'Debit' : 'Credit'; ?></p>
    </dd>
    <dt class="text-muted">Status</dt>
    <dd class="pl-4">
      <?php if ((int) $group['status'] === 1): ?>
        <span class="badge badge-primary bg-gradient-primary px-3 rounded-pill">Active</span>
      <?php else: ?>
        <span class="badge badge-danger bg-gradient-danger px-3 rounded-pill">Inactive</span>
      <?php endif; ?>
    </dd>
  </dl>
  <div class="col-12 text-right">
    <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
  </div>
</div>

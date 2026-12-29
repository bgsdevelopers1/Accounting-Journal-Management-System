<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_auth_page();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    echo '<div class="alert alert-warning mb-0">Invalid journal entry ID.</div>';
    exit;
}

$journal = $conn->fetchOne(
    'SELECT j.*, u.username AS encoded_by FROM journal_entries j LEFT JOIN users u ON u.id = j.user_id WHERE j.id = ? LIMIT 1',
    array($id)
);
if (!$journal) {
    echo '<div class="alert alert-warning mb-0">Journal entry not found.</div>';
    exit;
}
if (!is_admin_user() && (int) $journal['user_id'] !== current_user_id()) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Access denied.</div>';
    exit;
}

$items = $conn->fetchAll(
    'SELECT ji.*, a.name AS account, g.name AS group_name, g.type AS group_type FROM journal_items ji INNER JOIN account_list a ON ji.account_id = a.id INNER JOIN group_list g ON ji.group_id = g.id WHERE ji.journal_id = ? ORDER BY ji.id ASC',
    array($id)
);

$totalDebit = 0.0;
$totalCredit = 0.0;
?>
<style>
  #uni_modal .modal-footer{
    display: none;
  }
</style>
<div class="container-fluid">
  <div class="row mb-2">
    <div class="col-md-4"><strong>Journal Code:</strong> <?php echo e($journal['code']); ?></div>
    <div class="col-md-4"><strong>Entry Date:</strong> <?php echo e(date('M d, Y', strtotime($journal['journal_date']))); ?></div>
    <div class="col-md-4"><strong>Encoded By:</strong> <?php echo e(!empty($journal['encoded_by']) ? $journal['encoded_by'] : 'N/A'); ?></div>
  </div>
  <div class="mb-3">
    <strong>Description:</strong> <?php echo e($journal['description']); ?>
  </div>
  <table class="table table-bordered table-sm">
    <thead>
      <tr class="bg-gradient-primary text-light">
        <th>Account</th>
        <th>Group</th>
        <th class="text-right">Debit</th>
        <th class="text-right">Credit</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it):
        if ((int) $it['group_type'] === 1) {
            $totalDebit += (float) $it['amount'];
        } else {
            $totalCredit += (float) $it['amount'];
        }
      ?>
      <tr>
        <td><?php echo e($it['account']); ?></td>
        <td><?php echo e($it['group_name']); ?></td>
        <td class="text-right"><?php echo (int) $it['group_type'] === 1 ? e(format_num($it['amount'])) : ''; ?></td>
        <td class="text-right"><?php echo (int) $it['group_type'] === 2 ? e(format_num($it['amount'])) : ''; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr class="bg-light font-weight-bold">
        <th colspan="2" class="text-right">Total</th>
        <th class="text-right"><?php echo e(format_num($totalDebit)); ?></th>
        <th class="text-right"><?php echo e(format_num($totalCredit)); ?></th>
      </tr>
    </tfoot>
  </table>
  <div class="text-right mt-3">
    <button class="btn btn-sm btn-flat btn-primary" type="button" id="edit_journal_btn"><i class="fa fa-edit"></i> Edit</button>
    <button class="btn btn-sm btn-flat btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
  </div>
</div>
<script>
  $(function(){
    $('#edit_journal_btn').click(function(){
      uni_modal('Edit Journal Entry', 'journals/manage_journal.php?id=<?php echo $id; ?>', 'mid-large');
    });
  });
</script>

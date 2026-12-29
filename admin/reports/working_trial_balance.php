<?php
require_auth_page();

$defaultFrom = date('Y-m-d', strtotime('-7 days'));
$defaultTo = date('Y-m-d');
$from = isset($_GET['from']) && is_valid_date((string) $_GET['from']) ? (string) $_GET['from'] : $defaultFrom;
$to = isset($_GET['to']) && is_valid_date((string) $_GET['to']) ? (string) $_GET['to'] : $defaultTo;
if ($from > $to) {
    $tmp = $from;
    $from = $to;
    $to = $tmp;
}

$params = array($from, $to);
$userFilter = '';
if (!is_admin_user()) {
    $userFilter = ' AND j.user_id = ?';
    $params[] = current_user_id();
}

$rows = $conn->fetchAll(
    'SELECT ji.amount, a.id AS account_id, a.name AS account_name, g.type AS group_type, j.journal_date, j.description, j.code FROM journal_items ji INNER JOIN journal_entries j ON j.id = ji.journal_id INNER JOIN account_list a ON a.id = ji.account_id INNER JOIN group_list g ON g.id = ji.group_id WHERE j.journal_date BETWEEN ? AND ?' . $userFilter . ' ORDER BY a.name ASC, j.journal_date ASC, j.id ASC, ji.id ASC',
    $params
);

$grouped = array();
foreach ($rows as $r) {
    $grouped[$r['account_name']][] = $r;
}
?>
<style>
  th.p-0, td.p-0{
    padding: 0 !important;
  }
</style>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">Working Trial Balance</h3>
  </div>
  <div class="card-body">
    <div class="callout border-primary shadow rounded-0">
      <h4 class="text-muted">Filter Date</h4>
      <form action="" id="filter">
        <div class="row align-items-end">
          <div class="col-md-4 form-group">
            <label for="from" class="control-label">Date From</label>
            <input type="date" id="from" name="from" value="<?php echo e($from); ?>" class="form-control form-control-sm rounded-0" required>
          </div>
          <div class="col-md-4 form-group">
            <label for="to" class="control-label">Date To</label>
            <input type="date" id="to" name="to" value="<?php echo e($to); ?>" class="form-control form-control-sm rounded-0" required>
          </div>
          <div class="col-md-4 form-group">
            <button class="btn btn-default bg-gradient-navy btn-flat btn-sm" type="submit"><i class="fa fa-filter"></i> Filter</button>
            <button class="btn btn-default border btn-flat btn-sm" id="print" type="button"><i class="fa fa-print"></i> Print</button>
          </div>
        </div>
      </form>
    </div>
    <div class="container-fluid" id="outprint">
      <h3 class="text-center"><b><?php echo e($_settings->info('name')); ?></b></h3>
      <h4 class="text-center"><b>Working Trial Balance</b></h4>
      <?php if ($from === $to): ?>
        <p class="m-0 text-center"><?php echo e(date('M d, Y', strtotime($from))); ?></p>
      <?php else: ?>
        <p class="m-0 text-center"><?php echo e(date('M d, Y', strtotime($from)) . ' - ' . date('M d, Y', strtotime($to))); ?></p>
      <?php endif; ?>
      <hr>
      <table class="table table-hover table-bordered">
        <thead>
          <tr>
            <th class="text-center">Date</th>
            <th class="text-center">Description</th>
            <th class="text-center">Ref. Code</th>
            <th class="text-center">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $balance = 0.0;
            if (empty($grouped)):
          ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-3">No journal items found for the selected date range.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($grouped as $accountName => $items): ?>
              <tr class="bg-light">
                <th colspan="4"><?php echo e($accountName); ?></th>
              </tr>
              <?php foreach ($items as $irow):
                if ((int) $irow['group_type'] === 1) {
                    $balance += (float) $irow['amount'];
                } else {
                    $balance -= (float) $irow['amount'];
                }
              ?>
                <tr>
                  <td><?php echo e(date('M d, Y', strtotime($irow['journal_date']))); ?></td>
                  <td><?php echo e($irow['description']); ?></td>
                  <td><?php echo e($irow['code']); ?></td>
                  <td class="text-right"><?php echo (int) $irow['group_type'] === 1 ? e(format_num($irow['amount'])) : '-' . e(format_num($irow['amount'])); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-center">Total</th>
            <th class="text-right"><?php echo e(format_num(abs($balance) < 0.005 ? 0 : $balance)); ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
<script>
  $(document).ready(function(){
    $('#filter').submit(function(e){
      e.preventDefault();
      location.href = './?page=reports/working_trial_balance&' + $(this).serialize();
    });
    $('#print').click(function(){
      start_loader();
      var _h = $('head').clone();
      var _p = $('#outprint').clone();
      var el = $('<div>');
      _h.find('title').text('Working Trial Balance - Print View');
      _h.append('<style>html,body{ min-height: unset !important;}</style>');
      el.append(_h);
      el.append(_p);
      var nw = window.open('', '_blank', 'width=900,height=700,top=50,left=250');
      if (!nw) {
        end_loader();
        alert_toast('Please allow pop-ups to print the report.', 'warning');
        return;
      }
      nw.document.write(el.html());
      nw.document.close();
      setTimeout(function(){
        nw.print();
        setTimeout(function(){
          nw.close();
          end_loader();
        }, 200);
      }, 400);
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
  });
</script>

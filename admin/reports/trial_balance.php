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

$journals = $conn->fetchAll(
    'SELECT j.* FROM journal_entries j WHERE j.journal_date BETWEEN ? AND ?' . $userFilter . ' ORDER BY j.journal_date ASC, j.id ASC',
    $params
);

$itemsParams = array($from, $to);
$itemsFilter = '';
if (!is_admin_user()) {
    $itemsFilter = ' AND j.user_id = ?';
    $itemsParams[] = current_user_id();
}
$allItems = $conn->fetchAll(
    'SELECT ji.*, a.name AS account, g.type AS group_type FROM journal_items ji INNER JOIN journal_entries j ON j.id = ji.journal_id INNER JOIN account_list a ON ji.account_id = a.id INNER JOIN group_list g ON ji.group_id = g.id WHERE j.journal_date BETWEEN ? AND ?' . $itemsFilter . ' ORDER BY ji.id ASC',
    $itemsParams
);

$itemsByJournal = array();
foreach ($allItems as $it) {
    $itemsByJournal[(int) $it['journal_id']][] = $it;
}
?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">Trial Balance</h3>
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
      <style>
        th.p-0, td.p-0{
          padding: 0 !important;
        }
      </style>
      <h3 class="text-center"><b><?php echo e($_settings->info('name')); ?></b></h3>
      <h4 class="text-center"><b>Trial Balance</b></h4>
      <?php if ($from === $to): ?>
        <p class="m-0 text-center"><?php echo e(date('M d, Y', strtotime($from))); ?></p>
      <?php else: ?>
        <p class="m-0 text-center"><?php echo e(date('M d, Y', strtotime($from)) . ' - ' . date('M d, Y', strtotime($to))); ?></p>
      <?php endif; ?>
      <hr>
      <table class="table table-hover table-bordered">
        <colgroup>
          <col width="20%">
          <col width="20%">
          <col width="60%">
        </colgroup>
        <thead>
          <tr>
            <th>Date</th>
            <th>Journal Code</th>
            <th class="p-0">
              <div class="d-flex w-100">
                <div class="col-6 border py-1 px-2">Description</div>
                <div class="col-3 border py-1 px-2 text-right">Debit</div>
                <div class="col-3 border py-1 px-2 text-right">Credit</div>
              </div>
            </th>
          </tr>
        </thead>
        <tbody>
          <?php
            $totalDebit = 0.0;
            $totalCredit = 0.0;
            if (empty($journals)):
          ?>
            <tr>
              <td colspan="3" class="text-center text-muted py-3">No journal entries found for the selected date range.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($journals as $row):
              $jItems = isset($itemsByJournal[(int) $row['id']]) ? $itemsByJournal[(int) $row['id']] : array();
            ?>
            <tr>
              <td class="text-center"><?php echo e(date('M d, Y', strtotime($row['journal_date']))); ?></td>
              <td><?php echo e($row['code']); ?></td>
              <td class="p-0">
                <div class="d-flex w-100">
                  <div class="col-6 border py-1 px-2 font-weight-bold"><?php echo e($row['description']); ?></div>
                  <div class="col-3 border py-1 px-2"></div>
                  <div class="col-3 border py-1 px-2"></div>
                </div>
                <?php foreach ($jItems as $it):
                  if ((int) $it['group_type'] === 1) {
                      $totalDebit += (float) $it['amount'];
                  } else {
                      $totalCredit += (float) $it['amount'];
                  }
                ?>
                <div class="d-flex w-100">
                  <div class="col-6 border py-1 px-2"><span class="pl-4"><?php echo e($it['account']); ?></span></div>
                  <div class="col-3 border py-1 px-2 text-right"><?php echo (int) $it['group_type'] === 1 ? e(format_num($it['amount'])) : ''; ?></div>
                  <div class="col-3 border py-1 px-2 text-right"><?php echo (int) $it['group_type'] === 2 ? e(format_num($it['amount'])) : ''; ?></div>
                </div>
                <?php endforeach; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2" class="text-center"></th>
            <th class="text-right p-0">
              <div class="d-flex w-100">
                <div class="col-6 border text-center py-1 px-2">Total</div>
                <div class="col-3 border text-right py-1 px-2"><?php echo e(format_num($totalDebit)); ?></div>
                <div class="col-3 border text-right py-1 px-2"><?php echo e(format_num($totalCredit)); ?></div>
              </div>
            </th>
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
      location.href = './?page=reports/trial_balance&' + $(this).serialize();
    });
    $('#print').click(function(){
      start_loader();
      var _h = $('head').clone();
      var _p = $('#outprint').clone();
      var el = $('<div>');
      _h.find('title').text('Trial Balance - Print View');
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

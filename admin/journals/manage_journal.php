<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_auth_page();

$journal = null;
$existingItems = array();
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $reqId = (int) $_GET['id'];
    $journal = $conn->fetchOne('SELECT * FROM journal_entries WHERE id = ? LIMIT 1', array($reqId));
    if (!$journal) {
        echo '<div class="alert alert-warning mb-0">Journal entry not found.</div>';
        exit;
    }
    if (!is_admin_user() && (int) $journal['user_id'] !== current_user_id()) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0">Access denied. You can only edit your own journal entries.</div>';
        exit;
    }
    $existingItems = $conn->fetchAll(
        'SELECT j.*, a.name AS account, g.name AS group_name, g.type FROM journal_items j INNER JOIN account_list a ON j.account_id = a.id INNER JOIN group_list g ON j.group_id = g.id WHERE j.journal_id = ? ORDER BY j.id ASC',
        array($reqId)
    );
}

$accounts = $conn->fetchAll('SELECT id, name FROM account_list WHERE delete_flag = 0 AND status = 1 ORDER BY name ASC');
$groups = $conn->fetchAll('SELECT id, name, type FROM group_list WHERE delete_flag = 0 AND status = 1 ORDER BY name ASC');

$accountMap = array();
foreach ($accounts as $a) {
    $accountMap[(int) $a['id']] = array('id' => (int) $a['id'], 'name' => $a['name']);
}
$groupMap = array();
foreach ($groups as $g) {
    $groupMap[(int) $g['id']] = array('id' => (int) $g['id'], 'name' => $g['name'], 'type' => (int) $g['type']);
}
?>
<div class="container-fluid">
  <form action="" id="journal-form">
    <input type="hidden" name="id" value="<?php echo $journal ? (int) $journal['id'] : ''; ?>">
    <div class="row">
      <div class="col-md-6 form-group">
        <label for="journal_date" class="control-label">Entry Date</label>
        <input type="date" id="journal_date" name="journal_date" class="form-control form-control-sm form-control-border rounded-0" value="<?php echo e($journal ? $journal['journal_date'] : date('Y-m-d')); ?>" required>
      </div>
    </div>
    <div class="row">
      <div class="col-md-12 form-group">
        <label for="description" class="control-label">Entry Description</label>
        <textarea rows="2" id="description" name="description" class="form-control form-control-sm rounded-0" required><?php echo e($journal ? $journal['description'] : ''); ?></textarea>
      </div>
    </div>
    <div class="row">
      <div class="form-group col-md-6">
        <label for="account_id" class="control-label">Account</label>
        <select id="account_id" class="form-control form-control-sm form-control-border select2">
          <option value="" disabled selected></option>
          <?php foreach ($accounts as $a): ?>
            <option value="<?php echo (int) $a['id']; ?>"><?php echo e($a['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group col-md-6">
        <label for="group_id" class="control-label">Account Group</label>
        <select id="group_id" class="form-control form-control-sm form-control-border select2">
          <option value="" disabled selected></option>
          <?php foreach ($groups as $g): ?>
            <option value="<?php echo (int) $g['id']; ?>"><?php echo e($g['name']); ?> (<?php echo (int) $g['type'] === 1 ? 'Debit' : 'Credit'; ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="row align-items-end">
      <div class="form-group col-md-6">
        <label for="amount" class="control-label">Amount</label>
        <input type="number" step="0.01" min="0.01" id="amount" class="form-control form-control-sm form-control-border text-right" placeholder="0.00">
      </div>
      <div class="form-group col-md-6">
        <button class="btn btn-default bg-gradient-navy btn-flat btn-sm" id="add_to_list" type="button"><i class="fa fa-plus"></i> Add Account</button>
      </div>
    </div>
    <table id="account_list" class="table table-striped table-bordered">
      <colgroup>
        <col width="6%">
        <col width="34%">
        <col width="20%">
        <col width="20%">
        <col width="20%">
      </colgroup>
      <thead>
        <tr class="bg-gradient-primary text-light">
          <th class="text-center"></th>
          <th class="text-center">Account</th>
          <th class="text-center">Group</th>
          <th class="text-center">Debit</th>
          <th class="text-center">Credit</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($existingItems as $row): ?>
          <tr>
            <td class="text-center">
              <button class="btn btn-sm btn-outline btn-danger btn-flat delete-row" type="button"><i class="fa fa-times"></i></button>
            </td>
            <td>
              <input type="hidden" name="account_id[]" value="<?php echo (int) $row['account_id']; ?>">
              <input type="hidden" name="group_id[]" value="<?php echo (int) $row['group_id']; ?>">
              <input type="hidden" name="amount[]" value="<?php echo e($row['amount']); ?>">
              <span class="account"><?php echo e($row['account']); ?></span>
            </td>
            <td class="group"><?php echo e($row['group_name']); ?></td>
            <td class="debit_amount text-right"><?php echo (int) $row['type'] === 1 ? e(format_num($row['amount'])) : ''; ?></td>
            <td class="credit_amount text-right"><?php echo (int) $row['type'] === 2 ? e(format_num($row['amount'])) : ''; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="bg-gradient-secondary text-light">
          <th colspan="3" class="text-center">Total</th>
          <th class="text-right total_debit">0.00</th>
          <th class="text-right total_credit">0.00</th>
        </tr>
        <tr>
          <th colspan="3" class="text-right">Difference (Debit - Credit)</th>
          <th colspan="2" class="text-center total-balance">0.00</th>
        </tr>
      </tfoot>
    </table>
  </form>
</div>
<noscript id="item-clone">
  <tr>
    <td class="text-center">
      <button class="btn btn-sm btn-outline btn-danger btn-flat delete-row" type="button"><i class="fa fa-times"></i></button>
    </td>
    <td>
      <input type="hidden" name="account_id[]" value="">
      <input type="hidden" name="group_id[]" value="">
      <input type="hidden" name="amount[]" value="">
      <span class="account"></span>
    </td>
    <td class="group"></td>
    <td class="debit_amount text-right"></td>
    <td class="credit_amount text-right"></td>
  </tr>
</noscript>
<script>
  var accountDataMap = <?php echo json_for_js($accountMap); ?>;
  var groupDataMap = <?php echo json_for_js($groupMap); ?>;

  function formatMoney(num) {
    return parseFloat(num || 0).toLocaleString('en-US', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  function cal_tb(){
    var debit = 0;
    var credit = 0;
    $('#account_list tbody tr').each(function(){
      var dTxt = $(this).find('.debit_amount').text().replace(/,/gi, '').trim();
      var cTxt = $(this).find('.credit_amount').text().replace(/,/gi, '').trim();
      if (dTxt !== '') debit += parseFloat(dTxt) || 0;
      if (cTxt !== '') credit += parseFloat(cTxt) || 0;
    });
    var diff = debit - credit;
    $('#account_list .total_debit').text(formatMoney(debit));
    $('#account_list .total_credit').text(formatMoney(credit));
    $('#account_list .total-balance').text(formatMoney(Math.abs(diff) < 0.005 ? 0 : diff));
    return diff;
  }

  $(function(){
    cal_tb();
    $('#account_list th,#account_list td').addClass('align-middle px-2 py-1');
    $('#account_list').on('click', '.delete-row', function(){
      $(this).closest('tr').remove();
      cal_tb();
    });

    function initSelect2() {
      $('#uni_modal .select2').select2({
        placeholder: 'Please select here',
        width: '100%',
        dropdownParent: $('#uni_modal')
      });
    }
    $('#uni_modal').off('shown.bs.modal.journalSelect2').on('shown.bs.modal.journalSelect2', initSelect2);
    initSelect2();

    $('#add_to_list').click(function(){
      $('.pop-msg').remove();
      var account_id = $('#account_id').val();
      var group_id = $('#group_id').val();
      var amount = parseFloat($('#amount').val());

      if (!account_id || !group_id || isNaN(amount) || amount <= 0) {
        var warn = $('<div>').addClass('pop-msg alert alert-warning').text('Please select an Account, an Account Group, and enter an amount greater than 0.');
        $('#journal-form').prepend(warn);
        return;
      }

      var account_data = accountDataMap[account_id] || {};
      var group_data = groupDataMap[group_id] || {};
      var tr = $($('noscript#item-clone').html()).clone();
      tr.find('input[name="account_id[]"]').val(account_id);
      tr.find('input[name="group_id[]"]').val(group_id);
      tr.find('input[name="amount[]"]').val(amount.toFixed(2));
      tr.find('.account').text(account_data.name || 'N/A');
      tr.find('.group').text(group_data.name || 'N/A');
      if (parseInt(group_data.type, 10) === 1) {
        tr.find('.debit_amount').text(formatMoney(amount));
      } else {
        tr.find('.credit_amount').text(formatMoney(amount));
      }
      $('#account_list tbody').append(tr);
      cal_tb();
      $('#account_id').val('').trigger('change');
      $('#group_id').val('').trigger('change');
      $('#amount').val('');
    });

    $('#uni_modal #journal-form').submit(function(e){
      e.preventDefault();
      var _this = $(this);
      $('.pop-msg').remove();
      var el = $('<div>').addClass('pop-msg alert').hide();

      if ($('#account_list tbody tr').length <= 0) {
        el.addClass('alert-danger').text('Account table is empty. Add at least two balanced rows.');
        _this.prepend(el);
        el.show('slow');
        $('#uni_modal').scrollTop(0);
        return false;
      }
      var diff = cal_tb();
      if (Math.abs(diff) > 0.005) {
        el.addClass('alert-danger').text('Trial Balance is not equal. Total Debit must equal Total Credit.');
        _this.prepend(el);
        el.show('slow');
        $('#uni_modal').scrollTop(0);
        return false;
      }

      start_loader();
      $.ajax({
        url: _base_url_ + 'classes/Master.php?f=save_journal',
        data: new FormData(this),
        cache: false,
        contentType: false,
        processData: false,
        method: 'POST',
        dataType: 'json',
        error: function(err){
          console.log(err);
          alert_toast('An error occurred.', 'error');
          end_loader();
        },
        success: function(resp){
          if (resp.status === 'success') {
            location.reload();
          } else {
            el.addClass('alert-danger').text(resp.msg || 'An error occurred due to unknown reason.');
            _this.prepend(el);
            el.show('slow');
            $('html,body,.modal').animate({ scrollTop: 0 }, 'fast');
            end_loader();
          }
        }
      });
    });
  });
</script>

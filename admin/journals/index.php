<?php require_auth_page(); ?>
<style>
  th.p-0, td.p-0{
    padding: 0 !important;
  }
</style>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">Journal Entries</h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-flat btn-sm" id="create_new" type="button"><i class="fa fa-pen-square"></i> Add New Journal Entry</button>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-hover table-striped table-bordered">
        <colgroup>
          <col width="14%">
          <col width="14%">
          <col width="48%">
          <col width="13%">
          <col width="11%">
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
            <th>Encoded By</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
            if (is_admin_user()) {
                $journals = $conn->fetchAll(
                    'SELECT j.*, u.username AS encoded_by FROM journal_entries j LEFT JOIN users u ON u.id = j.user_id ORDER BY j.journal_date ASC, j.id ASC'
                );
                $allItems = $conn->fetchAll(
                    'SELECT ji.*, a.name AS account, g.type AS group_type FROM journal_items ji INNER JOIN account_list a ON ji.account_id = a.id INNER JOIN group_list g ON ji.group_id = g.id ORDER BY ji.id ASC'
                );
            } else {
                $uid = current_user_id();
                $journals = $conn->fetchAll(
                    'SELECT j.*, u.username AS encoded_by FROM journal_entries j LEFT JOIN users u ON u.id = j.user_id WHERE j.user_id = ? ORDER BY j.journal_date ASC, j.id ASC',
                    array($uid)
                );
                $allItems = $conn->fetchAll(
                    'SELECT ji.*, a.name AS account, g.type AS group_type FROM journal_items ji INNER JOIN journal_entries j ON j.id = ji.journal_id INNER JOIN account_list a ON ji.account_id = a.id INNER JOIN group_list g ON ji.group_id = g.id WHERE j.user_id = ? ORDER BY ji.id ASC',
                    array($uid)
                );
            }

            $itemsByJournal = array();
            foreach ($allItems as $item) {
                $itemsByJournal[(int) $item['journal_id']][] = $item;
            }

            foreach ($journals as $row):
                $jid = (int) $row['id'];
                $jItems = isset($itemsByJournal[$jid]) ? $itemsByJournal[$jid] : array();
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
              <?php foreach ($jItems as $it): ?>
              <div class="d-flex w-100">
                <div class="col-6 border py-1 px-2"><span class="pl-3"><?php echo e($it['account']); ?></span></div>
                <div class="col-3 border py-1 px-2 text-right"><?php echo (int) $it['group_type'] === 1 ? e(format_num($it['amount'])) : ''; ?></div>
                <div class="col-3 border py-1 px-2 text-right"><?php echo (int) $it['group_type'] === 2 ? e(format_num($it['amount'])) : ''; ?></div>
              </div>
              <?php endforeach; ?>
            </td>
            <td><?php echo e(!empty($row['encoded_by']) ? $row['encoded_by'] : 'N/A'); ?></td>
            <td class="text-center">
              <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                Action
                <span class="sr-only">Toggle Dropdown</span>
              </button>
              <div class="dropdown-menu" role="menu">
                <a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?php echo $jid; ?>"><span class="fa fa-eye text-dark"></span> View</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item edit_data" href="javascript:void(0)" data-id="<?php echo $jid; ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo $jid; ?>" data-code="<?php echo e($row['code']); ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
  $(document).ready(function(){
    $('#create_new').click(function(){
      uni_modal('Add New Journal Entry', 'journals/manage_journal.php', 'mid-large');
    });
    $(document).on('click', '.view_data', function(){
      uni_modal('Journal Entry Details', 'journals/view_details.php?id=' + encodeURIComponent($(this).attr('data-id')), 'mid-large');
    });
    $(document).on('click', '.edit_data', function(){
      uni_modal('Edit Journal Entry', 'journals/manage_journal.php?id=' + encodeURIComponent($(this).attr('data-id')), 'mid-large');
    });
    $(document).on('click', '.delete_data', function(){
      var safeCode = $('<div>').text($(this).attr('data-code')).html();
      _conf("Are you sure to delete Journal Entry '<b>" + safeCode + "</b>' permanently?", 'delete_journal', [$(this).attr('data-id')]);
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: [2, 4] }
      ]
    });
  });

  function delete_journal($id){
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_journal',
      method: 'POST',
      data: { id: $id },
      dataType: 'json',
      error: function(err){
        console.log(err);
        alert_toast('An error occurred.', 'error');
        end_loader();
      },
      success: function(resp){
        if (typeof resp === 'object' && resp.status === 'success') {
          location.reload();
        } else {
          alert_toast((resp && resp.msg) ? resp.msg : 'An error occurred.', 'error');
          end_loader();
        }
      }
    });
  }
</script>

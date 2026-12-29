<?php require_admin_page(); ?>
<style>
  .img-thumb-path{
    width: 100px;
    height: 80px;
    object-fit: scale-down;
    object-position: center center;
  }
</style>
<div class="card card-outline card-primary rounded-0 shadow">
  <div class="card-header">
    <h3 class="card-title">List of Accounts</h3>
    <div class="card-tools">
      <a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Add New</a>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-bordered table-hover table-striped">
        <colgroup>
          <col width="5%">
          <col width="20%">
          <col width="20%">
          <col width="25%">
          <col width="15%">
          <col width="15%">
        </colgroup>
        <thead>
          <tr class="bg-gradient-primary text-light">
            <th>#</th>
            <th>Date Created</th>
            <th>Account</th>
            <th>Description</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $i = 1;
            $rows = $conn->fetchAll('SELECT * FROM account_list WHERE delete_flag = 0 ORDER BY name ASC');
            foreach ($rows as $row):
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></td>
              <td><?php echo e($row['name']); ?></td>
              <td><p class="m-0 truncate-1"><?php echo e($row['description']); ?></p></td>
              <td class="text-center">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-primary bg-gradient-primary px-3 rounded-pill">Active</span>
                <?php else: ?>
                  <span class="badge badge-danger bg-gradient-danger px-3 rounded-pill">Inactive</span>
                <?php endif; ?>
              </td>
              <td align="center">
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action
                  <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu" role="menu">
                  <a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-eye text-dark"></span> View</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item edit_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['name']); ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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
      uni_modal('Add New Account', 'accounts/manage_account.php', 'mid-large');
    });
    $(document).on('click', '.edit_data', function(){
      uni_modal('Update Account Details', 'accounts/manage_account.php?id=' + encodeURIComponent($(this).attr('data-id')), 'mid-large');
    });
    $(document).on('click', '.delete_data', function(){
      var safeName = $('<div>').text($(this).attr('data-name')).html();
      _conf("Are you sure to delete '<b>" + safeName + "</b>' from Accounts List?", 'delete_account', [$(this).attr('data-id')]);
    });
    $(document).on('click', '.view_data', function(){
      uni_modal('Account Details', 'accounts/view_account.php?id=' + encodeURIComponent($(this).attr('data-id')), 'mid-large');
    });
    $('.table td, .table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: 5 }
      ]
    });
  });

  function delete_account($id){
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_account',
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

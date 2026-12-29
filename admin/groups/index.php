<?php require_admin_page(); ?>
<div class="card card-outline card-primary rounded-0 shadow">
  <div class="card-header">
    <h3 class="card-title">List of Account Groups</h3>
    <div class="card-tools">
      <a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Add New</a>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-bordered table-hover table-striped">
        <colgroup>
          <col width="5%">
          <col width="18%">
          <col width="18%">
          <col width="27%">
          <col width="10%">
          <col width="12%">
          <col width="10%">
        </colgroup>
        <thead>
          <tr class="bg-gradient-primary text-light">
            <th>#</th>
            <th>Date Created</th>
            <th>Name</th>
            <th>Description</th>
            <th>Type</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $i = 1;
            $rows = $conn->fetchAll('SELECT * FROM group_list WHERE delete_flag = 0 ORDER BY name ASC');
            foreach ($rows as $row):
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></td>
              <td><?php echo e($row['name']); ?></td>
              <td><p class="m-0 truncate-1"><?php echo e($row['description']); ?></p></td>
              <td class="text-center"><?php echo (int) $row['type'] === 1 ? 'Debit' : 'Credit'; ?></td>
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
      uni_modal("Add New Account's Group", 'groups/manage_group.php');
    });
    $(document).on('click', '.edit_data', function(){
      uni_modal("Update Account's Group Details", 'groups/manage_group.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
    $(document).on('click', '.delete_data', function(){
      var safeName = $('<div>').text($(this).attr('data-name')).html();
      _conf("Are you sure to delete '<b>" + safeName + "</b>' from Account Groups List?", 'delete_group', [$(this).attr('data-id')]);
    });
    $(document).on('click', '.view_data', function(){
      uni_modal("Account's Group Details", 'groups/view_group.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
    $('.table td, .table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: 6 }
      ]
    });
  });

  function delete_group($id){
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_group',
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

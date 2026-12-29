<?php require_admin_page(); ?>
<style>
  .img-avatar{
    width: 45px;
    height: 45px;
    object-fit: cover;
    object-position: center center;
    border-radius: 100%;
  }
</style>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">List of System Users</h3>
    <div class="card-tools">
      <a href="?page=user/manage_user" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Create New</a>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-hover table-striped table-bordered">
        <thead>
          <tr class="bg-primary text-light">
            <th>#</th>
            <th>Avatar</th>
            <th>Name</th>
            <th>Username</th>
            <th>User Type</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $i = 1;
            $rows = $conn->fetchAll(
                "SELECT id, firstname, lastname, username, avatar, type, status FROM users WHERE id != 1 ORDER BY firstname ASC, lastname ASC"
            );
            foreach ($rows as $row):
              $fullname = trim($row['firstname'] . ' ' . $row['lastname']);
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td class="text-center"><img src="<?php echo e(validate_image($row['avatar'])); ?>" class="img-avatar img-thumbnail p-0 border-2" alt="user_avatar"></td>
              <td><?php echo e(ucwords($fullname)); ?></td>
              <td><p class="m-0 truncate-1"><?php echo e($row['username']); ?></p></td>
              <td><p class="m-0"><?php echo (int) $row['type'] === 1 ? 'Administrator' : 'Staff'; ?></p></td>
              <td class="text-center">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-success px-3 rounded-pill">Verified</span>
                <?php else: ?>
                  <span class="badge badge-warning px-3 rounded-pill">Pending</span>
                <?php endif; ?>
              </td>
              <td align="center">
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action
                  <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu" role="menu">
                  <a class="dropdown-item" href="?page=user/manage_user&id=<?php echo (int) $row['id']; ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                  <div class="dropdown-divider"></div>
                  <?php if ((int) $row['status'] !== 1): ?>
                    <a class="dropdown-item verify_user" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['username']); ?>"><span class="fa fa-check text-success"></span> Verify</a>
                    <div class="dropdown-divider"></div>
                  <?php endif; ?>
                  <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['username']); ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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
    $(document).on('click', '.delete_data', function(){
      var safeName = $('<div>').text($(this).attr('data-name')).html();
      _conf("Are you sure to delete user '<b>" + safeName + "</b>' permanently?", 'delete_user', [$(this).attr('data-id')]);
    });
    $(document).on('click', '.verify_user', function(){
      var safeName = $('<div>').text($(this).attr('data-name')).html();
      _conf("Are you sure to verify '<b>" + safeName + "</b>'?", 'verify_user', [$(this).attr('data-id')]);
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: [1, 6] }
      ]
    });
  });

  function delete_user($id){
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Users.php?f=delete',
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

  function verify_user($id){
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Users.php?f=verify_user',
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

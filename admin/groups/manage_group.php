<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_admin_page();

$group = null;
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $group = $conn->fetchOne('SELECT * FROM group_list WHERE id = ? AND delete_flag = 0 LIMIT 1', array((int) $_GET['id']));
}
$id = $group ? (int) $group['id'] : 0;
$name = $group ? $group['name'] : '';
$description = $group ? $group['description'] : '';
$type = $group ? (int) $group['type'] : 1;
$status = $group ? (int) $group['status'] : 1;
?>
<div class="container-fluid">
  <form action="" id="group-form">
    <input type="hidden" name="id" value="<?php echo $id > 0 ? $id : ''; ?>">
    <div class="form-group">
      <label for="name" class="control-label">Name</label>
      <input type="text" name="name" id="name" class="form-control form-control-border" placeholder="Enter Group Name" value="<?php echo e($name); ?>" required>
    </div>
    <div class="form-group">
      <label for="description" class="control-label">Description</label>
      <textarea rows="3" name="description" id="description" class="form-control form-control-sm rounded-0" required><?php echo e($description); ?></textarea>
    </div>
    <div class="form-group">
      <label for="type" class="control-label">Group Type</label>
      <select name="type" id="type" class="form-control form-control-border" required>
        <option value="1" <?php echo $type === 1 ? 'selected' : ''; ?>>Debit</option>
        <option value="2" <?php echo $type === 2 ? 'selected' : ''; ?>>Credit</option>
      </select>
    </div>
    <div class="form-group">
      <label for="status" class="control-label">Status</label>
      <select name="status" id="status" class="form-control form-control-border" required>
        <option value="1" <?php echo $status === 1 ? 'selected' : ''; ?>>Active</option>
        <option value="0" <?php echo $status === 0 ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>
  </form>
</div>
<script>
  $(function(){
    $('#uni_modal #group-form').submit(function(e){
      e.preventDefault();
      var _this = $(this);
      $('.pop-msg').remove();
      var el = $('<div>').addClass('pop-msg alert').hide();
      start_loader();
      $.ajax({
        url: _base_url_ + 'classes/Master.php?f=save_group',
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

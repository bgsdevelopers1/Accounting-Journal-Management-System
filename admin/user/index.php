<?php
require_auth_page();

$meta = $conn->fetchOne('SELECT id, firstname, middlename, lastname, username, avatar, type, status FROM users WHERE id = ? LIMIT 1', array(current_user_id()));
if (!$meta) {
    echo '<div class="alert alert-danger">User profile not found.</div>';
    exit;
}
?>
<div class="card card-outline card-primary">
  <div class="card-body">
    <div class="container-fluid">
      <div id="msg"></div>
      <form action="" id="manage-user">
        <input type="hidden" name="id" value="<?php echo (int) $meta['id']; ?>">
        <div class="form-group">
          <label for="firstname">First Name</label>
          <input type="text" name="firstname" id="firstname" class="form-control" value="<?php echo e($meta['firstname']); ?>" required>
        </div>
        <div class="form-group">
          <label for="lastname">Last Name</label>
          <input type="text" name="lastname" id="lastname" class="form-control" value="<?php echo e($meta['lastname']); ?>" required>
        </div>
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" name="username" id="username" class="form-control" value="<?php echo e($meta['username']); ?>" required autocomplete="off">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" name="password" id="password" class="form-control" value="" minlength="6" autocomplete="new-password">
          <small><i>Leave this blank if you don't want to change the password.</i></small>
        </div>
        <div class="form-group">
          <label for="customFile" class="control-label">Avatar</label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" id="customFile" name="img" accept="image/png,image/jpeg,image/webp" onchange="displayImg(this,$(this))">
            <label class="custom-file-label" for="customFile">Choose file</label>
          </div>
        </div>
        <div class="form-group d-flex justify-content-center">
          <img src="<?php echo e(validate_image($meta['avatar'])); ?>" alt="User Avatar" id="cimg" class="img-fluid img-thumbnail">
        </div>
      </form>
    </div>
  </div>
  <div class="card-footer">
    <div class="col-md-12">
      <div class="row">
        <button class="btn btn-sm btn-primary" form="manage-user">Update</button>
      </div>
    </div>
  </div>
</div>
<style>
  img#cimg{
    height: 15vh;
    width: 15vh;
    object-fit: cover;
    border-radius: 100%;
  }
</style>
<script>
  function displayImg(input, _this) {
    if (input.files && input.files[0]) {
      var reader = new FileReader();
      reader.onload = function (e) {
        $('#cimg').attr('src', e.target.result);
        _this.siblings('.custom-file-label').text(input.files[0].name);
      };
      reader.readAsDataURL(input.files[0]);
    }
  }
  $('#manage-user').submit(function(e){
    e.preventDefault();
    $('#msg').empty();
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Users.php?f=save',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      dataType: 'json',
      error: function(err){
        console.log(err);
        $('#msg').html('<div class="alert alert-danger">An error occurred while saving profile.</div>');
        end_loader();
      },
      success: function(resp){
        if (resp && resp.status == 1) {
          location.reload();
        } else {
          var errText = (resp && resp.msg) ? resp.msg : 'Failed to update profile.';
          $('#msg').html($('<div class="alert alert-danger"></div>').text(errText));
          end_loader();
        }
      }
    });
  });
</script>

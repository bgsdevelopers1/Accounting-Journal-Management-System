function start_loader() {
  if ($('#preloader').length === 0) {
    $('body').append('<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div></div></div>');
  }
}

function end_loader() {
  var $p = $('#preloader');
  if ($p.length) {
    $p.fadeOut('fast', function() {
      $(this).remove();
    });
  }
}

window.alert_toast = function($msg = 'TEST', $bg = 'success', $pos = '') {
  var Toast = Swal.mixin({
    toast: true,
    position: $pos || 'top',
    showConfirmButton: false,
    timer: 3500
  });
  Toast.fire({
    icon: $bg,
    title: $msg
  });
};

$(document).ready(function() {
  // Admin / Staff Login
  $('#login-frm').submit(function(e) {
    e.preventDefault();
    start_loader();
    $('.err_msg').remove();
    var _frm = $(this);
    $.ajax({
      url: _base_url_ + 'classes/Login.php?f=login',
      method: 'POST',
      data: _frm.serialize(),
      dataType: 'json',
      error: function(err) {
        console.log(err);
        _frm.prepend("<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Unable to reach server. Please try again.</div>");
        end_loader();
      },
      success: function(resp) {
        if (resp && resp.status === 'success') {
          location.replace(_base_url_ + 'admin/');
          return;
        }
        var msg = (resp && resp.status === 'notverified')
          ? 'Your Account is not yet verified.'
          : ((resp && resp.msg) ? resp.msg : 'Incorrect username or password');
        var _msg = $('<div class="alert alert-danger text-white err_msg"><i class="fa fa-exclamation-triangle"></i> </div>').append(document.createTextNode(msg));
        _frm.prepend(_msg);
        _frm.find('input').addClass('is-invalid');
        _frm.find('[name="username"]').focus();
        end_loader();
      }
    });
  });

  // System Info
  $('#system-frm').submit(function(e) {
    e.preventDefault();
    start_loader();
    $('.err_msg').remove();
    $.ajax({
      url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      dataType: 'json',
      error: function(err) {
        console.log(err);
        $('#msg').html('<div class="alert alert-danger err_msg">An error occurred while updating settings.</div>');
        end_loader();
      },
      success: function(resp) {
        if (resp && resp.status === 'success') {
          location.reload();
        } else {
          var errText = (resp && resp.msg) ? resp.msg : 'An error occurred.';
          $('#msg').html($('<div class="alert alert-danger err_msg"></div>').text(errText));
          end_loader();
        }
      }
    });
  });
});

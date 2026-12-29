<?php
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/inc/sess_auth.php';

$page = isset($_GET['page']) ? trim((string) $_GET['page'], " \t\n\r\0\x0B/") : 'home';
$allowlist = get_admin_page_allowlist();
$pageConfig = isset($allowlist[$page]) ? $allowlist[$page] : null;
?>
<!DOCTYPE html>
<html lang="en" style="height: auto;">
<?php require_once __DIR__ . '/inc/header.php'; ?>
<body class="sidebar-mini layout-fixed control-sidebar-slide-open layout-navbar-fixed sidebar-mini-md sidebar-mini-xs" style="height: auto;">
  <div class="wrapper">
    <?php require_once __DIR__ . '/inc/topBarNav.php'; ?>
    <?php require_once __DIR__ . '/inc/navigation.php'; ?>
    <?php if ($_settings->chk_flashdata('success')): ?>
      <script>
        $(function(){
          alert_toast(<?php echo json_for_js($_settings->flashdata('success')); ?>, 'success');
        });
      </script>
    <?php endif; ?>
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper pt-3" style="min-height: 567.854px;">
      <!-- Main content -->
      <section class="content">
        <div class="container-fluid">
          <?php
            if ($pageConfig === null) {
                http_response_code(404);
                include __DIR__ . '/404.html';
            } elseif (!empty($pageConfig['admin_only']) && !is_admin_user()) {
                http_response_code(403);
                echo '<div class="alert alert-danger m-3"><i class="fas fa-ban mr-1"></i> Access Denied. Administrator privileges are required to view this page.</div>';
            } else {
                $targetFile = __DIR__ . '/' . $pageConfig['file'];
                if (is_file($targetFile)) {
                    include $targetFile;
                } else {
                    http_response_code(404);
                    include __DIR__ . '/404.html';
                }
            }
          ?>
        </div>
      </section>
      <!-- /.content -->

      <div class="modal fade" id="confirm_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Confirmation</h5>
            </div>
            <div class="modal-body">
              <div id="delete_content"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary btn-flat" id="confirm">Continue</button>
              <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal fade rounded-0" id="uni_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
          <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
              <h5 class="modal-title"></h5>
            </div>
            <div class="modal-body rounded-0"></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary btn-flat" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
              <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Cancel</button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal fade rounded-0" id="uni_modal_right" role="dialog">
        <div class="modal-dialog modal-full-height modal-md rounded-0" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span class="fa fa-arrow-right"></span>
              </button>
            </div>
            <div class="modal-body"></div>
          </div>
        </div>
      </div>

      <div class="modal fade rounded-0" id="viewer_modal" role="dialog">
        <div class="modal-dialog modal-md rounded-0" role="document">
          <div class="modal-content">
            <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
            <img src="" alt="Preview">
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-wrapper -->
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
</body>
</html>

<?php
require_once __DIR__ . '/sess_auth.php';
?>
<head>
  <style>
    :root{
      --base_url:<?php echo e(base_url); ?>;
    }
    #preloader {
      position: fixed;
      inset: 0;
      z-index: 99999;
      background: rgba(255, 255, 255, 0.72);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    #preloader .loader-holder {
      display: inline-block;
      position: relative;
      width: 64px;
      height: 64px;
    }
    #preloader .loader-holder div {
      box-sizing: border-box;
      display: block;
      position: absolute;
      width: 48px;
      height: 48px;
      margin: 8px;
      border: 5px solid #001f3f;
      border-radius: 50%;
      animation: ajms-spin 1.1s cubic-bezier(0.5, 0, 0.5, 1) infinite;
      border-color: #001f3f transparent transparent transparent;
    }
    #preloader .loader-holder div:nth-child(1) { animation-delay: -0.35s; }
    #preloader .loader-holder div:nth-child(2) { animation-delay: -0.22s; }
    #preloader .loader-holder div:nth-child(3) { animation-delay: -0.1s; }
    @keyframes ajms-spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $_settings->info('title') != false ? e($_settings->info('title')) . ' | ' : ''; ?><?php echo e($_settings->info('name')); ?></title>
  <link rel="icon" href="<?php echo e(validate_image($_settings->info('logo'))); ?>" />
  <!-- Font Awesome -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/fontawesome-free/css/all.min.css">
  <!-- Tempusdominus Bootstrap 4 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- DataTables -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  <!-- Select2 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <!-- iCheck -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- JQVMap -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/jqvmap/jqvmap.min.css">
  <!-- fullCalendar -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/fullcalendar/main.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>dist/css/adminlte.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>dist/css/custom.css">
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <!-- Daterange picker -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/daterangepicker/daterangepicker.css">
  <!-- summernote -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/summernote/summernote-bs4.min.css">
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
  <style type="text/css">
    @keyframes chartjs-render-animation{from{opacity:.99}to{opacity:1}}.chartjs-render-monitor{animation:chartjs-render-animation 1ms}.chartjs-size-monitor,.chartjs-size-monitor-expand,.chartjs-size-monitor-shrink{position:absolute;direction:ltr;left:0;top:0;right:0;bottom:0;overflow:hidden;pointer-events:none;visibility:hidden;z-index:-1}.chartjs-size-monitor-expand>div{position:absolute;width:1000000px;height:1000000px;left:0;top:0}.chartjs-size-monitor-shrink>div{position:absolute;width:200%;height:200%;left:0;top:0}
  </style>

  <!-- jQuery -->
  <script src="<?php echo e(base_url); ?>plugins/jquery/jquery.min.js"></script>
  <!-- jQuery UI 1.11.4 -->
  <script src="<?php echo e(base_url); ?>plugins/jquery-ui/jquery-ui.min.js"></script>
  <!-- SweetAlert2 -->
  <script src="<?php echo e(base_url); ?>plugins/sweetalert2/sweetalert2.min.js"></script>
  <!-- Toastr -->
  <script src="<?php echo e(base_url); ?>plugins/toastr/toastr.min.js"></script>
  <script>
    var _base_url_ = <?php echo json_for_js(base_url); ?>;
    // Pure vanilla JS preloader safety fallback so spinner can never stay stuck
    (function () {
      function hidePreloader() {
        var el = document.getElementById('preloader');
        if (el && el.parentNode) {
          el.parentNode.removeChild(el);
        }
      }
      document.addEventListener('DOMContentLoaded', function () {
        setTimeout(hidePreloader, 1200);
      });
      window.addEventListener('load', hidePreloader);
      setTimeout(hidePreloader, 4000);
    })();
  </script>
  <script src="<?php echo e(base_url); ?>dist/js/script.js"></script>
</head>

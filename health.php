<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/includes/D1Client.php';

try {
    $d1 = new D1Client(null, null, null, 10);
    if ($d1->ping()) {
        http_response_code(200);
        echo json_encode(array(
            'status' => 'ok',
            'database' => 'connected',
        ));
        exit;
    }
    http_response_code(503);
    echo json_encode(array(
        'status' => 'error',
        'database' => 'unreachable',
    ));
} catch (Throwable $e) {
    error_log('AJMS health check failed: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(array(
        'status' => 'error',
        'database' => 'disconnected',
    ));
}

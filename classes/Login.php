<?php
require_once dirname(__DIR__) . '/config.php';

class Login extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index()
    {
        http_response_code(403);
        echo '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function login()
    {
        require_post_request();
        header('Content-Type: application/json; charset=utf-8');

        $username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($username === '' || $password === '') {
            return json_encode(array('status' => 'incorrect', 'msg' => 'Username and password are required.'));
        }

        $res = $this->fetchOne('SELECT * FROM users WHERE username = ? LIMIT 1', array($username));
        if (!$res || !isset($res['password']) || !password_verify($password, (string) $res['password'])) {
            return json_encode(array('status' => 'incorrect'));
        }

        if ((int) $res['status'] !== 1) {
            return json_encode(array('status' => 'notverified'));
        }

        // Prevent session fixation
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        foreach ($res as $k => $v) {
            if (!is_numeric($k) && $k !== 'password') {
                $this->settings->set_userdata($k, $v);
            }
        }
        $this->settings->set_userdata('login_type', 1);

        // Record last login timestamp
        $this->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", array((int) $res['id']));

        return json_encode(array('status' => 'success'));
    }

    public function logout()
    {
        $this->settings->sess_des();
        redirect('admin/login.php');
    }
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    $action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
    $auth = new Login();
    switch ($action) {
        case 'login':
            echo $auth->login();
            break;
        case 'logout':
            $auth->logout();
            break;
        default:
            $auth->index();
            break;
    }
}

<?php
if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection()
    {
        return $this->ping();
    }

    public function load_system_info($forceRefresh = false)
    {
        if (!$forceRefresh && isset($_SESSION['system_info']) && is_array($_SESSION['system_info']) && !empty($_SESSION['system_info']['name'])) {
            return;
        }
        $rows = $this->fetchAll('SELECT meta_field, meta_value FROM system_info');
        $info = array();
        foreach ($rows as $row) {
            $info[$row['meta_field']] = $row['meta_value'];
        }
        if (!empty($info)) {
            $_SESSION['system_info'] = $info;
        } elseif (!isset($_SESSION['system_info'])) {
            $_SESSION['system_info'] = array(
                'name' => 'Accounting Journal Management System',
                'short_name' => 'AJMS',
            );
        }
    }

    public function update_system_info()
    {
        $this->load_system_info(true);
        return true;
    }

    public function update_settings_info()
    {
        require_post_request();
        require_admin_json();

        $allowedFields = array('name', 'short_name', 'email', 'contact', 'from_time', 'to_time', 'address');
        $warnings = array();

        foreach ($allowedFields as $field) {
            if (!isset($_POST[$field])) {
                continue;
            }
            $value = trim((string) $_POST[$field]);
            if ($field === 'name' && $value === '') {
                return json_encode(array('status' => 'failed', 'msg' => 'System Name is required.'));
            }
            if ($field === 'short_name' && $value === '') {
                return json_encode(array('status' => 'failed', 'msg' => 'System Short Name is required.'));
            }

            $existing = $this->fetchValue('SELECT id FROM system_info WHERE meta_field = ? LIMIT 1', array($field));
            if ($existing !== null) {
                $ok = $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', array($value, $field));
            } else {
                $ok = $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', array($field, $value));
            }
            if (!$ok) {
                return json_encode(array('status' => 'failed', 'msg' => 'Failed to save system settings.'));
            }
        }

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $fname = 'uploads/logo-' . time() . '.png';
            $dest = base_app . $fname;
            $uploadRes = validate_and_save_image($_FILES['img'], $dest, 200, 200, true);
            if ($uploadRes['ok']) {
                $oldLogo = $this->info('logo');
                $existing = $this->fetchValue('SELECT id FROM system_info WHERE meta_field = ? LIMIT 1', array('logo'));
                if ($existing !== null) {
                    $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', array($fname, 'logo'));
                } else {
                    $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', array('logo', $fname));
                }
                if ($oldLogo && $oldLogo !== $fname && strpos($oldLogo, 'uploads/') === 0 && is_file(base_app . $oldLogo)) {
                    @unlink(base_app . $oldLogo);
                }
            } else {
                $warnings[] = 'Logo: ' . $uploadRes['error'];
            }
        }

        if (isset($_FILES['cover']) && !empty($_FILES['cover']['tmp_name'])) {
            $fname = 'uploads/cover-' . time() . '.png';
            $dest = base_app . $fname;
            $uploadRes = validate_and_save_image($_FILES['cover'], $dest, 1280, 720, false);
            if ($uploadRes['ok']) {
                $oldCover = $this->info('cover');
                $existing = $this->fetchValue('SELECT id FROM system_info WHERE meta_field = ? LIMIT 1', array('cover'));
                if ($existing !== null) {
                    $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', array($fname, 'cover'));
                } else {
                    $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', array('cover', $fname));
                }
                if ($oldCover && $oldCover !== $fname && strpos($oldCover, 'uploads/') === 0 && is_file(base_app . $oldCover)) {
                    @unlink(base_app . $oldCover);
                }
            } else {
                $warnings[] = 'Cover: ' . $uploadRes['error'];
            }
        }

        $this->update_system_info();
        $msg = 'System Info Successfully Updated.';
        if (!empty($warnings)) {
            $msg .= ' Note: ' . implode(' ', $warnings);
        }
        $this->set_flashdata('success', $msg);
        return json_encode(array('status' => 'success', 'msg' => $msg));
    }

    public function set_userdata($field = '', $value = '')
    {
        if (!empty($field) && $field !== 'password') {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '')
    {
        if (!empty($field)) {
            return isset($_SESSION['userdata'][$field]) ? $_SESSION['userdata'][$field] : null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = '')
    {
        if (!empty($flash) && !empty($value)) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata($flash = '')
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '')
    {
        if (!empty($flash) && isset($_SESSION['flashdata'][$flash])) {
            $tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $tmp;
        }
        return false;
    }

    public function sess_des()
    {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        return true;
    }

    public function info($field = '')
    {
        if (!empty($field) && isset($_SESSION['system_info'][$field])) {
            return $_SESSION['system_info'][$field];
        }
        return false;
    }

    public function set_info($field = '', $value = '')
    {
        if (!empty($field)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
    switch ($action) {
        case 'update_settings':
            echo $_settings->update_settings_info();
            break;
        default:
            http_response_code(404);
            echo json_encode(array('status' => 'failed', 'msg' => 'Unknown action.'));
            break;
    }
}

<?php
require_once dirname(__DIR__) . '/config.php';

class Users extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users()
    {
        require_post_request();
        require_auth_json();

        $currentId = current_user_id();
        $isAdmin = is_admin_user();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $firstname = isset($_POST['firstname']) ? trim((string) $_POST['firstname']) : '';
        $middlename = isset($_POST['middlename']) ? trim((string) $_POST['middlename']) : null;
        $lastname = isset($_POST['lastname']) ? trim((string) $_POST['lastname']) : '';
        $username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        // Authorization: non-admins can ONLY update their own profile
        if (!$isAdmin) {
            if ($id !== $currentId) {
                http_response_code(403);
                return json_encode(array('status' => 403, 'msg' => 'Access denied. You can only edit your own profile.'));
            }
        }

        if ($firstname === '' || $lastname === '' || $username === '') {
            return json_encode(array('status' => 2, 'msg' => 'First name, last name, and username are required.'));
        }
        if ($id === 0 && strlen($password) < 6) {
            return json_encode(array('status' => 2, 'msg' => 'Password must be at least 6 characters.'));
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            return json_encode(array('status' => 2, 'msg' => 'New password must be at least 6 characters.'));
        }

        // Check username uniqueness
        if ($id > 0) {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(?) AND id != ?',
                array($username, $id),
                0
            );
        } else {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(?)',
                array($username),
                0
            );
        }
        if ((int) $dup > 0) {
            return json_encode(array('status' => 3, 'msg' => 'Username already exists.'));
        }

        // Optional old password check
        if ($id > 0 && isset($_POST['oldpassword']) && $_POST['oldpassword'] !== '') {
            $currentHash = $this->fetchValue('SELECT password FROM users WHERE id = ? LIMIT 1', array($id), '');
            if (!password_verify((string) $_POST['oldpassword'], (string) $currentHash)) {
                return json_encode(array('status' => 4, 'msg' => 'Old password is incorrect.'));
            }
        }

        // Role & status: only admins may set/change them
        $type = 2;
        $status = 1;
        if ($isAdmin) {
            $type = isset($_POST['type']) ? (int) $_POST['type'] : ($id === $currentId ? (int) $this->settings->userdata('type') : 2);
            if (!in_array($type, array(1, 2), true)) {
                $type = 2;
            }
            $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;
            if (!in_array($status, array(0, 1), true)) {
                $status = 1;
            }
        }

        if ($id === 0) {
            if (!$isAdmin) {
                http_response_code(403);
                return json_encode(array('status' => 403, 'msg' => 'Only administrators can create new users.'));
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ok = $this->execute(
                'INSERT INTO users (firstname, middlename, lastname, username, password, type, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
                array($firstname, $middlename, $lastname, $username, $hash, $type, $status)
            );
            if (!$ok || $this->insert_id <= 0) {
                return json_encode(array('status' => 2, 'msg' => 'Failed to create user.'));
            }
            $id = $this->insert_id;
            $msg = 'User Details successfully saved.';
        } else {
            $existing = $this->fetchOne('SELECT id, type, status FROM users WHERE id = ? LIMIT 1', array($id));
            if (!$existing) {
                return json_encode(array('status' => 2, 'msg' => 'User not found.'));
            }
            if (!$isAdmin) {
                $type = (int) $existing['type'];
                $status = (int) $existing['status'];
            }

            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ok = $this->execute(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    array($firstname, $middlename, $lastname, $username, $hash, $type, $status, $id)
                );
            } else {
                $ok = $this->execute(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    array($firstname, $middlename, $lastname, $username, $type, $status, $id)
                );
            }

            if (!$ok) {
                return json_encode(array('status' => 2, 'msg' => 'Failed to update user details.'));
            }

            if ($id === $currentId) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('middlename', $middlename);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                $this->settings->set_userdata('type', $type);
            }
            $msg = 'User Details successfully updated.';
        }

        // Optional avatar upload
        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $fname = 'uploads/avatar-' . $id . '.png';
            $dest = base_app . $fname;
            $uploadRes = validate_and_save_image($_FILES['img'], $dest, 200, 200, true);
            if ($uploadRes['ok']) {
                $avatarVal = $fname . '?v=' . time();
                $this->execute('UPDATE users SET avatar = ? WHERE id = ?', array($avatarVal, $id));
                if ($id === $currentId) {
                    $this->settings->set_userdata('avatar', $avatarVal);
                }
            } else {
                $msg .= ' Note: ' . $uploadRes['error'];
            }
        }

        $this->settings->set_flashdata('success', $msg);
        return json_encode(array('status' => 1, 'msg' => $msg));
    }

    public function delete_users()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid user ID.'));
        }
        if ($id === 1 || $id === current_user_id()) {
            return json_encode(array('status' => 'failed', 'msg' => 'Cannot delete the primary or currently signed-in administrator account.'));
        }

        $row = $this->fetchOne('SELECT avatar FROM users WHERE id = ? LIMIT 1', array($id));
        if (!$row) {
            return json_encode(array('status' => 'failed', 'msg' => 'User not found.'));
        }

        $ok = $this->execute('DELETE FROM users WHERE id = ?', array($id));
        if ($ok) {
            if (!empty($row['avatar'])) {
                $avatarPath = explode('?', (string) $row['avatar'])[0];
                if (strpos($avatarPath, 'uploads/') === 0 && is_file(base_app . $avatarPath)) {
                    @unlink(base_app . $avatarPath);
                }
            }
            $this->settings->set_flashdata('success', 'User Details successfully deleted.');
            return json_encode(array('status' => 'success'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to delete user.'));
    }

    public function verify_user()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid user ID.'));
        }

        $ok = $this->execute("UPDATE users SET status = 1, date_updated = datetime('now') WHERE id = ?", array($id));
        if ($ok) {
            $this->settings->set_flashdata('success', 'User account has been verified successfully.');
            return json_encode(array('status' => 'success'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to verify user.'));
    }
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Content-Type: application/json; charset=utf-8');
    $users = new Users();
    $action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
    switch ($action) {
        case 'save':
            echo $users->save_users();
            break;
        case 'delete':
            echo $users->delete_users();
            break;
        case 'verify_user':
            echo $users->verify_user();
            break;
        default:
            http_response_code(404);
            echo json_encode(array('status' => 'failed', 'msg' => 'Unknown action.'));
            break;
    }
}

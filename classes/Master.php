<?php
require_once dirname(__DIR__) . '/config.php';

class Master extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_group()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
        $description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
        $type = isset($_POST['type']) ? (int) $_POST['type'] : 0;
        $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;

        if ($name === '' || $description === '') {
            return json_encode(array('status' => 'failed', 'msg' => 'Group name and description are required.'));
        }
        if (!in_array($type, array(1, 2), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid group type selected.'));
        }
        if (!in_array($status, array(0, 1), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid status selected.'));
        }

        if ($id > 0) {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM group_list WHERE LOWER(name) = LOWER(?) AND delete_flag = 0 AND id != ?',
                array($name, $id),
                0
            );
        } else {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM group_list WHERE LOWER(name) = LOWER(?) AND delete_flag = 0',
                array($name),
                0
            );
        }

        if ((int) $dup > 0) {
            return json_encode(array('status' => 'failed', 'msg' => "Account Group Name already exists."));
        }

        if ($id > 0) {
            $save = $this->execute(
                "UPDATE group_list SET name = ?, description = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ? AND delete_flag = 0",
                array($name, $description, $type, $status, $id)
            );
            $msg = "Account Group details have been updated successfully.";
        } else {
            $save = $this->execute(
                'INSERT INTO group_list (name, description, type, status, delete_flag) VALUES (?, ?, ?, ?, 0)',
                array($name, $description, $type, $status)
            );
            $msg = "Account Group has been successfully added.";
        }

        if ($save) {
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'msg' => $msg));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'An error occurred while saving the group.'));
    }

    public function delete_group()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid group ID.'));
        }

        $del = $this->execute(
            "UPDATE group_list SET delete_flag = 1, status = 0, date_updated = datetime('now') WHERE id = ?",
            array($id)
        );
        if ($del) {
            $this->settings->set_flashdata('success', "Account Group has been deleted successfully.");
            return json_encode(array('status' => 'success'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to delete group.'));
    }

    public function save_account()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
        $description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
        $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;

        if ($name === '' || $description === '') {
            return json_encode(array('status' => 'failed', 'msg' => 'Account name and description are required.'));
        }
        if (!in_array($status, array(0, 1), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid status selected.'));
        }

        if ($id > 0) {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM account_list WHERE LOWER(name) = LOWER(?) AND delete_flag = 0 AND id != ?',
                array($name, $id),
                0
            );
        } else {
            $dup = $this->fetchValue(
                'SELECT COUNT(*) FROM account_list WHERE LOWER(name) = LOWER(?) AND delete_flag = 0',
                array($name),
                0
            );
        }

        if ((int) $dup > 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Account Name already exists.'));
        }

        if ($id > 0) {
            $save = $this->execute(
                "UPDATE account_list SET name = ?, description = ?, status = ?, date_updated = datetime('now') WHERE id = ? AND delete_flag = 0",
                array($name, $description, $status, $id)
            );
            $msg = 'Account has been updated successfully.';
        } else {
            $save = $this->execute(
                'INSERT INTO account_list (name, description, status, delete_flag) VALUES (?, ?, ?, 0)',
                array($name, $description, $status)
            );
            $msg = 'Account has been successfully added.';
        }

        if ($save) {
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'msg' => $msg));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'An error occurred while saving the account.'));
    }

    public function delete_account()
    {
        require_post_request();
        require_admin_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid account ID.'));
        }

        $del = $this->execute(
            "UPDATE account_list SET delete_flag = 1, status = 0, date_updated = datetime('now') WHERE id = ?",
            array($id)
        );
        if ($del) {
            $this->settings->set_flashdata('success', 'Account has been deleted successfully.');
            return json_encode(array('status' => 'success'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to delete account.'));
    }

    public function save_journal()
    {
        require_post_request();
        require_auth_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $journalDate = isset($_POST['journal_date']) ? trim((string) $_POST['journal_date']) : '';
        $description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
        $accountIds = isset($_POST['account_id']) && is_array($_POST['account_id']) ? $_POST['account_id'] : array();
        $groupIds = isset($_POST['group_id']) && is_array($_POST['group_id']) ? $_POST['group_id'] : array();
        $amounts = isset($_POST['amount']) && is_array($_POST['amount']) ? $_POST['amount'] : array();

        if (!is_valid_date($journalDate)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Please enter a valid entry date (YYYY-MM-DD).'));
        }
        if ($description === '') {
            return json_encode(array('status' => 'failed', 'msg' => 'Entry description is required.'));
        }
        if (empty($accountIds) || count($accountIds) !== count($groupIds) || count($accountIds) !== count($amounts)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Please add at least one valid journal item.'));
        }

        // Load active accounts and groups (for debit/credit validation)
        $validAccounts = array();
        foreach ($this->fetchAll('SELECT id FROM account_list WHERE delete_flag = 0') as $row) {
            $validAccounts[(int) $row['id']] = true;
        }
        $groupTypes = array();
        foreach ($this->fetchAll('SELECT id, type FROM group_list WHERE delete_flag = 0') as $row) {
            $groupTypes[(int) $row['id']] = (int) $row['type'];
        }

        $items = array();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($accountIds as $k => $accIdRaw) {
            $accId = (int) $accIdRaw;
            $grpId = (int) $groupIds[$k];
            $amtRaw = $amounts[$k];
            if (!is_numeric($amtRaw)) {
                return json_encode(array('status' => 'failed', 'msg' => 'All journal amounts must be numeric.'));
            }
            $amt = (float) $amtRaw;
            if (!is_finite($amt) || $amt <= 0) {
                return json_encode(array('status' => 'failed', 'msg' => 'All journal amounts must be greater than zero.'));
            }
            if (!isset($validAccounts[$accId])) {
                return json_encode(array('status' => 'failed', 'msg' => 'One or more selected accounts are invalid or deleted.'));
            }
            if (!isset($groupTypes[$grpId])) {
                return json_encode(array('status' => 'failed', 'msg' => 'One or more selected account groups are invalid or deleted.'));
            }

            if ($groupTypes[$grpId] === 1) {
                $totalDebit += $amt;
            } else {
                $totalCredit += $amt;
            }
            $items[] = array(
                'account_id' => $accId,
                'group_id' => $grpId,
                'amount' => round($amt, 2),
            );
        }

        if (abs($totalDebit - $totalCredit) > 0.005) {
            return json_encode(array(
                'status' => 'failed',
                'msg' => 'Trial Balance is not equal. Total Debit (' . format_num($totalDebit) . ') must equal Total Credit (' . format_num($totalCredit) . ').',
            ));
        }

        $userId = current_user_id();

        if ($id > 0) {
            $existing = $this->fetchOne('SELECT id, user_id FROM journal_entries WHERE id = ? LIMIT 1', array($id));
            if (!$existing) {
                return json_encode(array('status' => 'failed', 'msg' => 'Journal entry not found.'));
            }
            if (!is_admin_user() && (int) $existing['user_id'] !== $userId) {
                http_response_code(403);
                return json_encode(array('status' => 'failed', 'msg' => 'You are not authorized to edit this journal entry.'));
            }

            $statements = array(
                array(
                    'sql' => "UPDATE journal_entries SET journal_date = ?, description = ?, date_updated = datetime('now') WHERE id = ?",
                    'params' => array($journalDate, $description, $id),
                ),
                array(
                    'sql' => 'DELETE FROM journal_items WHERE journal_id = ?',
                    'params' => array($id),
                ),
            );
            foreach ($items as $item) {
                $statements[] = array(
                    'sql' => 'INSERT INTO journal_items (journal_id, account_id, group_id, amount) VALUES (?, ?, ?, ?)',
                    'params' => array($id, $item['account_id'], $item['group_id'], $item['amount']),
                );
            }

            $batchOk = $this->batch($statements);
            if ($batchOk === false) {
                return json_encode(array('status' => 'failed', 'msg' => 'Journal Entry failed to update.'));
            }

            $msg = 'Journal Entry has been updated successfully.';
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'msg' => $msg, 'id' => $id));
        }

        // Generate unique journal code: YYYYMM-NNNNN
        $prefix = date('Ym', strtotime($journalDate)) . '-';
        $maxRow = $this->fetchValue(
            'SELECT MAX(code) FROM journal_entries WHERE code LIKE ?',
            array($prefix . '%'),
            null
        );
        $nextSeq = 1;
        if ($maxRow && preg_match('/-(\d+)$/', (string) $maxRow, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }
        $code = $prefix . sprintf('%05d', $nextSeq);

        $save = $this->execute(
            'INSERT INTO journal_entries (code, journal_date, description, user_id) VALUES (?, ?, ?, ?)',
            array($code, $journalDate, $description, $userId)
        );
        if (!$save || $this->insert_id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'An error occurred while creating the journal entry.'));
        }

        $jid = $this->insert_id;
        $itemStatements = array();
        foreach ($items as $item) {
            $itemStatements[] = array(
                'sql' => 'INSERT INTO journal_items (journal_id, account_id, group_id, amount) VALUES (?, ?, ?, ?)',
                'params' => array($jid, $item['account_id'], $item['group_id'], $item['amount']),
            );
        }

        $batchOk = $this->batch($itemStatements);
        if ($batchOk === false) {
            $this->execute('DELETE FROM journal_entries WHERE id = ?', array($jid));
            return json_encode(array('status' => 'failed', 'msg' => 'Journal Entry failed to save items.'));
        }

        $msg = 'Journal Entry has been successfully added.';
        $this->settings->set_flashdata('success', $msg);
        return json_encode(array('status' => 'success', 'msg' => $msg, 'id' => $jid, 'code' => $code));
    }

    public function delete_journal()
    {
        require_post_request();
        require_auth_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid journal ID.'));
        }

        $existing = $this->fetchOne('SELECT id, user_id FROM journal_entries WHERE id = ? LIMIT 1', array($id));
        if (!$existing) {
            return json_encode(array('status' => 'failed', 'msg' => 'Journal entry not found.'));
        }
        if (!is_admin_user() && (int) $existing['user_id'] !== current_user_id()) {
            http_response_code(403);
            return json_encode(array('status' => 'failed', 'msg' => 'You are not authorized to delete this journal entry.'));
        }

        // Delete items explicitly as well in case foreign_keys pragma is per-connection
        $batchOk = $this->batch(array(
            array('sql' => 'DELETE FROM journal_items WHERE journal_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM journal_entries WHERE id = ?', 'params' => array($id)),
        ));
        if ($batchOk !== false) {
            $this->settings->set_flashdata('success', 'Journal Entry has been deleted successfully.');
            return json_encode(array('status' => 'success'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to delete journal entry.'));
    }
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Content-Type: application/json; charset=utf-8');
    $master = new Master();
    $action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
    switch ($action) {
        case 'save_group':
            echo $master->save_group();
            break;
        case 'delete_group':
            echo $master->delete_group();
            break;
        case 'save_account':
            echo $master->save_account();
            break;
        case 'delete_account':
            echo $master->delete_account();
            break;
        case 'save_journal':
            echo $master->save_journal();
            break;
        case 'delete_journal':
            echo $master->delete_journal();
            break;
        default:
            http_response_code(404);
            echo json_encode(array('status' => 'failed', 'msg' => 'Unknown action.'));
            break;
    }
}

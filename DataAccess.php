<?php
require_once __DIR__ . '/config.php';

// All times are India time (IST), whatever timezone the hosting server uses.
// To change, set TN_TIMEZONE / TN_DB_OFFSET in config.php.
if (!defined('TN_TIMEZONE')) define('TN_TIMEZONE', 'Asia/Kolkata');
if (!defined('TN_DB_OFFSET')) define('TN_DB_OFFSET', '+05:30');
date_default_timezone_set(TN_TIMEZONE);

/**
 * Database layer for the TransNational "Register Your Interest" form.
 * Every query is a prepared statement. The table is created on first
 * use, so a fresh server only needs the database itself to exist.
 */
class DataAccess {
    private $db;

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->db = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->db->connect_error) {
            $this->log('Database connection failed: ' . $this->db->connect_error);
            throw new Exception('Database connection failed');
        }
        $this->db->set_charset('utf8mb4');
        $this->db->query("SET time_zone = '" . $this->db->real_escape_string(TN_DB_OFFSET) . "'"); // NOW() / CURRENT_TIMESTAMP in IST
        $this->ensureTable();
    }

    private function log($msg) {
        error_log($msg);
        file_put_contents(__DIR__ . '/db_error.txt', date('Y-m-d H:i:s') . ' | ' . $msg . PHP_EOL, FILE_APPEND);
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS tn_registrations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            country_code VARCHAR(6) NOT NULL DEFAULT '+91',
            whatsapp VARCHAR(15) NOT NULL,
            age TINYINT UNSIGNED NULL,
            qualification VARCHAR(60) NULL,
            programme VARCHAR(60) NOT NULL,
            programme_other VARCHAR(120) NULL,
            intake VARCHAR(40) NULL,
            district VARCHAR(60) NULL,
            email VARCHAR(160) NULL,
            passing_year SMALLINT UNSIGNED NULL,
            preferred_field VARCHAR(80) NULL,
            german_level VARCHAR(40) NULL,
            experience_or_score VARCHAR(20) NULL,
            destination VARCHAR(60) NULL,
            timeline VARCHAR(40) NULL,
            consent TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            remark TEXT NULL,
            status_updated_at DATETIME NULL,
            details_added_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_phone (country_code, whatsapp),
            KEY idx_programme (programme),
            KEY idx_status (status),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        if (!$this->db->query($sql)) {
            $this->log('Create table failed: ' . $this->db->error);
        }
        $this->migrate();
    }

    /** Brings a table created by an older version up to date (safe to run every time). */
    private function migrate() {
        $cols = [];
        $res = $this->db->query('SHOW COLUMNS FROM tn_registrations');
        if (!$res) { return; }
        $colsNull = [];
        while ($c = $res->fetch_assoc()) { $cols[$c['Field']] = true; $colsNull[$c['Field']] = $c['Null']; }

        $alter = [];
        if (!isset($cols['country_code'])) { $alter[] = "ADD COLUMN country_code VARCHAR(6) NOT NULL DEFAULT '+91' AFTER name"; }
        if (!isset($cols['intake'])) { $alter[] = 'ADD COLUMN intake VARCHAR(40) NULL AFTER programme'; }
        // age, qualification and district became optional
        if (isset($cols['age']) && $colsNull['age'] === 'NO') {
            $alter[] = 'MODIFY age TINYINT UNSIGNED NULL, MODIFY qualification VARCHAR(60) NULL, MODIFY district VARCHAR(60) NULL, MODIFY consent TINYINT(1) NOT NULL DEFAULT 0';
        }
        if (!isset($cols['programme_other'])) { $alter[] = 'ADD COLUMN programme_other VARCHAR(120) NULL AFTER programme'; }
        // admin lead tracking: status + remark
        if (!isset($cols['status'])) {
            $alter[] = "ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Pending' AFTER consent, ADD COLUMN remark TEXT NULL AFTER status, ADD COLUMN status_updated_at DATETIME NULL AFTER remark, ADD KEY idx_status (status)";
        }
        $idx = $this->db->query("SHOW INDEX FROM tn_registrations WHERE Key_name = 'uq_whatsapp'");
        if ($idx && $idx->num_rows) { $alter[] = 'DROP INDEX uq_whatsapp, ADD UNIQUE KEY uq_phone (country_code, whatsapp)'; }

        if ($alter && !$this->db->query('ALTER TABLE tn_registrations ' . implode(', ', $alter))) {
            $this->log('Migration failed: ' . $this->db->error);
        }
    }

    /** Step 1 (required fields). Returns the new id, or false. */
    public function createRegistration(array $d) {
        $stmt = $this->db->prepare(
            'INSERT INTO tn_registrations (name, country_code, whatsapp, age, qualification, programme, programme_other, intake, district, german_level, consent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) { $this->log('Prepare failed: ' . $this->db->error); return false; }
        $stmt->bind_param('sssissssssi', $d['name'], $d['country_code'], $d['whatsapp'], $d['age'], $d['qualification'],
            $d['programme'], $d['programme_other'], $d['intake'], $d['district'], $d['german_level'], $d['consent']);
        if (!$stmt->execute()) { $this->log('Insert failed: ' . $stmt->error); $stmt->close(); return false; }
        $id = $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    /** Step 2 (optional details) for an existing registration. */
    public function addDetails($id, array $d) {
        $stmt = $this->db->prepare(
            'UPDATE tn_registrations SET email = ?, passing_year = ?, preferred_field = ?,
                    experience_or_score = ?, destination = ?, details_added_at = NOW()
             WHERE id = ?'
        );
        if (!$stmt) { $this->log('Prepare failed: ' . $this->db->error); return false; }
        $stmt->bind_param('sisssi', $d['email'], $d['passing_year'], $d['preferred_field'],
            $d['experience_or_score'], $d['destination'], $id);
        $ok = $stmt->execute();
        if (!$ok) { $this->log('Update failed: ' . $stmt->error); }
        $stmt->close();
        return $ok;
    }

    /** Admin: set a lead's status and remark. */
    public function updateLead($id, $status, $remark) {
        $stmt = $this->db->prepare('UPDATE tn_registrations SET status = ?, remark = ?, status_updated_at = NOW() WHERE id = ?');
        if (!$stmt) { $this->log('Prepare failed: ' . $this->db->error); return false; }
        $stmt->bind_param('ssi', $status, $remark, $id);
        $ok = $stmt->execute() && $stmt->affected_rows >= 0;
        if (!$ok) { $this->log('Lead update failed: ' . $stmt->error); }
        $stmt->close();
        return $ok;
    }

    public function whatsappExists($countryCode, $whatsapp) {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tn_registrations WHERE country_code = ? AND whatsapp = ?');
        $stmt->bind_param('ss', $countryCode, $whatsapp);
        $stmt->execute();
        $stmt->bind_result($n);
        $stmt->fetch();
        $stmt->close();
        return $n > 0;
    }

    public function getRegistration($id) {
        $stmt = $this->db->prepare('SELECT * FROM tn_registrations WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }

    /** Builds the WHERE clause shared by the admin list, count and export. */
    private function filterSql(array $f, &$types, &$params) {
        $where = [];
        $types = '';
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(name LIKE ? OR whatsapp LIKE ? OR email LIKE ? OR remark LIKE ?)';
            $like = '%' . $f['q'] . '%';
            $types .= 'ssss';
            array_push($params, $like, $like, $like, $like);
        }
        foreach (['programme', 'district', 'qualification', 'status'] as $col) {
            if (!empty($f[$col])) {
                $where[] = "$col = ?";
                $types .= 's';
                $params[] = $f[$col];
            }
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    private function run($sql, $types, $params) {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    public function listRegistrations(array $f, $limit, $offset) {
        $where = $this->filterSql($f, $types, $params);
        $types .= 'ii';
        array_push($params, $limit, $offset);
        return $this->run('SELECT * FROM tn_registrations' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?', $types, $params);
    }

    public function countRegistrations(array $f) {
        $where = $this->filterSql($f, $types, $params);
        $rows = $this->run('SELECT COUNT(*) AS n FROM tn_registrations' . $where, $types, $params);
        return (int) $rows[0]['n'];
    }

    public function exportRegistrations(array $f) {
        $where = $this->filterSql($f, $types, $params);
        return $this->run('SELECT * FROM tn_registrations' . $where . ' ORDER BY id DESC', $types, $params);
    }

    /** Totals for the dashboard cards. */
    public function stats() {
        $out = ['total' => 0, 'today' => 0, 'week' => 0, 'with_details' => 0, 'by_programme' => [], 'by_status' => []];
        $r = $this->db->query("SELECT COUNT(*) total,
                SUM(DATE(created_at) = CURDATE()) today,
                SUM(created_at >= NOW() - INTERVAL 7 DAY) week,
                SUM(details_added_at IS NOT NULL) with_details
            FROM tn_registrations")->fetch_assoc();
        foreach (['total', 'today', 'week', 'with_details'] as $k) { $out[$k] = (int) $r[$k]; }
        $res = $this->db->query('SELECT programme, COUNT(*) n FROM tn_registrations GROUP BY programme');
        while ($row = $res->fetch_assoc()) { $out['by_programme'][$row['programme']] = (int) $row['n']; }
        $res = $this->db->query('SELECT status, COUNT(*) n FROM tn_registrations GROUP BY status');
        while ($row = $res->fetch_assoc()) { $out['by_status'][$row['status']] = (int) $row['n']; }
        return $out;
    }

    public function distinctValues($col) {
        if (!in_array($col, ['district', 'qualification', 'programme'], true)) { return []; }
        $res = $this->db->query("SELECT DISTINCT $col v FROM tn_registrations ORDER BY v");
        return array_column($res->fetch_all(MYSQLI_ASSOC), 'v');
    }

    public function __destruct() {
        if ($this->db) { $this->db->close(); }
    }
}

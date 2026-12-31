<?php
/* Database settings (phpMyAdmin / MySQL). Tables are created automatically on first use. */
const DB_HOST = 'localhost';
const DB_NAME = 'student';
const DB_USER = 'student';
const DB_PASS = 'student';
const PERSIST = ['accepted', 'rejected', 'interviews', 'applied', 'notif_read', 'notif_prefs', 'interviews_seeded', 'employee_seeded'];

function db()
{
    static $p;
    if ($p) {
        return $p;
    }
    try {
        $p = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    } catch (PDOException $x) {
        http_response_code(500);
        exit('Database connection failed: ' . htmlspecialchars($x->getMessage()) . '<br>Check DB_HOST, DB_NAME, DB_USER and DB_PASS in includes/db.php');
    }
    $p->exec("CREATE TABLE IF NOT EXISTS hs_accounts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, role VARCHAR(10) NOT NULL, name VARCHAR(120) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE, mobile VARCHAR(15) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
        profile LONGTEXT NULL, state LONGTEXT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $p->exec("CREATE TABLE IF NOT EXISTS hs_posted_jobs (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id INT UNSIGNED NOT NULL, data LONGTEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (account_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $p;
}

function hs_hook()
{
    static $done;
    if (!$done) {
        $done = true;
        register_shutdown_function('state_save');
    }
}

/** Saves swipes, interviews, applications and notification settings (and edited profile) for the logged-in account. */
function state_save()
{
    if (empty($_SESSION['uid'])) {
        return;
    }
    $s = [];
    foreach (PERSIST as $k) {
        if (isset($_SESSION[$k])) {
            $s[$k] = $_SESSION[$k];
        }
    }
    db()->prepare('UPDATE hs_accounts SET state = ? WHERE id = ?')->execute([json_encode($s), $_SESSION['uid']]);
    $u = json_encode($_SESSION['user'] ?? []);
    if (md5($u) !== ($_SESSION['_uh'] ?? '')) {
        db()->prepare('UPDATE hs_accounts SET profile = ? WHERE id = ?')->execute([$u, $_SESSION['uid']]);
        $_SESSION['_uh'] = md5($u);
    }
}

function acct_start($a)
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['uid']  = (int) $a['id'];
    $_SESSION['role'] = $a['role'];
    $_SESSION['user'] = json_decode($a['profile'] ?? '', true) ?: [];
    $_SESSION['_uh']  = md5(json_encode($_SESSION['user']));
    foreach (json_decode($a['state'] ?? '', true) ?: [] as $k => $val) {
        if (in_array($k, PERSIST, true)) {
            $_SESSION[$k] = $val;
        }
    }
    hs_hook();
}

/** Real login by email or mobile. Returns the role or false. */
function acct_login($ident, $pw)
{
    $n = strtolower(trim($ident));
    $d = substr(preg_replace('/\D+/', '', $n), -10);
    $q = db()->prepare('SELECT * FROM hs_accounts WHERE email = ? OR mobile = ?');
    $q->execute([$n, $d === '' ? '-' : $d]);
    $a = $q->fetch();
    if (!$a || !password_verify($pw, $a['password_hash'])) {
        return false;
    }
    acct_start($a);
    return $a['role'];
}

function account_fields(&$errors)
{
    $a = ['name' => trim($_POST['name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')),
          'mobile' => substr(preg_replace('/\D+/', '', $_POST['mobile'] ?? ''), -10), 'password' => $_POST['password'] ?? ''];
    if (mb_strlen($a['name']) < 2) {
        $errors['name'] = 'Enter your name.';
    }
    if (!filter_var($a['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (strlen($a['mobile']) !== 10) {
        $errors['mobile'] = 'Enter a 10-digit mobile number.';
    }
    if (strlen($a['password']) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif ($a['password'] !== ($_POST['confirm'] ?? '')) {
        $errors['confirm'] = 'Passwords do not match.';
    }
    if (!isset($errors['email']) && !isset($errors['mobile'])) {
        $q = db()->prepare('SELECT email FROM hs_accounts WHERE email = ? OR mobile = ?');
        $q->execute([$a['email'], $a['mobile']]);
        if ($r = $q->fetch()) {
            $k = $r['email'] === $a['email'] ? 'email' : 'mobile';
            $errors[$k] = 'This ' . ($k === 'email' ? 'email' : 'mobile number') . ' is already registered. Log in instead.';
        }
    }
    return $a;
}

function acct_create($role, $a, $profile)
{
    $profile += ['name' => $a['name'], 'email' => $a['email'], 'phone' => $a['mobile']];
    db()->prepare('INSERT INTO hs_accounts (role, name, email, mobile, password_hash, profile) VALUES (?,?,?,?,?,?)')
        ->execute([$role, $a['name'], $a['email'], $a['mobile'], password_hash($a['password'], PASSWORD_DEFAULT), json_encode($profile)]);
    acct_start(['id' => db()->lastInsertId(), 'role' => $role, 'profile' => json_encode($profile), 'state' => '{}']);
}

function db_jobs()
{
    static $l;
    if ($l === null) {
        $l = [];
        foreach (db()->query('SELECT account_id, data FROM hs_posted_jobs ORDER BY id DESC')->fetchAll() as $r) {
            if ($j = json_decode($r['data'], true)) {
                $j['account_id'] = (int) $r['account_id'];
                $l[] = $j;
            }
        }
    }
    return $l;
}

function save_job($job)
{
    if (!empty($_SESSION['uid'])) {
        db()->prepare('INSERT INTO hs_posted_jobs (account_id, data) VALUES (?,?)')->execute([$_SESSION['uid'], json_encode($job)]);
    } else {
        $_SESSION['jobs'][] = $job;
    }
}

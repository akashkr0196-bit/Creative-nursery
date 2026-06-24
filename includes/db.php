<?php
// Start output buffering to prevent headers already sent errors on redirects
ob_start();

// Database Configuration
$db_host = 'localhost';
$db_name = 'creative_school_db';
$db_user = 'root';
$db_pass = '';

try {
    // Establish PDO connection
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Display clean error page in case of database failure
    die("Database Connection Failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session Hijacking & Inactivity Protection
if (isset($_SESSION['admin_logged_in']) || isset($_SESSION['student_logged_in']) || isset($_SESSION['parent_logged_in']) || isset($_SESSION['teacher_logged_in'])) {
    // 1. Inactivity Timeout (30 minutes = 1800 seconds)
    $timeout_duration = 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_duration)) {
        // Determine where to redirect based on current session
        $redirect_url = 'index.php?timeout=1';
        $is_admin_dir = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
        
        if (isset($_SESSION['admin_logged_in'])) {
            $redirect_url = $is_admin_dir ? 'login.php?timeout=1' : 'admin/login.php?timeout=1';
        } elseif (isset($_SESSION['student_logged_in'])) {
            $redirect_url = $is_admin_dir ? '../student-login.php?timeout=1' : 'student-login.php?timeout=1';
        } elseif (isset($_SESSION['teacher_logged_in'])) {
            $redirect_url = $is_admin_dir ? '../teacher-login.php?timeout=1' : 'teacher-login.php?timeout=1';
        } elseif (isset($_SESSION['parent_logged_in'])) {
            $redirect_url = $is_admin_dir ? '../parent-login.php?timeout=1' : 'parent-login.php?timeout=1';
        }

        // Destroy session
        $_SESSION = array();
        session_destroy();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        setcookie('remember_me_nursery', '', time() - 3600, '/');
        
        header("Location: $redirect_url");
        exit();
    }
    $_SESSION['last_activity'] = time();

    // 2. Hijacking Protection
    $current_ua = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Test';
    $current_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if (!isset($_SESSION['user_agent']) || !isset($_SESSION['ip_address'])) {
        $_SESSION['user_agent'] = $current_ua;
        $_SESSION['ip_address'] = $current_ip;
    } else {
        if ($_SESSION['user_agent'] !== $current_ua || $_SESSION['ip_address'] !== $current_ip) {
            // Hijack suspected, clear and destroy session
            $_SESSION = array();
            session_destroy();
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
            }
            // Clear remember me
            setcookie('remember_me_nursery', '', time() - 3600, '/');
            header("Location: index.php");
            exit();
        }
    }
}

// Automatic Remember Me Verification on page load
// DEBUG/PROD: If site is stuck loading, this block can cause delay due to DB queries.
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['student_logged_in']) && !isset($_SESSION['parent_logged_in']) && !isset($_SESSION['teacher_logged_in'])) {
    if (isset($_COOKIE['remember_me_nursery']) && !empty($_COOKIE['remember_me_nursery'])) {
        $parts = explode(':', $_COOKIE['remember_me_nursery']);
        if (count($parts) === 2) {
            list($selector, $validator) = $parts;
            try {
                $token_stmt = $pdo->prepare("SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW() LIMIT 1");
                $token_stmt->execute([$selector]);
                $token_rec = $token_stmt->fetch();

                if ($token_rec && password_verify($validator, $token_rec['token_hash'])) {
                    $user_id = $token_rec['user_id'];
                    $user_type = $token_rec['user_type'];

                    if ($user_type === 'admin') {
                        $user_stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                        $user_stmt->execute([$user_id]);
                        $user = $user_stmt->fetch();
                        if ($user && $user['lockout_until'] === null) {
                            $_SESSION['admin_logged_in'] = true;
                            $_SESSION['admin_username'] = $user['username'];
                            $_SESSION['admin_id'] = $user['id'];
                            $_SESSION['admin_first_login_changed'] = (int)$user['first_login_changed'];
                        }
                    } elseif ($user_type === 'student') {
                        $user_stmt = $pdo->prepare("SELECT sa.*, s.name, s.roll_no, s.class 
                                                   FROM student_accounts sa 
                                                   JOIN students s ON s.id = sa.student_id 
                                                   WHERE sa.student_id = ?");
                        $user_stmt->execute([$user_id]);
                        $user = $user_stmt->fetch();
                        if ($user && $user['lockout_until'] === null) {
                            $_SESSION['student_logged_in'] = true;
                            $_SESSION['student_id'] = $user['student_id'];
                            $_SESSION['student_name'] = $user['name'];
                            $_SESSION['student_roll'] = $user['roll_no'];
                            $_SESSION['student_class'] = $user['class'];
                            $_SESSION['first_login_changed'] = (int)$user['first_login_changed'];
                        }
                    } elseif ($user_type === 'parent') {
                        $user_stmt = $pdo->prepare("SELECT * FROM parent_accounts WHERE id = ?");
                        $user_stmt->execute([$user_id]);
                        $user = $user_stmt->fetch();
                        if ($user && $user['lockout_until'] === null) {
                            $_SESSION['parent_logged_in'] = true;
                            $_SESSION['parent_id'] = $user['id'];
                            $_SESSION['parent_name'] = $user['parent_name'];
                            $_SESSION['first_login_changed'] = (int)$user['first_login_changed'];
                        }
                    } elseif ($user_type === 'teacher') {
                        $user_stmt = $pdo->prepare("SELECT * FROM teacher_accounts WHERE id = ?");
                        $user_stmt->execute([$user_id]);
                        $user = $user_stmt->fetch();
                        if ($user && $user['lockout_until'] === null) {
                            $_SESSION['teacher_logged_in'] = true;
                            $_SESSION['teacher_id'] = $user['id'];
                            $_SESSION['teacher_name'] = $user['teacher_name'];
                            $_SESSION['first_login_changed'] = (int)$user['first_login_changed'];
                        }
                    }

                    if (isset($_SESSION['admin_logged_in']) || isset($_SESSION['student_logged_in']) || isset($_SESSION['parent_logged_in']) || isset($_SESSION['teacher_logged_in'])) {
                        // Regenerate token for token rotation
                        $new_validator = bin2hex(random_bytes(20));
                        $new_hash = password_hash($new_validator, PASSWORD_DEFAULT);
                        $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60)); // 30 days

                        $update_stmt = $pdo->prepare("UPDATE remember_tokens SET token_hash = ?, expires_at = ? WHERE selector = ?");
                        $update_stmt->execute([$new_hash, $expires, $selector]);

                        setcookie('remember_me_nursery', "$selector:$new_validator", time() + (30 * 24 * 60 * 60), '/', '', false, true);
                        
                        // Set protection sessions
                        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
                    }
                } else {
                    // Invalid/expired token - clear cookie
                    setcookie('remember_me_nursery', '', time() - 3600, '/');
                }
            } catch (Exception $e) {
                // Clear cookie on database failure during automatic login
                setcookie('remember_me_nursery', '', time() - 3600, '/');
            }
        }
    }
}


// Helper: Get all classes ordered by display_order
function get_classes($pdo, $active_only = true) {
    try {
        $sql = "SELECT id, name, display_order FROM classes";
        if ($active_only) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY display_order ASC";
        return $pdo->query($sql)->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Helper: Get class names as flat array ordered by display_order
function get_class_names($pdo, $active_only = true) {
    return array_column(get_classes($pdo, $active_only), 'name');
}

// Helper: Generate ORDER BY FIELD clause for class sorting
function get_class_order_field($column = 's.class') {
    $classes = "'Play Group','Pre-Nursery','Nursery','LKG','UKG','Class 1','Class 2','Class 3','Class 4','Class 5'";
    return "FIELD($column, $classes)";
}

// Helper: Create a notification in the system
function create_notification($pdo, $message, $type = 'general', $link = null, $target_role = 'all') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (type, message, link, target_role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$type, $message, $link, $target_role]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Helper function to sanitize user input
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Helper function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper to check if admin is logged in
function check_admin_login() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        redirect('login.php');
    }
    // Check first login password change required
    if (isset($_SESSION['admin_first_login_changed']) && $_SESSION['admin_first_login_changed'] === 0) {
        $current_page = basename($_SERVER['PHP_SELF']);
        if ($current_page !== 'change-password.php' && $current_page !== 'logout.php') {
            redirect('change-password.php');
        }
    }
}

// Helper to check portal users login and force first login change
function check_portal_login($role) {
    if ($role === 'student') {
        if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
            redirect('student-login.php');
        }
        if (isset($_SESSION['first_login_changed']) && $_SESSION['first_login_changed'] === 0) {
            $current_page = basename($_SERVER['PHP_SELF']);
            if ($current_page !== 'change-password.php') {
                redirect('change-password.php');
            }
        }
    } elseif ($role === 'parent') {
        if (!isset($_SESSION['parent_logged_in']) || $_SESSION['parent_logged_in'] !== true) {
            redirect('parent-login.php');
        }
        if (isset($_SESSION['first_login_changed']) && $_SESSION['first_login_changed'] === 0) {
            $current_page = basename($_SERVER['PHP_SELF']);
            if ($current_page !== 'change-password.php') {
                redirect('change-password.php');
            }
        }
    } elseif ($role === 'teacher') {
        if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
            redirect('teacher-login.php');
        }
        if (isset($_SESSION['first_login_changed']) && $_SESSION['first_login_changed'] === 0) {
            $current_page = basename($_SERVER['PHP_SELF']);
            if ($current_page !== 'change-password.php') {
                redirect('change-password.php');
            }
        }
    }
}

// Audit Logger Helper
function log_login_attempt($pdo, $username, $role, $status) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Test';
        $stmt = $pdo->prepare("INSERT INTO login_audit_logs (username, role, status, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $role, $status, $ip, $ua]);
    } catch (Exception $e) {
        // Fail silently
    }
}

// Lockout helper checks if account is locked out
function check_lockout($pdo, $table, $username_col, $username) {
    try {
        $stmt = $pdo->prepare("SELECT failed_attempts, lockout_until FROM `$table` WHERE `$username_col` = ? LIMIT 1");
        $stmt->execute([$username]);
        $res = $stmt->fetch();
        if ($res) {
            if ($res['lockout_until'] !== null) {
                $lockout_time = strtotime($res['lockout_until']);
                if ($lockout_time > time()) {
                    return $lockout_time - time(); // returns seconds remaining
                } else {
                    // Lockout expired, reset it
                    $stmt_reset = $pdo->prepare("UPDATE `$table` SET failed_attempts = 0, lockout_until = NULL WHERE `$username_col` = ?");
                    $stmt_reset->execute([$username]);
                }
            }
        }
    } catch (Exception $e) {
        // Ignore
    }
    return false;
}

// Lockout incrementer
function handle_failed_login($pdo, $table, $username_col, $username) {
    try {
        $stmt = $pdo->prepare("SELECT failed_attempts FROM `$table` WHERE `$username_col` = ? LIMIT 1");
        $stmt->execute([$username]);
        $res = $stmt->fetch();
        if ($res) {
            $attempts = (int)$res['failed_attempts'] + 1;
            if ($attempts >= 5) {
                $lockout_until = date('Y-m-d H:i:s', time() + (15 * 60)); // 15 mins
                $up = $pdo->prepare("UPDATE `$table` SET failed_attempts = ?, lockout_until = ? WHERE `$username_col` = ?");
                $up->execute([$attempts, $lockout_until, $username]);
                return true; // Locked out now
            } else {
                $up = $pdo->prepare("UPDATE `$table` SET failed_attempts = ? WHERE `$username_col` = ?");
                $up->execute([$attempts, $username]);
            }
        }
    } catch (Exception $e) {
        // Ignore
    }
    return false;
}

// Lockout resetter
function handle_successful_login($pdo, $table, $username_col, $username) {
    try {
        $up = $pdo->prepare("UPDATE `$table` SET failed_attempts = 0, lockout_until = NULL WHERE `$username_col` = ?");
        $up->execute([$username]);
    } catch (Exception $e) {
        // Ignore
    }
}

// Create Remember Me Persistent Token
function setup_remember_me($pdo, $user_type, $user_id) {
    try {
        $selector = bin2hex(random_bytes(10));
        $validator = bin2hex(random_bytes(20));
        $token_hash = password_hash($validator, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60)); // 30 days

        // Clear any old tokens for this user first
        $del = $pdo->prepare("DELETE FROM remember_tokens WHERE user_type = ? AND user_id = ?");
        $del->execute([$user_type, $user_id]);

        $ins = $pdo->prepare("INSERT INTO remember_tokens (user_type, user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$user_type, $user_id, $selector, $token_hash, $expires]);

        setcookie('remember_me_nursery', "$selector:$validator", time() + (30 * 24 * 60 * 60), '/', '', false, true);
    } catch (Exception $e) {
        // Ignore
    }
}

// Clear Remember Me Cookie and Token
function clear_remember_me($pdo, $user_type, $user_id) {
    try {
        if (isset($_COOKIE['remember_me_nursery'])) {
            $parts = explode(':', $_COOKIE['remember_me_nursery']);
            if (count($parts) === 2) {
                $selector = $parts[0];
                $del = $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?");
                $del->execute([$selector]);
            }
            setcookie('remember_me_nursery', '', time() - 3600, '/');
        }
    } catch (Exception $e) {
        // Ignore
    }
}
?>

<?php
// ================================
//  Config (PHP 7.x compatible)
// ================================

// --- Polyfills for PHP < 8.0 ---
if (!function_exists('str_starts_with')) {
  function str_starts_with($haystack, $needle) {
    return $needle === '' ? true : strncmp($haystack, $needle, strlen($needle)) === 0;
  }
}
if (!function_exists('str_ends_with')) {
  function str_ends_with($haystack, $needle) {
    if ($needle === '') return true;
    $len = strlen($needle);
    if ($len > strlen($haystack)) return false;
    return substr($haystack, -$len) === $needle;
  }
}

// --- helper: HTTPS aware (รองรับ proxy/Cloudflare) ---
function is_https() {
  if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
  if (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) return true;
  if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') return true;
  if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) return true;
  return false;
}

// --- อ่านตัวแปรแวดล้อมอย่างปลอดภัย (รองรับ PHP 7.x) ---
function env($key, $default = null) {
  $v = null;
  if (isset($_ENV[$key]))        $v = $_ENV[$key];
  elseif (isset($_SERVER[$key])) $v = $_SERVER[$key];
  else                           $v = getenv($key);

  if ($v === false || $v === null || $v === '') return $default;

  // ตัด single/double quotes รอบๆ ค่า ถ้ามี
  if ((str_starts_with($v, "'") && str_ends_with($v, "'")) ||
      (str_starts_with($v, '"') && str_ends_with($v, '"'))) {
    $v = substr($v, 1, -1);
  }
  return $v;
}

// --- BASE path ของแอป (โฟลเดอร์บนโฮสต์จริง) ---
$BASE = '/employee_system';


// --- ค่าการเชื่อมต่อ DB (อ่านจาก env; ถ้าไม่มีให้ fallback) ---
$DB_HOST = env('DB_HOST', 'localhost');
$DB_NAME = env('DB_NAME', 'lamthong_employee');
$DB_USER = env('DB_USER', 'lamthong_employee');            // *** แก้ให้ตรงกับโฮสต์จริง ***
$DB_PASS = env('DB_PASSWORD', 'P@ssw0rd');            // *** แก้ให้ตรงกับโฮสต์จริง ***

// --- PDO connection (singleton) ---
function pdo() {
  static $pdo;
  if ($pdo) return $pdo;

  $host = $GLOBALS['DB_HOST'];
  $db   = $GLOBALS['DB_NAME'];
  $user = $GLOBALS['DB_USER'];
  $pass = $GLOBALS['DB_PASS'];

  $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
  $opt = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ];
  try {
    $pdo = new PDO($dsn, $user, $pass, $opt);
  } catch (Exception $e) {
    // ขณะแก้ปัญหา ให้โชว์ error แบบอ่านง่าย (ลบออกเมื่อโปรดักชัน)
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    echo "DB connect failed: ".$e->getMessage();
    exit;
  }
  return $pdo;
}
define('LINE_CHANNEL_ID', '2008067953'); 
define('LIFF_ID', '2008067953-BmmaW35R');   
define('LINE_CHANNEL_ACCESS_TOKEN', 'UZkRDXOnzKVrorYsX8U611olZxvk2Ihk5kxC1M83/vl5ctFu91lcw/zGzgPAAq4VnZ8vJe0ICRWyKktAeOFVOsiH7HQ5TCwxkYbVIAQ5IILRv2E+lQOA02ztIkMQakGPYLJuGUnfkZ/iEQkCS/UFVAdB04t89/1O/w1cDnyilFU=');
define('LINE_CHANNEL_SECRET', 'fbbf32b2e99dbd303fab9483908576f3');


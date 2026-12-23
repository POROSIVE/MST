<?php
declare(strict_types=1);

const APP_VERSION = "0.1.0";
require_once __DIR__ . "/src/ENV.php";
require_once __DIR__ . "/src/DB.php";


// auto detecting base path
$detectedBase = trim((string) mst_env("BASE_PATH", ""));
if ($detectedBase !== "") {
  $base_path = "/" . trim($detectedBase, "/");
} else {
  $script_path = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/index.php"));
  $base_path = ($script_path === "/" || $script_path === ".") ? "" : rtrim($script_path, "/");
}

// generate the id like supabase UUID
function genId(): string {
  $bytes = random_bytes(16);
  $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
  $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
  $hex = bin2hex($bytes);
  return sprintf(
    '%s-%s-%s-%s-%s',
    substr($hex, 0, 8),
    substr($hex, 8, 4),
    substr($hex, 12, 4),
    substr($hex, 16, 4),
    substr($hex, 20, 12)
  );
}

function get_client_ip(): string {
  if (!empty($_SERVER["HTTP_X_FORWARDED_FOR"]) && filter_var($_SERVER["REMOTE_ADDR"] ?? "", FILTER_VALIDATE_IP)) {
    $ip = trim(explode(",", (string) $_SERVER["HTTP_X_FORWARDED_FOR"])[0]);
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
      return $ip;
    }
  }
  $remote = $_SERVER["REMOTE_ADDR"] ?? "0.0.0.0";
  return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : "0.0.0.0";
}

function get_current_time(int $offsetSeconds = 0): string {
  return date("Y-m-d");
}
function get_unix(?string $rawDate, bool $eod = false): int {
  $val = trim((string) $rawDate);
  if ($val === "" || in_array(strtolower($val), ["unset", "notset", "0000-00-00 00:00:00"], true)) {
    return 0;
  }
  if (ctype_digit($val)) {
    return (int) ($val);
  }
  $utc = new \DateTimeZone("UTC");
  $formats = [
    "Y-m-d H:i:s" => false, "Y-m-d H:i" => false, "Y/m/d H:i:s" => false, "Y/m/d H:i" => false,
    "Y-m-d"       => true,  "Y/m/d"     => true,  "d/m/Y H:i:s" => false, "d/m/Y H:i" => false,
    "d-m-Y H:i:s" => false, "d-m-Y H:i" => false, "d/m/Y"       => true,  "d-m-Y"     => true,
  ];
  foreach ($formats as $format => $isDateOnly) {
    $dt = \DateTimeImmutable::createFromFormat("!" . $format, $val, $utc);
    if ($dt !== false && $dt->format($format) === $val) {
      return ($isDateOnly && $eod ? $dt->setTime(23, 59, 59) : $dt)->getTimestamp();
    }
  }
  return strtotime($val) ?: 0;
}
function reformat_date(?string $rawDate, string $format = "d-m-Y H:i:s", string $fallback = "Never"): string {
  $ts = get_unix($rawDate);
  return $ts > 0 ? date($format, $ts) : $fallback;
}

function upload_image(
  array $fileData,
  string $relativeTargetDir,
  string $prefix = "",
  int $maxbytes = 5242880,
  array $allowedExts = ["jpg", "jpeg", "png", "webp", "gif"]
): array {
  if (($fileData["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    return ["ok" => false, "error" => "No file uploaded", "filename" => "empty", "debug" => null];
  }
  if (empty($fileData["name"]) || (int) ($fileData["size"] ?? 0) <= 0) {
    return ["ok" => false, "error" => "No file uploaded", "filename" => "empty", "debug" => null];
  }
  if ((int) $fileData["size"] > $maxbytes) {
    return ["ok" => false, "error" => "File exceeds maximum size limit", "filename" => "empty", "debug" => "size: ". $fileData["size"] ." Bytes"];
  }
  $fileName = basename((string) $fileData["name"]);
  $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
  if (!in_array($extension, $allowedExts, true)) {
    return ["ok" => false, "error" => "Only ". implode(", ", $allowedExts) ." formats allowed", "filename" => "empty", "debug" => e($extension)];
  }
  $absDir = __DIR__ . "/public/" . trim($relativeTargetDir, "/") . "/";
  if (!is_dir($absDir)) {
    mkdir($absDir, 0775, true);
  }
  $cleaned = preg_replace("/[^a-zA-Z0-9.]/", "", $fileName) ?: ("upload." . $extension);
  $finalname = ($prefix !== "" ? $prefix . "_" : "") . strtotime(date("Y-m-d")) . "_" . bin2hex(random_bytes(8)) . "_" . $cleaned;
  $targetPath = $absDir . $finalname;
  if (!move_uploaded_file((string) $fileData["tmp_name"], $targetPath)) {
    return ["ok" => false, "error" => "Failed to move uploaded image", "filename" => "empty", "debug" => "targetPath: ". $targetPath ." ;"];
  }
  chmod($targetPath, 0644);
  return ["ok" => true, "error" => null, "filename" => $finalname, "debug" => null];
}

function api_key_verify(int $ver = 1): array {
  $apiKey = $_SERVER["HTTP_X_API_KEY"] ?? "";
  if (!is_string($apiKey) || !str_contains($apiKey, ".")) {
    http_response_code(401);
    header("Content-Type: application/json; charset=utf-8");
    exit(json_encode(["message" => "Invalid API key format"]));
  }
  [$keyId, $secret] = explode(".", $providedKey, 2);
  $fetch = DB::query("SELECT orgs_id, hashed, scope FROM api WHERE expiration > UTC_TIMESTAMP() AND id = ?",[$keyId])->fetch_assoc();
  if (!$fetch || !hash_equals((string) $row["hashed"], $secret)) {
    http_response_code(401);
    header("Content-Type: application/json; charset=utf-8");
    exit(json_encode(["message" => "Invalid API key"]));
  }
}

?>
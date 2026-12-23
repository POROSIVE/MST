<?php
declare(strict_types=1);

// the .env loader
function mst_env(?string $key = null, mixed $default = null): mixed {
  static $env = null;
  if ($env == null) {
    $env = [];
    $envFile = __DIR__ . "/.env";
    if (is_file($envFile)) {
      $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
      if (is_array($envLines)) {
        foreach ($envLines as $line) {
          $line = trim($line);
          if ($line === "" || str_starts_with($line, "#") || str_starts_with($line, ";")) {
            continue;
          }
          if (str_starts_with($line, "export ")) {
            $line = trim(substr($line, 7));
          }
          $equalPos = strpos($line, "=");
          if ($equalPos === false) {
            continue;
          }
          $k = trim(substr($line, 0, $equalPos));
          $v = trim(substr($line, $equalPos + 1));
          if ($k === "") {
            continue;
          }
          $lenV = strlen($v);
          if ($lenV >= 2 && (($v[0] === '"' && $v[$lenV - 1] === '"') || ($v[0] === "'" && $v[$lenV - 1] === "'"))) {
            $v = substr($v, 1, -1);
          } else {
            $hashPos = strpos($v, " #");
            if ($hashPos !== false) {
              $v = rtrim(substr($v, 0, $hashPos));
            }
          }
          $env[$k] = $v;
        }
      }
    }
  }
  if ($key == null) {
    return $env;
  }
  return $env[$key] ?? $default;
}

function env_bool(string $key, bool $default = false): bool {
  $src = mst_env($key, null);
  if ($src === null) {
    return $default;
  }
  if (is_bool($src)) {
    return $src;
  }
  $val = strtolower(trim((string) $src));
  if (in_array($val, ["1", "true", "yes", "on"], true)) {
    return true;
  }
  if (in_array($val, ["0", "false", "no", "off", ""], true)) {
    return false;
  }
  return $default;
} 
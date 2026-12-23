<?php
declare(strict_types=1);

// scoped database wrapper
final class DB {
  private static ?\mysqli $conn = null;
  public static function connect(): \mysqli {
    if (self::$conn !== null) {
      return self::$conn;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
      self::$conn = new \mysqli(
        (string) mst_env("DB_HOST", "localhost"),
        (string) mst_env("DB_USER", "root"),
        (string) mst_env("DB_PASS", ""),
        (string) mst_env("DB_NAME", "")
      );
      self::$conn->set_charset("utf8mb4");
      self::$conn->query("SET time_zone = \x27+00:00\x27");
      return self::$conn;
    } catch (\Throwable $e) {
      error_log("Failed db connection: " . $e->getMessage());
      http_response_code(500);
      exit("Internal server error.");
    }
  }
  // query & it's things
  public static function query(string $sql, array $params = []): \mysqli_result|bool {
    return self::connect()->execute_query($sql, $params);
  }
  public static function lastId(): int|string {
    return self::connect()->insert_id;
  }
  public static function affectedRows(): int|string {
    return self::connect()->affected_rows;
  }
  public static function beginTransaction(): void {
    self::connect()->begin_transaction();
  }
  public static function commit(): void {
    self::connect()->commit();
  }
  public static function rollback(): void {
    self::connect()->rollback();
  }
}

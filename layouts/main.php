<?php
declare(strict_types=1);
$body_class = $meta['body_class'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="<?= e($base_path) ?>/global.css">
  <title><?= e($meta['title'] ?? 'MST') ?></title>
</head>
<body class="<?= e($body_class) ?>">
  <?= $children;?>
</body>
</html>
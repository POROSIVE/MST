<?php
declare(strict_types=1);
return [
  'get' => static function (): array {
    return [
      'ok'          => true,
      'service'     => 'MST',
      'version'     => APP_VERSION,
      'status'      => 'running',
      'driver'      => MediaStore::driver(),
      'endpoints'   => [
        'fetch' => 'GET /api/media/{id}',
      ],
    ];
  },
];
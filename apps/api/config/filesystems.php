<?php

declare(strict_types=1);

// En ligne, les photos vont chez Cloudflare R2 : deux espaces, un fermé et un public. Sur un poste, dans storage/
$remote = static fn (string $bucket, array $more = []): array => [
    'driver' => 's3', 'key' => env('AWS_ACCESS_KEY_ID'), 'secret' => env('AWS_SECRET_ACCESS_KEY'), 'region' => env('AWS_DEFAULT_REGION', 'auto'),
    'endpoint' => env('AWS_ENDPOINT'), 'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', true), 'bucket' => env($bucket), 'throw' => false, 'report' => true, ...$more,
];
$isRemote = env('FILES_DRIVER', 'local') === 's3';

return [
    'default' => 'local',

    'disks' => [
        // Pièces, preuves et photos en attente : jamais d'adresse publique
        'local' => $isRemote ? $remote('AWS_BUCKET_PRIVATE') : ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false, 'throw' => false, 'report' => true],
        // Photos acceptées
        'public' => $isRemote ? $remote('AWS_BUCKET_PUBLIC', ['url' => env('AWS_URL')]) : ['driver' => 'local', 'root' => storage_path('app/public'), 'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage', 'visibility' => 'public', 'throw' => false, 'report' => true],
        // Copies chiffrées de la base : un espace à part, hors du serveur
        'backups' => env('BACKUP_DRIVER', 'local') === 's3' ? $remote('AWS_BUCKET_BACKUPS') : ['driver' => 'local', 'root' => storage_path('app/backups'), 'throw' => true],
    ],

    'links' => [public_path('storage') => storage_path('app/public')],
];

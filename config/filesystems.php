<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // EN: Local backup root uses storage/app so keys like backup/database/* map to storage/app/backup/database/*.
        // ES: La raíz local de respaldos usa storage/app para que claves backup/database/* queden en storage/app/backup/database/*.
        'backup' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        /*
         * Backblaze B2 (S3-compatible) used by database backup package.
         * Backblaze B2 (compatible con S3) usado por el paquete de respaldos de BD.
         * The endpoint must be regional: https://s3.<region>.backblazeb2.com
         */
        'backblaze' => [
            'driver' => 's3',
            'key' => env('B2_ACCESS_KEY_ID', env('B2_KEY_ID')),
            'secret' => env('B2_SECRET_ACCESS_KEY', env('B2_APPLICATION_KEY')),
            'region' => env('B2_DEFAULT_REGION', env('B2_REGION', 'us-east-005')),
            'bucket' => env('B2_BUCKET', 'respaldos-upel2026'),
            'endpoint' => env('B2_ENDPOINT', 'https://s3.us-east-005.backblazeb2.com'),
            'use_path_style_endpoint' => false,
            'throw' => true,
            'report' => false,
        ],

        /*
         * EN: Operational documents bucket (private/public prefixes inside one private bucket).
         * ES: Bucket de documentos operativos (prefijos private/public dentro de un bucket privado).
         */
        'b2_documents' => [
            'driver' => 's3',
            'key' => env('B2_DOCUMENTS_KEY_ID', env('B2_KEY_ID', env('B2_ACCESS_KEY_ID'))),
            'secret' => env('B2_DOCUMENTS_APPLICATION_KEY', env('B2_APPLICATION_KEY', env('B2_SECRET_ACCESS_KEY'))),
            'region' => env('B2_DOCUMENTS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005'))),
            'bucket' => env('B2_DOCUMENTS_BUCKET', 'upel2026-private'),
            'endpoint' => (static function (): string {
                $endpoint = (string) env('B2_DOCUMENTS_ENDPOINT', env('B2_ENDPOINT', ''));
                $region = (string) env('B2_DOCUMENTS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005')));

                if ($endpoint === '') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                // EN: Normalize common B2 endpoint to regional S3 endpoint.
                // ES: Normaliza endpoint B2 com?n al endpoint S3 regional.
                if ($endpoint === 'https://backblazeb2.com' || $endpoint === 'https://api.backblazeb2.com') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                return $endpoint;
            })(),
            'use_path_style_endpoint' => false,
            // EN: Force private visibility; Backblaze B2 rejects S3 ACL "public-read".
            // ES: Fuerza visibilidad privada; Backblaze B2 rechaza el ACL S3 "public-read".
            'visibility' => 'private',
            'directory_visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        /*
         * EN: Backups-only bucket (database/files ZIPs).
         * ES: Bucket exclusivo de respaldos (ZIPs de BD/archivos).
         */
        'b2_backups' => [
            'driver' => 's3',
            'key' => env('B2_BACKUPS_KEY_ID', env('B2_KEY_ID', env('B2_ACCESS_KEY_ID'))),
            'secret' => env('B2_BACKUPS_APPLICATION_KEY', env('B2_APPLICATION_KEY', env('B2_SECRET_ACCESS_KEY'))),
            'region' => env('B2_BACKUPS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005'))),
            'bucket' => env('B2_BACKUPS_BUCKET', 'respaldos-upel2026'),
            'endpoint' => (static function (): string {
                $endpoint = (string) env('B2_BACKUPS_ENDPOINT', env('B2_ENDPOINT', ''));
                $region = (string) env('B2_BACKUPS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005')));

                if ($endpoint === '') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                // EN: Normalize common B2 endpoint to regional S3 endpoint.
                // ES: Normaliza endpoint B2 com?n al endpoint S3 regional.
                if ($endpoint === 'https://backblazeb2.com' || $endpoint === 'https://api.backblazeb2.com') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                return $endpoint;
            })(),
            'use_path_style_endpoint' => false,
            // EN: Force private visibility; Backblaze B2 rejects S3 ACL "public-read".
            // ES: Fuerza visibilidad privada; Backblaze B2 rechaza el ACL S3 "public-read".
            'visibility' => 'private',
            'directory_visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        /*
         * EN: Legacy alias kept for compatibility with older records/tests.
         * ES: Alias legado por compatibilidad con registros/pruebas anteriores.
         */
        'b2' => [
            'driver' => 's3',
            'key' => env('B2_DOCUMENTS_KEY_ID', env('B2_KEY_ID', env('B2_ACCESS_KEY_ID'))),
            'secret' => env('B2_DOCUMENTS_APPLICATION_KEY', env('B2_APPLICATION_KEY', env('B2_SECRET_ACCESS_KEY'))),
            'region' => env('B2_DOCUMENTS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005'))),
            'bucket' => env('B2_DOCUMENTS_BUCKET', env('B2_BUCKET', 'upel2026-private')),
            'endpoint' => (static function (): string {
                $endpoint = (string) env('B2_DOCUMENTS_ENDPOINT', env('B2_ENDPOINT', ''));
                $region = (string) env('B2_DOCUMENTS_REGION', env('B2_REGION', env('B2_DEFAULT_REGION', 'us-east-005')));

                if ($endpoint === '') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                if ($endpoint === 'https://backblazeb2.com' || $endpoint === 'https://api.backblazeb2.com') {
                    return 'https://s3.'.$region.'.backblazeb2.com';
                }

                return $endpoint;
            })(),
            'use_path_style_endpoint' => false,
            // EN: Force private visibility; Backblaze B2 rejects S3 ACL "public-read".
            // ES: Fuerza visibilidad privada; Backblaze B2 rechaza el ACL S3 "public-read".
            'visibility' => 'private',
            'directory_visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];

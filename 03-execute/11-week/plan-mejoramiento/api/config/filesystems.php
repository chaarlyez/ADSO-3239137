<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'serve' => true,
            'throw' => false,
        ],

        // Fotos de equipo: se guardan por clave opaca (CA-03.4), fuera del acceso público directo.
        'photos' => [
            'driver' => 'local',
            'root' => storage_path('app/photos'),
            'throw' => false,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];

<?php

use League\Flysystem\UnixVisibility\PortableVisibilityConverter;

return [
    'default' => 'local',

    'disks' => [
        'local' => [
            'root' => storage_path('public'),
            'url' => env('APP_URL'). '/public',
            'visibility' => PortableVisibilityConverter::fromArray([
                'file' => [
                    'public' => 0640,
                    'private' => 0604,
                ],
                'dir' => [
                    'public' => 0740,
                    'private' => 7604,
                ],
            ])
        ],

        's3' => [

        ]
    ],
];
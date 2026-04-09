<?php

use Vietiso\Core\App;

return [
    'use_polling' => true,

    // Thời gian lặp khi dùng polling
    'interval' => 400,

    'paths' => [
        [
            'path' => join_paths(App::root(), 'modules'),
            'regex' => [
                '^.+\.php$',
                '^.+\.twig$',
            ]
        ],
        [
            'path' => join_paths(App::root(), '.env'),
        ],
        [
            'path' => join_paths(App::root(), 'composer.json'),
        ]
    ]
];
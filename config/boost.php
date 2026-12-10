<?php

return [
    'enabled' => env('BOOST_ENABLED', env('APP_ENV', 'production') === 'local'),
];

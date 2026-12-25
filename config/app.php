<?php

return [
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
];

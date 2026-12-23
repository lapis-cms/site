<?php

declare(strict_types=1);

use Lapis\Middleware\Headers;

use function Tempest\env;

return [
    new Headers([
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'nonce'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'",
        'X-Frame-Options' => 'SAMEORIGIN',
        'Strict-Transport-Security' => 'production' === env('ENVIRONMENT') ? 'max-age=31536000' : 'max-age=300',
    ]),
];

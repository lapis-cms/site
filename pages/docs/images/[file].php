<?php

use App\Docs;
use Lapis\Routing\Get;
use Tempest\Http\Responses\Ok;

return #[Get] function (Docs $docs, string $file) {
    if (! preg_match('/\A[a-z0-9-]+\.webp\z/', $file)) {
        return null;
    }

    $path = $docs->directory() . '/images/' . $file;

    return is_file($path) ? new Ok(file_get_contents($path))
        ->addHeader('Content-Type', 'image/webp')
        ->addHeader('Cache-Control', 'public, max-age=3600') : null;
};

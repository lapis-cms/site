<?php
/**
 * /llms-full.txt: every page of the documentation as one Markdown file, in
 * reading order, for language models that take the whole text at once. The
 * index with links: /llms.txt. A route file (no template).
 */

use App\Docs;
use Lapis\Routing\Get;
use Tempest\Http\Responses\Ok;

return #[Get] function (Docs $docs, $site) {
    $parts = ['# ' . $site->site_name . " documentation\n\n> " . $site->site_description];

    foreach ($docs->pages() as $slug => $page) {
        // One level down, so every page is a section of the one document.
        $parts[] = (string) preg_replace_callback(
            '/^(```.*?^```|#+ )/ms',
            static fn (array $m) => str_starts_with($m[1], '```') ? $m[1] : '#' . $m[1],
            (string) $docs->markdown($slug),
        );
    }

    return new Ok(implode("\n\n---\n\n", $parts) . "\n")
        ->addHeader('Content-Type', 'text/markdown; charset=utf-8')
        ->addHeader('Cache-Control', 'public, max-age=300');
};

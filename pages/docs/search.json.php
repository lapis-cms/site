<?php
/**
 * /docs/search.json: what the search box looks in. Every page, cut at its
 * h2 headings into sections of plain text: the search links to the section
 * that matches and shows a snippet of it. A route file (no template).
 */

use App\Docs;
use Lapis\Routing\Get;
use Tempest\Http\Responses\Json;

return #[Get] function (Docs $docs) {
    // Table cells keep a separator: without it, the end of one cell runs into the next ("global middleware middleware meant").
    $text = static fn (string $html) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace(['#<a[^>]*class="anchor"[^>]*>.*?</a>#s', '#</t[dh]>\s*<t[dh][^>]*>#', '#</(?:p|li|h[1-6]|div|blockquote|pre|tr)>#i'], ['', ' · ', ' '], $html)), ENT_QUOTES | ENT_HTML5)));
    $pages = [];

    foreach ($docs->pages() as $slug => $page) {
        $doc = $docs->page($slug);
        // Before the first h2: the page's own section; then one per h2.
        $parts = preg_split('#(<h2[^>]*\bid="[^"]+"[^>]*>.*?</h2>)#s', $doc['html'], -1, PREG_SPLIT_DELIM_CAPTURE);
        $sections = [['id' => null, 'heading' => null, 'text' => $text($parts[0] ?? '')]];

        for ($i = 1; $i < count($parts); $i += 2) {
            preg_match('#\bid="([^"]+)"#', $parts[$i], $id);
            $sections[] = ['id' => $id[1], 'heading' => $text($parts[$i]), 'text' => $text($parts[$i + 1] ?? '')];
        }

        $pages[] = ['slug' => $slug, 'title' => $doc['title'], 'section' => $doc['section'], 'sections' => $sections];
    }

    return new Json(['pages' => $pages])->addHeader('Cache-Control', 'public, max-age=300');
};

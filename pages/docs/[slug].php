<?php
/**
 * /docs/{slug}: one Markdown file of the package's docs/ folder (App\Docs).
 *
 * - #[Get] loader: the page, or null (404) for a file that does not exist;
 *   title and description go to the browser tab and search engines.
 * - #[Paths]: every docs page for the sitemap.
 * - /docs/{slug}.md: the page's Markdown (Docs::markdown()), linked from /llms.txt.
 * In production the page cache keeps the rendered HTML; ./lapis cache:clear after changing the docs.
 */

use App\Docs;
use Lapis\Routing\Get;
use Lapis\Routing\Paths;
use Tempest\Http\Responses\Ok;

$load = #[Get] function (Docs $docs, string $slug) {
    // /docs/routing.md: the same page as Markdown, for language models (see /llms.txt).
    if (str_ends_with($slug, '.md')) {
        $markdown = $docs->markdown(substr($slug, 0, -3));

        return $markdown === null ? null : new Ok($markdown)
            ->addHeader('Content-Type', 'text/markdown; charset=utf-8')
            ->addHeader('Cache-Control', 'public, max-age=300');
    }

    $doc = $docs->page($slug);

    return $doc === null ? null : [
        'doc' => $doc,
        'nav' => $docs->navigation(),
        'title' => $doc['title'],
        'description' => $doc['description'],
    ];
};

$paths = #[Paths] fn (Docs $docs) => array_map(
    static fn (array $p) => ['slug' => $p['slug'], 'lastmod' => gmdate('Y-m-d', (int) filemtime($p['file']))],
    array_values($docs->pages()),
);
?>
<x-layout :title="$doc['title']">
    <div class="docs">
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="docs-nav">Contents</button>
        <div class="nav-backdrop" hidden></div>
        <x-docs-nav :nav="$nav" :current="$doc['slug']" />
        <main class="doc" id="content" tabindex="-1">
            <p class="doc-section">{{ $doc['section'] }}</p>
            <h1>{{ $doc['title'] }}</h1>
            <div class="prose">{!! $doc['html'] !!}</div>
            <nav class="pager" :if="$doc['previous'] || $doc['next']" aria-label="Previous and next page">
                <a :if="$doc['previous']" class="prev" :href="'/docs/' . $doc['previous']['slug']"><small>Previous</small> {{ $doc['previous']['title'] }}</a>
                <a :if="$doc['next']" class="next" :href="'/docs/' . $doc['next']['slug']"><small>Next</small> {{ $doc['next']['title'] }}</a>
            </nav>
        </main>
        <aside class="toc" :if="count($doc['headings']) > 1" aria-label="On this page">
            <p class="nav-title">On this page</p>
            <ul><li :foreach="$doc['headings'] as $h"><a :href="'#' . $h['id']">{{ $h['text'] }}</a></li></ul>
        </aside>
    </div>
</x-layout>

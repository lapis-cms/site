<?php
/**
 * /llms.txt: the documentation's index for language models (llmstxt.org):
 * a title, a summary, then every page by section, linking to its Markdown
 * (/docs/{slug}.md). "For contributors" goes under "Optional": it is about
 * developing Lapis itself, not building a site. The whole text in one file:
 * /llms-full.txt. A route file (no template).
 */

use App\Docs;
use Lapis\Routing\Get;
use Tempest\Http\Responses\Ok;

return #[Get] function (Docs $docs, $site) {
    $base = $docs->baseUri();
    $text = '# ' . $site->site_name . "\n\n> " . $site->site_description . "\n\n"
        . "A Lapis site is a Composer project. Files in `pages/` define routes. Store reusable Tempest views in `components/`. Use `<x-block>` to let editors change content on the page. "
        . "For documentation matching your installed version, see `vendor/lapis/cms/docs/`. Run `./lapis` to list console commands.\n\n"
        . "The whole documentation in one file: [{$base}/llms-full.txt]({$base}/llms-full.txt)\n";

    foreach ($docs->navigation() as $section => $pages) {
        $text .= "\n## " . (Docs::CONTRIBUTORS === $section ? 'Optional' : $section) . "\n\n";

        foreach ($pages as $page) {
            $summary = $docs->summary($page['slug']);
            $text .= "- [{$page['title']}]({$base}/docs/{$page['slug']}.md)" . ('' !== $summary ? ": {$summary}" : '') . "\n";
        }
    }

    return new Ok($text)
        ->addHeader('Content-Type', 'text/markdown; charset=utf-8')
        ->addHeader('Cache-Control', 'public, max-age=300');
};

<?php

declare(strict_types=1);

namespace App;

use Lapis\Paths;
use Lapis\Settings\Settings;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\StringContainerHelper;
use Tempest\Container\Singleton;
use Tempest\Highlight\CommonMark\HighlightExtension;

/**
 * The Markdown files of the package's docs/ folder as pages: /docs/{slug}.
 * Where the folder is: LAPIS_DOCS_PATH in .env, by default the installed
 * package's own (vendor/lapis/cms/docs: the released package in production,
 * a sibling CMS checkout in the local environment when available).
 *
 * Each file starts with a small front matter block (title, section, order);
 * the navigation comes from it. Links between the files (`routing.md#loaders`)
 * become site links (`/docs/routing#loaders`); links out of docs/ (the
 * changelog, the examples) point to the repository when the setting is set,
 * else they stay plain text.
 *
 * @phpstan-type Entry array{slug: string, title: string, section: string, order: int, file: string}
 */
#[Singleton]
final class Docs
{
    /** The order of the navigation's groups. */
    /** The pages about Lapis itself (releasing, the API review): apart at the end of the navigation, not on the home page. */
    public const string CONTRIBUTORS = 'For contributors';

    public const array SECTIONS = ['Getting started', 'Building a site', 'Data and code', 'Extending', 'Running a site', self::CONTRIBUTORS];

    /** The GitHub alert types the docs use: `> [!NOTE]` and its label. */
    public const array CALLOUTS = ['NOTE' => 'Note', 'TIP' => 'Tip', 'WARNING' => 'Warning'];

    /** Inline code up to this many characters never wraps (longCode()). */
    private const int SHORT_CODE = 30;

    /** @var array<string, array{slug: string, title: string, section: string, order: int, file: string}>|null */
    private ?array $pages = null;

    public function __construct(
        private readonly Paths $paths,
        private readonly Settings $settings,
    ) {}

    public function directory(): string
    {
        $path = (string) \Tempest\env('LAPIS_DOCS_PATH', default: '');
        $checkout = dirname($this->paths->root) . '/packages/cms/docs';

        if ($path === '' && \Tempest\env('ENVIRONMENT') === 'local' && is_file($checkout . '/introduction.md')) {
            return $checkout;
        }

        $path = $path === '' ? $this->paths->root . '/vendor/lapis/cms/docs' : $path;

        return rtrim(str_starts_with($path, '/') ? $path : $this->paths->root . '/' . $path, '/');
    }

    /** @return array<string, Entry> by slug, in reading order */
    public function pages(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }

        $pages = [];

        // Include the site's hands-on guides alongside the installed CMS reference.
        $guides = glob($this->paths->root . '/guides/*.md');
        $reference = glob($this->directory() . '/*.md');
        $files = array_merge($guides === false ? [] : $guides, $reference === false ? [] : $reference);

        foreach ($files as $file) {
            $slug = basename($file, '.md');
            [$meta] = self::split((string) file_get_contents($file));
            $pages[$slug] = [
                'slug' => $slug,
                'title' => $meta['title'] ?? ucfirst(str_replace('-', ' ', $slug)),
                'section' => $meta['section'] ?? self::CONTRIBUTORS,
                'order' => (int) ($meta['order'] ?? 100),
                'file' => $file,
            ];
        }

        uasort(
            $pages,
            static fn (array $a, array $b) => [self::sectionIndex($a['section']), $a['order'], $a['title']] <=> [self::sectionIndex($b['section']), $b['order'], $b['title']],
        );

        return $this->pages = $pages;
    }

    /** @return array<string, list<array>> section => pages */
    public function navigation(): array
    {
        $groups = [];

        foreach ($this->pages() as $page) {
            $groups[$page['section']][] = $page;
        }

        return $groups;
    }

    /**
     * One page, rendered: its HTML, the headings for the contents list, the
     * pages before and after it. Null for an unknown slug.
     *
     * @return array{slug: string, title: string, section: string, order: int, file: string, html: string, headings: list<array{id: string, text: string}>, previous: ?Entry, next: ?Entry, description: string}|null
     */
    public function page(string $slug): ?array
    {
        $pages = $this->pages();

        if (! array_key_exists($slug, $pages)) {
            return null;
        }

        [, $markdown] = self::split((string) file_get_contents($pages[$slug]['file']));
        // The title comes from the front matter; the file's own "# Title" is for reading it on GitHub.
        $markdown = (string) preg_replace('/\A\s*# [^\n]*\n/', '', $markdown);
        $html = self::longCode(self::callouts($this->converter()->convert($markdown)->getContent()));

        // The contents list: the h2 headings with the ids CommonMark gave them.
        $found = [];
        preg_match_all('#<h2[^>]*\bid="([^"]+)"[^>]*>(.*?)</h2>#s', $html, $found, PREG_SET_ORDER);
        $headings = array_map(static fn (array $h) => [
            'id' => $h[1],
            'text' => trim(html_entity_decode(strip_tags(preg_replace('#<a[^>]*class="anchor"[^>]*>.*?</a>#s', '', $h[2])), ENT_QUOTES)),
        ], $found);

        $slugs = array_keys($pages);
        $index = (int) array_search($slug, $slugs, true); // there: checked above

        return [
            ...$pages[$slug],
            'html' => $html,
            'headings' => $headings,
            'previous' => $index > 0 ? $pages[$slugs[$index - 1]] : null,
            'next' => $pages[$slugs[$index + 1] ?? ''] ?? null,
            'description' => $this->summary($slug),
        ];
    }

    /**
     * One page as Markdown, for language models (/docs/{slug}.md, llms.txt):
     * the file without its front matter, a "# Title" on top, links between
     * the files pointing to their .md addresses, links out of docs/ to the
     * repository. Null for an unknown slug.
     */
    public function markdown(string $slug): ?string
    {
        $pages = $this->pages();

        if (! array_key_exists($slug, $pages)) {
            return null;
        }

        [, $markdown] = self::split((string) file_get_contents($pages[$slug]['file']));
        $markdown = (string) preg_replace('/\A\s*# [^\n]*\n/', '', $markdown);
        $base = $this->baseUri();
        $markdown = (string) preg_replace('~(!\[[^\]]*\]\()images/([a-z0-9-]+\.webp)\)~', '${1}' . $base . '/docs/images/$2)', $markdown);
        $repository = rtrim((string) $this->settings->get('repository', ''), '/');

        $markdown = (string) preg_replace_callback(
            '/\]\(([a-z0-9-]+)\.md(#[^)\s]*)?\)/',
            static fn (array $m) => array_key_exists($m[1], $pages) ? "]({$base}/docs/{$m[1]}.md" . ($m[2] ?? '') . ')' : $m[0],
            $markdown,
        );
        $markdown = (string) preg_replace_callback(
            '/\[([^\]]+)\]\(\.\.\/([^)\s]+)\)/',
            static fn (array $m) => $repository !== '' ? "[{$m[1]}]({$repository}/blob/main/{$m[2]})" : $m[1],
            $markdown,
        );

        return '# ' . $pages[$slug]['title'] . "\n\n> " . $this->summary($slug) . "\n\n" . ltrim($markdown);
    }

    /** The page's first paragraph as plain text (the llms.txt index uses it). */
    public function summary(string $slug): string
    {
        $pages = $this->pages();

        if (! array_key_exists($slug, $pages)) {
            return '';
        }

        [$meta, $markdown] = self::split((string) file_get_contents($pages[$slug]['file']));

        if (($meta['description'] ?? '') !== '') {
            return $meta['description'];
        }

        return self::description((string) preg_replace('/\A\s*# [^\n]*\n/', '', $markdown));
    }

    /** BASE_URI without a trailing slash; empty: links stay relative to the site. */
    public function baseUri(): string
    {
        return rtrim((string) \Tempest\env('BASE_URI', ''), '/');
    }

    /**
     * GitHub's alerts (`> [!NOTE]` on the first line of a quote) as asides:
     * GitHub shows the Markdown the same way, CommonMark only as a quote.
     */
    private static function callouts(string $html): string
    {
        return (string) preg_replace_callback(
            '#<blockquote>\s*<p>\[!(' . implode('|', array_keys(self::CALLOUTS)) . ')\](?:\s*</p>\s*<p>|\s*)(.*?)</blockquote>#s',
            static fn (array $m) => (
                '<aside class="callout callout-' . strtolower($m[1]) . '" role="note"><p class="callout-title">' . self::CALLOUTS[$m[1]] . "</p>\n<p>" . $m[2] . '</aside>'
            ),
            $html,
        );
    }

    /**
     * Inline code stays on one line (`<x-importmap>` would break after the
     * hyphen, `#[Query]` after the #); a span too long for that (a command,
     * a call with arguments) is marked "long" and may wrap.
     */
    private static function longCode(string $html): string
    {
        return (string) preg_replace_callback(
            '#<code>(.*?)</code>#s',
            static fn (array $m) => mb_strlen(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5)) > self::SHORT_CODE ? '<code class="long">' . $m[1] . '</code>' : $m[0],
            $html,
        );
    }

    /** The first paragraph, as plain text: the page's description when its front matter has none. */
    private static function description(string $markdown): string
    {
        $blocks = preg_split('/\n\s*\n/', $markdown);

        foreach ($blocks === false ? [] : $blocks as $block) {
            $block = trim($block);

            if ($block !== '' && ! preg_match('/^(#|```|[-*|>]|\d+\.)/', $block)) {
                // Code spans keep their text, tags too (`<x-block>`); raw HTML elsewhere goes.
                $code = [];
                $block = (string) preg_replace_callback(
                    '/`([^`]+)`/',
                    static function (array $m) use (&$code): string {
                        $code[] = $m[1];

                        return "\u{E000}" . (count($code) - 1) . "\u{E001}";
                    },
                    $block,
                );
                $text = strip_tags((string) preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $block));
                $text = (string) preg_replace_callback('/\x{E000}(\d+)\x{E001}/u', static fn (array $m) => $code[(int) $m[1]], $text);
                $text = trim((string) preg_replace('/\s+/', ' ', $text));

                return mb_strimwidth($text, 0, 158, '…');
            }
        }

        return '';
    }

    private function converter(): MarkdownConverter
    {
        $environment = new Environment([
            // The docs show templates in code; raw HTML in the text is shown, not run.
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'heading_permalink' => [
                'apply_id_to_heading' => true,
                'id_prefix' => '',
                'fragment_prefix' => '',
                'symbol' => '#',
                'aria_hidden' => true,
                'html_class' => 'anchor',
                'title' => 'Link to this section',
            ],
            // A wrapper scrolls wide tables, so the table itself keeps display: table (and its semantics).
            'table' => ['wrap' => ['enabled' => true, 'tag' => 'div', 'attributes' => ['class' => 'table-wrap']]],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new HighlightExtension());

        $repository = rtrim((string) $this->settings->get('repository', ''), '/');
        $pages = $this->pages();

        $environment->addEventListener(DocumentParsedEvent::class, static function (DocumentParsedEvent $event) use ($repository, $pages): void {
            $walker = $event->getDocument()->walker();

            while ($step = $walker->next()) {
                $node = $step->getNode();

                if (! $step->isEntering()) {
                    continue;
                }

                if (! $node instanceof Link) {
                    continue;
                }

                $url = $node->getUrl();

                // docs/x.md#part → /docs/x#part
                if (preg_match('/^([a-z0-9-]+)\.md(#.*)?$/', $url, $m) && array_key_exists($m[1], $pages)) {
                    $node->setUrl('/docs/' . $m[1] . ($m[2] ?? ''));

                    continue;
                }

                // Out of docs/: to the repository, or plain text.
                if (str_starts_with($url, '../')) {
                    if ($repository !== '') {
                        $node->setUrl($repository . '/blob/main/' . substr($url, 3));
                    } else {
                        $text = new Text(StringContainerHelper::getChildText($node));
                        $node->replaceWith($text);
                    }
                }
            }
        });

        return new MarkdownConverter($environment);
    }

    /** @return array{0: array<string, string>, 1: string} [front matter, Markdown] */
    private static function split(string $text): array
    {
        $m = [];

        if (! preg_match('/\A---\n(.*?)\n---\n/s', $text, $m)) {
            return [[], $text];
        }

        $meta = [];

        foreach (explode("\n", $m[1]) as $line) {
            $kv = [];

            if (! preg_match('/^([a-z]+):\s*(.*)$/', $line, $kv)) {
                continue;
            }

            $meta[$kv[1]] = trim($kv[2]);
        }

        return [$meta, substr($text, strlen($m[0]))];
    }

    private static function sectionIndex(string $section): int
    {
        $index = array_search($section, self::SECTIONS, true);

        return $index === false ? count(self::SECTIONS) : $index;
    }
}

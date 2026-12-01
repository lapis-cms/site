<?php

declare(strict_types=1);

namespace App;

use JsonException;
use Lapis\Assets\HttpFetcher;
use Lapis\Paths;
use Lapis\Settings\Settings;
use RuntimeException;
use Tempest\Container\Singleton;
use Throwable;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_unique;
use function array_values;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function glob;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_int;
use function is_numeric;
use function is_string;
use function json_decode;
use function json_encode;
use function mb_strtolower;
use function mkdir;
use function preg_split;
use function rename;
use function rtrim;
use function sort;
use function str_contains;
use function str_starts_with;
use function strcasecmp;
use function strtolower;
use function tempnam;
use function time;
use function trim;
use function unlink;
use function usort;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const PREG_SPLIT_NO_EMPTY;

/**
 * The plugin directory shown on /plugins.
 *
 * Reads the compiled registry feed (`registry.json`) from LAPIS_PLUGINS_PATH,
 * a sibling `../plugins` checkout while developing, or the remote registry URL
 * cached in storage/cache/plugins.json (refreshed every 6 hours or via
 * `./lapis plugins:sync`).
 *
 * @phpstan-type PluginEntry array{
 *     package: string,
 *     vendor: string,
 *     name: string,
 *     official: bool,
 *     title: string,
 *     category: string,
 *     summary: string,
 *     extends: list<string>,
 *     repository: ?string,
 *     docs: ?string,
 *     demo: ?string,
 *     packagist: string,
 *     version: ?string,
 *     lapis: ?string,
 *     php: ?string,
 *     license: ?string,
 *     downloads: ?int,
 *     abandoned: bool|string,
 *     updated_at: ?string,
 *     keywords: list<string>,
 * }
 */
#[Singleton]
final class Plugins
{
    public const string DEFAULT_URL = 'https://lapis-cms.github.io/plugins/registry.json';

    public const int CACHE_TTL = 21_600;

    public const int PER_PAGE = 6;

    /** @var array<string, string> */
    public const array CATEGORIES = [
        'content' => 'Content & blocks',
        'seo' => 'Search & SEO',
        'privacy' => 'Privacy & stats',
        'frontend' => 'Frontend & build',
        'editor' => 'Editor & workflow',
        'integrations' => 'Integrations',
    ];

    /** @var array<string, string> */
    public const array EXTENDS_LABELS = [
        'block' => 'Block',
        'panel' => 'Panel',
        'settings' => 'Settings',
        'table' => 'Table',
        'page' => 'Page',
        'component' => 'Component',
        'middleware' => 'Middleware',
        'editor' => 'Editor module',
        'events' => 'Events',
        'command' => 'Console',
        'page-type' => 'Page type',
    ];

    /** @var list<PluginEntry>|null */
    private ?array $entries = null;

    public function __construct(
        private readonly Paths $paths,
        private readonly HttpFetcher $http,
        private readonly Settings $settings,
    ) {}

    /** @return list<PluginEntry> */
    public function all(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $localPath = trim((string) \Tempest\env('LAPIS_PLUGINS_PATH', default: ''));
        if ($localPath !== '') {
            $resolved = str_starts_with($localPath, '/') ? $localPath : $this->paths->root . '/' . $localPath;

            return $this->entries = $this->loadFromPath($resolved);
        }

        $remoteEnv = trim((string) \Tempest\env('LAPIS_PLUGINS_URL', default: ''));
        $sibling = dirname($this->paths->root) . '/plugins';
        if ($remoteEnv === '' && is_dir($sibling)) {
            $local = $this->loadFromPath($sibling);
            if ($local !== []) {
                return $this->entries = $local;
            }
        }

        return $this->entries = $this->loadFromCacheOrRemote();
    }

    /**
     * Fetches the remote registry feed and writes it to the local cache.
     *
     * @throws RuntimeException when the feed cannot be downloaded or parsed
     */
    public function sync(): int
    {
        $raw = $this->http->get($this->remoteUrl());
        $entries = $this->decodeRegistry($raw);

        $cacheFile = $this->cacheFile();
        $dir = dirname($cacheFile);

        if (! is_dir($dir) && ! mkdir($dir, 0o775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create plugin cache directory: {$dir}");
        }

        try {
            $encoded = json_encode(
                ['version' => 1, 'plugins' => $entries],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode plugin cache: ' . $e->getMessage(), previous: $e);
        }

        $tmp = tempnam($dir, 'plugins-');
        if ($tmp === false || file_put_contents($tmp, $encoded . "\n") === false) {
            if ($tmp !== false && is_file($tmp)) {
                @unlink($tmp);
            }
            throw new RuntimeException("Cannot write plugin cache file: {$cacheFile}");
        }

        if (! rename($tmp, $cacheFile)) {
            @unlink($tmp);
            throw new RuntimeException("Cannot move plugin cache into place: {$cacheFile}");
        }

        $this->entries = $entries;

        return count($entries);
    }

    /** @return array<string, string> */
    public function categories(): array
    {
        $present = [];

        foreach ($this->all() as $entry) {
            $present[$entry['category']] = true;
        }

        $out = [];
        foreach (self::CATEGORIES as $key => $label) {
            if (! array_key_exists($key, $present)) {
                continue;
            }

            $out[$key] = $label;
        }

        return $out;
    }

    public function hasCommunity(): bool
    {
        foreach ($this->all() as $entry) {
            if (! $entry['official']) {
                return true;
            }
        }

        return false;
    }

    /** @return list<PluginEntry> */
    public function filter(?string $category = null, ?string $source = null, ?string $query = null): array
    {
        $validCategory = $category !== null && array_key_exists($category, self::CATEGORIES) ? $category : null;
        $validSource = $source === 'official' || $source === 'community' ? $source : null;
        $rawTerms = preg_split('/\s+/u', mb_strtolower(trim((string) $query)), -1, PREG_SPLIT_NO_EMPTY);
        $terms = is_array($rawTerms) ? $rawTerms : [];

        $out = [];

        foreach ($this->all() as $entry) {
            if ($validCategory !== null && $entry['category'] !== $validCategory) {
                continue;
            }

            if ($validSource === 'official' && ! $entry['official']) {
                continue;
            }

            if ($validSource === 'community' && $entry['official']) {
                continue;
            }

            if ($terms !== [] && ! self::matchesTerms($entry, $terms)) {
                continue;
            }

            $out[] = $entry;
        }

        return $out;
    }

    /**
     * @param PluginEntry $entry
     * @param list<string> $terms
     */
    private static function matchesTerms(array $entry, array $terms): bool
    {
        $haystack = mb_strtolower(implode(' ', [
            $entry['title'],
            $entry['package'],
            $entry['summary'],
            self::CATEGORIES[$entry['category']] ?? $entry['category'],
            ...$entry['keywords'],
            ...$entry['extends'],
        ]));

        foreach ($terms as $term) {
            if (! str_contains($haystack, $term)) {
                return false;
            }
        }

        return true;
    }

    public function repositoryUrl(): string
    {
        return trim((string) $this->settings->get('plugins_repository', ''));
    }

    public function submitUrl(): string
    {
        $repo = $this->repositoryUrl();

        return $repo !== '' ? rtrim($repo, '/') . '/issues/new?template=submit-plugin.yml' : '';
    }

    public function remoteUrl(): string
    {
        $url = trim((string) \Tempest\env('LAPIS_PLUGINS_URL', default: ''));

        return $url !== '' ? $url : self::DEFAULT_URL;
    }

    public function cacheFile(): string
    {
        return $this->paths->root . '/storage/cache/plugins.json';
    }

    /** @return list<PluginEntry> */
    private function loadFromCacheOrRemote(): array
    {
        $cacheFile = $this->cacheFile();
        $stale = null;

        if (is_file($cacheFile)) {
            $raw = file_get_contents($cacheFile);
            if ($raw !== false) {
                try {
                    $stale = $this->decodeRegistry($raw);
                } catch (RuntimeException) {
                    $stale = null;
                }
            }

            $mtime = filemtime($cacheFile);
            if ($stale !== null && $mtime !== false && (time() - $mtime) < self::CACHE_TTL) {
                return $stale;
            }
        }

        try {
            $this->sync();

            return $this->entries ?? [];
        } catch (Throwable) {
            return $stale ?? [];
        }
    }

    /** @return list<PluginEntry> */
    private function loadFromPath(string $path): array
    {
        if (is_file($path)) {
            $raw = file_get_contents($path);
            if ($raw === false) {
                return [];
            }

            try {
                return $this->decodeRegistry($raw);
            } catch (RuntimeException) {
                return [];
            }
        }

        if (! is_dir($path)) {
            return [];
        }

        $distFeed = rtrim($path, '/') . '/dist/registry.json';
        if (is_file($distFeed)) {
            $raw = file_get_contents($distFeed);
            $decoded = $raw !== false ? $this->tryDecodeRegistry($raw) : null;
            if ($decoded !== null) {
                return $decoded;
            }
        }

        $files = glob(rtrim($path, '/') . '/plugins/*/*.json');
        if ($files === false) {
            return [];
        }

        sort($files);
        $rawList = [];

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }

            $raw = file_get_contents($file);
            if ($raw === false) {
                continue;
            }

            try {
                /** @var mixed $decoded */
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                continue;
            }

            if (is_array($decoded)) {
                $rawList[] = $decoded;
            }
        }

        return $this->normalizeList($rawList);
    }

    /**
     * @return list<PluginEntry>|null
     */
    private function tryDecodeRegistry(string $raw): ?array
    {
        try {
            return $this->decodeRegistry($raw);
        } catch (RuntimeException) {
            return null;
        }
    }

    /**
     * @return list<PluginEntry>
     *
     * @throws RuntimeException
     */
    private function decodeRegistry(string $raw): array
    {
        try {
            /** @var mixed $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Invalid plugin registry JSON: ' . $e->getMessage(), previous: $e);
        }

        if (! is_array($decoded) || ! is_array($decoded['plugins'] ?? null)) {
            throw new RuntimeException('Plugin registry JSON must contain a plugins array.');
        }

        return $this->normalizeList($decoded['plugins']);
    }

    /**
     * @param array<array-key, mixed> $items
     * @return list<PluginEntry>
     */
    private function normalizeList(array $items): array
    {
        $entries = [];

        /** @var mixed $item */
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $entry = self::normalizeEntry($item);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        usort($entries, static function (array $a, array $b): int {
            if ($a['official'] !== $b['official']) {
                return $b['official'] <=> $a['official'];
            }

            if (! $a['official']) {
                $dl = ($b['downloads'] ?? 0) <=> ($a['downloads'] ?? 0);
                if ($dl !== 0) {
                    return $dl;
                }
            }

            return strcasecmp($a['title'], $b['title']);
        });

        return $entries;
    }

    /**
     * @param array<array-key, mixed> $item
     * @return ?PluginEntry
     */
    private static function normalizeEntry(array $item): ?array
    {
        $package = trim(is_string($item['package'] ?? null) ? $item['package'] : '');
        $title = trim(is_string($item['title'] ?? null) ? $item['title'] : '');
        $category = trim(is_string($item['category'] ?? null) ? $item['category'] : '');
        $summary = trim(is_string($item['summary'] ?? null) ? $item['summary'] : '');

        if ($package === '' || ! str_contains($package, '/') || $title === '' || $summary === '') {
            return null;
        }

        if (! array_key_exists($category, self::CATEGORIES)) {
            return null;
        }

        [$vendor, $name] = explode('/', $package, 2);

        /** @var list<string> $extends */
        $extends = [];
        if (is_array($item['extends'] ?? null)) {
            /** @var mixed $ext */
            foreach ($item['extends'] as $ext) {
                if (! is_string($ext)) {
                    continue;
                }
                if (! array_key_exists($ext, self::EXTENDS_LABELS) || in_array($ext, $extends, true)) {
                    continue;
                }

                $extends[] = $ext;
            }
        }

        $keywords = [];
        if (is_array($item['keywords'] ?? null)) {
            $keywords = array_values(array_unique(array_filter(
                array_map(static fn (mixed $kw): string => is_string($kw) ? strtolower(trim($kw)) : '', $item['keywords']),
                static fn (string $kw): bool => $kw !== '' && ! in_array($kw, ['lapis', 'lapis-plugin', 'cms'], true),
            )));
        }

        $downloads = null;
        if (is_int($item['downloads'] ?? null)) {
            $downloads = $item['downloads'];
        } elseif (is_numeric($item['downloads'] ?? null)) {
            $downloads = (int) $item['downloads'];
        }

        return [
            'package' => $package,
            'vendor' => $vendor,
            'name' => $name,
            'official' => $vendor === 'lapis',
            'title' => $title,
            'category' => $category,
            'summary' => $summary,
            'extends' => $extends,
            'repository' => self::optionalString($item['repository'] ?? null),
            'docs' => self::optionalString($item['docs'] ?? null),
            'demo' => self::optionalString($item['demo'] ?? null),
            'packagist' => self::optionalString($item['packagist'] ?? null) ?? "https://packagist.org/packages/{$package}",
            'version' => self::optionalString($item['version'] ?? null),
            'lapis' => self::optionalString($item['lapis'] ?? null),
            'php' => self::optionalString($item['php'] ?? null),
            'license' => self::optionalString($item['license'] ?? null),
            'downloads' => $downloads,
            'abandoned' => self::normalizeAbandoned($item['abandoned'] ?? false),
            'updated_at' => self::optionalString($item['updated_at'] ?? null),
            'keywords' => $keywords,
        ];
    }

    private static function normalizeAbandoned(mixed $value): bool|string
    {
        if (is_string($value) && $value !== '') {
            return $value;
        }

        return $value === true;
    }

    private static function optionalString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}

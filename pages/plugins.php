<?php
/**
 * /plugins: the plugin directory (App\Plugins).
 *
 * Lists official and community Composer plugins from the registry feed with
 * server-side pagination ($cms->paginate() and <x-pagination>), category/source
 * filters, progressive live keyword filtering and one-click copy for
 * `composer require`.
 */

use App\Plugins;
use Lapis\Routing\Get;
use Lapis\View\Cms;

$load = #[Get] function (Plugins $plugins, Cms $cms) {
    $categories = $plugins->categories();
    $hasCommunity = $plugins->hasCommunity();
    $totalAll = count($plugins->all());

    $rawCategory = $cms->query('category');
    $activeCategory = is_string($rawCategory) && array_key_exists($rawCategory, $categories) ? $rawCategory : null;

    $rawSource = $cms->query('source');
    $activeSource = $hasCommunity && ($rawSource === 'official' || $rawSource === 'community') ? $rawSource : null;

    $rawQuery = $cms->query('q');
    $query = is_string($rawQuery) ? trim($rawQuery) : '';

    $filtered = $plugins->filter($activeCategory, $activeSource, $query);
    $paginated = $cms->paginate($filtered, perPage: Plugins::PER_PAGE);

    $filterUrl = static function (?string $category, ?string $source, string $q): string {
        $params = array_filter([
            'category' => $category,
            'source' => $source,
            'q' => $q !== '' ? $q : null,
        ], static fn (?string $v): bool => $v !== null);

        return $params === [] ? '/plugins' : '/plugins?' . http_build_query($params);
    };

    $countText = static function (\Tempest\Support\Paginator\PaginatedData $page): string {
        if ($page->totalItems === 0) {
            return '0 plugins';
        }

        if ($page->totalPages > 1) {
            $from = $page->offset + 1;
            $to = $page->offset + $page->count;

            return "{$from}–{$to} of {$page->totalItems} plugins";
        }

        return $page->totalItems === 1 ? '1 plugin' : "{$page->totalItems} plugins";
    };

    return [
        'paginated' => $paginated,
        'totalAll' => $totalAll,
        'categories' => $categories,
        'hasCommunity' => $hasCommunity,
        'activeCategory' => $activeCategory,
        'activeSource' => $activeSource,
        'query' => $query,
        'hasFilters' => $activeCategory !== null || $activeSource !== null || $query !== '',
        'countText' => $countText($paginated),
        'filterUrl' => $filterUrl,
        'submitUrl' => $plugins->submitUrl(),
        'repositoryUrl' => $plugins->repositoryUrl(),
        'extendsLabels' => Plugins::EXTENDS_LABELS,
        'title' => 'Plugins',
        'description' => 'Find official and community plugins for Lapis CMS and install them with Composer.',
    ];
};
?>
<x-layout title="Plugins">
    <main class="home plugins-page" id="content" tabindex="-1">
        <section class="plugins-head">
            <x-block name="plugins_title" tag="h1">Plugins</x-block>
            <x-block name="plugins_lead" tag="p" class="lead">Choose a plugin and copy its install command. Run the command in your project folder. Lapis detects the plugin automatically.</x-block>
            <div class="hero-actions">
                <?php if ($submitUrl !== ''): ?>
                    <a class="button" href="<?= htmlspecialchars($submitUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Submit a plugin</a>
                <?php endif; ?>
                <a class="quiet-link" href="/docs/plugins">Build a plugin →</a>
                <?php if ($repositoryUrl !== ''): ?>
                    <a class="quiet-link" href="<?= htmlspecialchars($repositoryUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Registry on GitHub</a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($totalAll > 0): ?>
            <section class="plugins-controls" aria-label="Filter plugins">
                <div class="plugin-chips" role="group" aria-label="Category">
                    <a class="plugin-chip" href="<?= htmlspecialchars($filterUrl(null, $activeSource, $query), ENT_QUOTES, 'UTF-8') ?>"<?= $activeCategory === null ? ' aria-current="true"' : '' ?>>All</a>
                    <?php foreach ($categories as $key => $label): ?>
                        <a class="plugin-chip" href="<?= htmlspecialchars($filterUrl($key, $activeSource, $query), ENT_QUOTES, 'UTF-8') ?>"<?= $activeCategory === $key ? ' aria-current="true"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </div>

                <?php if ($hasCommunity): ?>
                    <div class="plugin-chips" role="group" aria-label="Source">
                        <a class="plugin-chip" href="<?= htmlspecialchars($filterUrl($activeCategory, null, $query), ENT_QUOTES, 'UTF-8') ?>"<?= $activeSource === null ? ' aria-current="true"' : '' ?>>All</a>
                        <a class="plugin-chip" href="<?= htmlspecialchars($filterUrl($activeCategory, 'official', $query), ENT_QUOTES, 'UTF-8') ?>"<?= $activeSource === 'official' ? ' aria-current="true"' : '' ?>>Official</a>
                        <a class="plugin-chip" href="<?= htmlspecialchars($filterUrl($activeCategory, 'community', $query), ENT_QUOTES, 'UTF-8') ?>"<?= $activeSource === 'community' ? ' aria-current="true"' : '' ?>>Community</a>
                    </div>
                <?php endif; ?>

                <form class="plugins-search" method="get" action="/plugins" role="search">
                    <?php if ($activeCategory !== null): ?>
                        <input type="hidden" name="category" value="<?= htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <?php if ($activeSource !== null): ?>
                        <input type="hidden" name="source" value="<?= htmlspecialchars($activeSource, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <label class="visually-hidden" for="plugins-filter">Search plugins</label>
                    <input
                        id="plugins-filter"
                        class="plugins-filter"
                        type="search"
                        name="q"
                        value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Search plugins…"
                        autocomplete="off"
                        spellcheck="false"
                    >
                </form>

                <p class="plugins-count" data-plugins-count><?= htmlspecialchars($countText, ENT_QUOTES, 'UTF-8') ?></p>
            </section>

            <div id="plugins-results">
                <?php if ($paginated->isNotEmpty): ?>
                    <section class="plugins-grid" aria-label="Available plugins">
                        <?php foreach ($paginated->data as $p): ?>
                            <?php
                            $installCmd = 'composer require ' . $p['package'];
                            $docsUrl = $p['docs'];
                            $repoUrl = $p['repository'];
                            $showDocs = $docsUrl !== null && $docsUrl !== $repoUrl;
                            ?>
                            <article class="plugin-card">
                                <div class="plugin-card-head">
                                    <div class="plugin-title-row">
                                        <h2><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                        <?php if ($p['official']): ?>
                                            <span class="plugin-badge official">Official</span>
                                        <?php else: ?>
                                            <span class="plugin-badge"><?= htmlspecialchars($p['vendor'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <?php if ($p['abandoned'] !== false): ?>
                                            <span class="plugin-badge abandoned">Abandoned</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($p['version'] !== null || $p['lapis'] !== null): ?>
                                        <p class="plugin-meta">
                                            <?php if ($p['version'] !== null): ?>
                                                <span><?= htmlspecialchars($p['version'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <?php if ($p['lapis'] !== null): ?>
                                                <span>lapis/cms <?= htmlspecialchars($p['lapis'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <p class="plugin-summary"><?= htmlspecialchars($p['summary'], ENT_QUOTES, 'UTF-8') ?></p>

                                <?php if ($p['extends'] !== []): ?>
                                    <ul class="plugin-tags" aria-label="Extension points">
                                        <?php foreach ($p['extends'] as $ext): ?>
                                            <li><?= htmlspecialchars($extendsLabels[$ext] ?? $ext, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <div class="plugin-install">
                                    <code><?= htmlspecialchars($installCmd, ENT_QUOTES, 'UTF-8') ?></code>
                                    <button
                                        type="button"
                                        class="plugin-copy"
                                        data-copy="<?= htmlspecialchars($installCmd, ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="Copy install command for <?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>"
                                    >Copy</button>
                                </div>

                                <div class="plugin-links">
                                    <?php if ($showDocs): ?>
                                        <a href="<?= htmlspecialchars($docsUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Docs</a>
                                    <?php endif; ?>
                                    <?php if ($repoUrl !== null): ?>
                                        <a href="<?= htmlspecialchars($repoUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Source</a>
                                    <?php elseif ($docsUrl !== null && ! $showDocs): ?>
                                        <a href="<?= htmlspecialchars($docsUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Docs</a>
                                    <?php endif; ?>
                                    <a href="<?= htmlspecialchars($p['packagist'], ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Packagist</a>
                                    <?php if ($p['demo'] !== null): ?>
                                        <a href="<?= htmlspecialchars($p['demo'], ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Demo</a>
                                    <?php endif; ?>
                                    <?php if ($p['downloads'] !== null && $p['downloads'] > 0): ?>
                                        <span class="plugin-downloads"><?= htmlspecialchars(number_format($p['downloads']), ENT_QUOTES, 'UTF-8') ?> downloads</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>

                    <x-pagination :pages="$paginated" class="plugins-pagination" />
                <?php else: ?>
                    <div class="plugins-empty">
                        <p>No plugins match these filters.</p>
                        <?php if ($hasFilters): ?>
                            <a class="plugins-reset" href="/plugins">Reset filters</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="plugins-empty">
                <p>We could not load the plugin directory. Try again later.</p>
                <?php if ($repositoryUrl !== ''): ?>
                    <a class="quiet-link" href="<?= htmlspecialchars($repositoryUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Browse the registry on GitHub →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <section class="plugins-submit" aria-label="Submit a plugin">
            <h2>Share your plugin</h2>
            <p>Add <code>lapis/cms</code> as a dependency and publish your package on Packagist. Then use the submission form or open a pull request with a file at <code>plugins/&lt;vendor&gt;/&lt;package&gt;.json</code>. The directory updates versions, compatibility and download counts daily.</p>
            <div class="plugins-submit-actions">
                <?php if ($submitUrl !== ''): ?>
                    <a class="button" href="<?= htmlspecialchars($submitUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Open the submission form</a>
                <?php endif; ?>
                <?php if ($repositoryUrl !== ''): ?>
                    <a class="quiet-link" href="<?= htmlspecialchars($repositoryUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener">Open a pull request →</a>
                <?php endif; ?>
                <a class="quiet-link" href="/docs/plugins">Read the plugin guide →</a>
            </div>
        </section>
    </main>
</x-layout>

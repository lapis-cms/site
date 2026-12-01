<?php
/**
 * The frame: the lapis bar on top (like the editor's toolbar, the same
 * stone), then the page. <x-layout title="…"> … </x-layout>
 * Read attributes from $attributes only (see docs/tempest-workarounds.md).
 */
$__title = null;
foreach ($attributes ?? [] as $__key => $__value) {
    if ($__key === 'title') {
        $__title = $__value . ' – ' . $site->site_name;
    }
}
$__repository = (string) $site->get('repository', '');
?>
<html :lang="$cms->locale()">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :title="$__title" />
    <link rel="icon" :href="$cms->asset('images/lapis-stone.svg')" type="image/svg+xml">
    <x-importmap />
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<header class="bar">
    <div class="bar-inner">
        <a class="brand" href="/"><span class="stone" aria-hidden="true"></span>Lapis <span class="brand-sub">Docs</span></a>
        <div class="search" role="search">
            <label class="visually-hidden" for="search-input">Search the documentation</label>
            <input id="search-input" class="search-input" type="search" role="combobox" placeholder="Search the docs" autocomplete="off" spellcheck="false" aria-controls="search-results" aria-expanded="false" aria-autocomplete="list" aria-keyshortcuts="Control+K Meta+K">
            <kbd class="search-key" aria-hidden="true">Ctrl K</kbd>
            <div class="search-panel" hidden>
                <ul id="search-results" class="search-results" role="listbox" aria-label="Results"></ul>
                <p class="search-empty" hidden></p>
            </div>
        </div>
        <nav class="bar-nav" aria-label="Site">
            <a href="/docs/introduction" :aria-current="str_starts_with($page->path, 'docs') ? 'page' : null">Documentation</a>
            <a href="/plugins" :aria-current="$page->path === 'plugins' ? 'page' : null">Plugins</a>
            <a :if="$__repository !== ''" :href="$__repository" rel="noopener">Source</a>
        </nav>
    </div>
</header>
<x-slot />
<footer class="foot">
    <div class="foot-inner">
        <x-block name="footer" global>Lapis is open source. This site is built with Lapis: its pages are the Markdown files in the package's docs folder.</x-block>
        <div class="foot-links">
            <a class="foot-source" href="/plugins">Plugins</a>
            <a :if="$__repository !== ''" class="foot-source" :href="$__repository">Source</a>
        </div>
    </div>
</footer>
<div id="status" class="visually-hidden" role="status"></div>
</body>
</html>

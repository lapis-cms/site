<?php
/**
 * The home page: what Lapis is, how to start, and the documentation by
 * topic (from App\Docs). The words are editable blocks, like on any Lapis site.
 */
$nav = \Tempest\Container\get(\App\Docs::class)->navigation();
unset($nav[\App\Docs::CONTRIBUTORS]);
?>
<x-layout>
    <main class="home" id="content" tabindex="-1">
        <section class="hero">
            <div class="hero-text">
                <x-block name="hero_title" tag="h1">Edit the site where it is.</x-block>
                <x-block name="hero_lead" tag="p" class="lead">Lapis is a PHP CMS without an admin area. The files in pages/ are the routes; editors sign in and change text and images on the pages themselves, with drafts, history and a toolbar at the bottom edge.</x-block>
                <div class="hero-actions">
                    <a class="button" href="/docs/installation">Get started</a>
                    <a class="quiet-link" href="/docs/introduction">Read the introduction →</a>
                    <a class="quiet-link" href="/plugins">Browse plugins →</a>
                </div>
            </div>
            <figure class="terminal" aria-label="A new site in two commands">
                <pre><code><span class="prompt">$</span> composer create-project lapis/app my-site
<span class="prompt">$</span> cd my-site &amp;&amp; php -S localhost:8000 -t public/
<span class="muted">→ http://localhost:8000/_lapis/login</span></code></pre>
            </figure>
        </section>

        <section class="facts" aria-label="What it is made of">
            <div><strong>Files are routes</strong><span>pages/blog/[slug].php is /blog/anything, with loaders, forms and JSON in the same file.</span></div>
            <div><strong>Editing on the page</strong><span>Blocks, lists and images in your own markup; drafts until published.</span></div>
            <div><strong>SQLite, no build</strong><span>One database file, an import map instead of a bundler, plain PHP hosting.</span></div>
            <div><strong>Built on Tempest</strong><span>Its container, router, views and console; your own PHP classes when you need them.</span></div>
        </section>

        <section class="topics" aria-label="Documentation">
            <div :foreach="$nav as $section => $pages" class="topic">
                <h2>{{ $section }}</h2>
                <ul><li :foreach="$pages as $p"><a :href="'/docs/' . $p['slug']">{{ $p['title'] }}</a></li></ul>
            </div>
        </section>
    </main>
</x-layout>

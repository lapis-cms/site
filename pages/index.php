<?php
/**
 * The home page: what Lapis is, how to start, and the documentation by
 * topic (from App\Docs). The words are editable blocks, like on any Lapis site.
 */
$nav = \Tempest\Container\get(\App\Docs::class)->navigation();
unset($nav[\App\Docs::CONTRIBUTORS]);
?>
<x-layout title="Open-source PHP CMS for client websites">
    <main class="home landing" id="content" tabindex="-1">
        <section class="hero">
            <div class="hero-text">
                <p class="product-label">Open-source PHP CMS</p>
                <x-block name="hero_title" tag="h1">Build websites your clients can edit.</x-block>
                <x-block name="hero_lead" tag="p" class="lead">Write your templates in PHP, HTML and CSS. Choose which text and images clients can change directly on the page. You can skip the frontend build step.</x-block>
                <div class="hero-actions">
                    <a class="button" href="https://demo.lapis-cms.dev/">Try the demo <span aria-hidden="true">↗</span></a>
                    <a class="button secondary" href="/docs/installation">Start a project <span aria-hidden="true">→</span></a>
                </div>
                <p class="demo-login">To edit the bakery site, use the <a href="https://demo.lapis-cms.dev/demo">demo sign-in details</a>.</p>
            </div>
            <figure class="example" aria-label="Interactive Crumb Bakery example">
                <fieldset>
                    <legend class="visually-hidden">Example view</legend>
                    <label><input class="visually-hidden" type="radio" name="view" id="client" aria-controls="client-panel" checked>Client view</label>
                    <label><input class="visually-hidden" type="radio" name="view" id="template" aria-controls="template-panel">PHP template</label>
                </fieldset>
                <div id="client-panel">
                    <div class="bake">
                        <div>
                            <small>Crumb Bakery</small>
                            <div role="textbox" aria-label="Bakery headline" aria-describedby="edit-hint" contenteditable="plaintext-only">Bread that had time to grow</div>
                        </div>
                        <img :src="$cms->asset('images/loaf.svg')" width="420" height="360" alt="">
                    </div>
                    <div class="controls">
                        <span id="edit-hint">Select the bakery heading and type your own.</span>
                        <button class="reset" type="button" hidden>Reset</button>
                    </div>
                </div>
                <div id="template-panel">
                    <pre><code><span>&lt;x-block</span> name=<b>"hero_title"</b> tag=<b>"h1"</b><span>&gt;</span>
  Bread that had time to grow
<span>&lt;/x-block&gt;</span></code></pre>
                    <p>This is the default heading in <code>pages/index.php</code>. When a client edits the heading, Lapis saves the new text separately.</p>
                </div>
            </figure>
        </section>

        <section class="questions" aria-label="Building a client site">
            <div class="questions-grid">
                <article>
                    <h2>Where do I put my templates?</h2>
                    <x-block name="markup_answer" type="richtext"><p>Save your <a href="/docs/client-editable-html">PHP and HTML templates</a> in <code>pages/</code>. For example, <code>pages/about.php</code> creates the page at <code>/about</code>.</p></x-block>
                </article>
                <article>
                    <h2>What can clients edit?</h2>
                    <x-block name="editing_answer" type="richtext"><p>You mark parts of the page as editable blocks. Clients can <a href="/docs/editor">edit those blocks</a>, preview drafts and restore earlier versions.</p></x-block>
                </article>
                <article>
                    <h2>Can I switch web hosts?</h2>
                    <x-block name="hosting_answer" type="richtext"><p>Yes. Run <code>./lapis backup</code> to save the database and uploads. Follow the <a href="/docs/recipes#move-production-to-a-new-host">steps to move your site</a>.</p></x-block>
                </article>
            </div>
            <ul class="facts" aria-label="Project facts">
                <li>PHP 8.5+</li>
                <li>Composer</li>
                <li>MIT</li>
                <li>Built on Tempest</li>
                <li>SQLite by default</li>
                <li>Self-hosted</li>
                <li>No frontend build step</li>
            </ul>
        </section>

        <section class="quickstart">
            <div>
                <h2>Create your first site</h2>
                <p>With PHP 8.5+ and Composer installed, run this command and follow the prompts to create your first admin account.</p>
                <a class="quiet-link" href="/docs/installation">Installation guide →</a>
                <a class="quiet-link" href="https://github.com/lapis-cms/app">Starter on GitHub ↗</a>
            </div>
            <div class="terminal">
                <pre><code>composer create-project lapis/app my-site</code></pre>
            </div>
        </section>

        <section class="topics" aria-label="Documentation">
            <div :foreach="$nav as $section => $pages" class="topic">
                <h2>{{ $section }}</h2>
                <ul><li :foreach="$pages as $p"><a :href="'/docs/' . $p['slug']">{{ $p['title'] }}</a></li></ul>
            </div>
        </section>
    </main>
</x-layout>

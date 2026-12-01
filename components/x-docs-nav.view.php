<?php
/**
 * The docs navigation: <x-docs-nav :nav="$nav" :current="$doc['slug']" />
 * Read attributes from $attributes only.
 */
$__nav = [];
$__current = null;
foreach ($attributes ?? [] as $__key => $__value) {
    if ($__key === 'nav') { $__nav = $__value; }
    if ($__key === 'current') { $__current = $__value; }
}
?>
<nav class="docs-nav" id="docs-nav" aria-label="Documentation">
    <div class="nav-drawer-head"><span>Contents</span><button class="nav-close" type="button" aria-label="Close the contents">×</button></div>
    <div :foreach="$__nav as $__section => $__pages" :class="$__section === \App\Docs::CONTRIBUTORS ? 'nav-group contributors' : 'nav-group'">
        <p class="nav-title">{{ $__section }}</p>
        <ul>
            <li :foreach="$__pages as $__p"><a :href="'/docs/' . $__p['slug']" :aria-current="$__p['slug'] === $__current ? 'page' : null">{{ $__p['title'] }}</a></li>
        </ul>
    </div>
</nav>

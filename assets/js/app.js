// The docs site: the contents drawer on phones, search, copy buttons on code
// blocks, and the current section in "On this page".

// One polite live region for the whole page (search results, "Copied").
const status = document.getElementById('status');
let statusTimer = null;
function announce(text, delay = 0) {
    if (!status) return;
    clearTimeout(statusTimer);
    status.textContent = '';
    statusTimer = setTimeout(() => {
        requestAnimationFrame(() => { status.textContent = text; });
    }, delay);
}

// Local playground. The template always shows the original default.
const headline = document.querySelector('.example [role="textbox"]');
if (headline) {
    const original = headline.textContent;
    const reset = document.querySelector('.example .reset');
    reset.hidden = false;
    reset.addEventListener('click', () => {
        headline.textContent = original;
        announce('Heading reset.');
    });
    headline.addEventListener('focus', () => window.getSelection()?.selectAllChildren(headline));
    headline.addEventListener('keydown', event => {
        if (event.isComposing || !['Enter', 'Escape'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Escape') headline.textContent = original;
        headline.blur();
    });
    headline.addEventListener('blur', () => {
        headline.textContent = headline.textContent.replace(/\s+/g, ' ').trim() || original;
    });
}

// ---------------------------------------------------------------- contents drawer (phones)

const toggle = document.querySelector('.nav-toggle');
const nav = document.getElementById('docs-nav');
const backdrop = document.querySelector('.nav-backdrop');

function setDrawer(open, { restoreFocus = true } = {}) {
    if (!toggle || !nav) return;
    toggle.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('open', open);
    if (backdrop) backdrop.hidden = !open;
    document.body.classList.toggle('drawer-open', open);
    // Modal while open: everything but the drawer is inert, so Tab stays inside.
    for (const el of [document.querySelector('.skip'), document.querySelector('.bar'), document.querySelector('.foot'), ...(nav.parentElement?.children ?? [])]) {
        if (el && el !== nav && el !== backdrop) el.inert = open;
    }
    if (open) (nav.querySelector('[aria-current]') ?? nav.querySelector('a'))?.focus();
    else if (restoreFocus) toggle.focus();
}

toggle?.addEventListener('click', () => setDrawer(toggle.getAttribute('aria-expanded') !== 'true'));
nav?.querySelector('.nav-close')?.addEventListener('click', () => setDrawer(false));
backdrop?.addEventListener('click', () => setDrawer(false));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && nav?.classList.contains('open')) setDrawer(false);
});
window.matchMedia('(min-width: 821px)').addEventListener('change', (event) => {
    if (event.matches && nav?.classList.contains('open')) setDrawer(false, { restoreFocus: false });
});

// ---------------------------------------------------------------- copy buttons

for (const pre of document.querySelectorAll('.prose pre, .terminal pre')) {
    const wrap = document.createElement('div');
    wrap.className = 'code-block';
    pre.before(wrap);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'copy';
    button.textContent = 'Copy';
    button.setAttribute('aria-label', 'Copy the code');
    let resetTimer = 0;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText((pre.querySelector('code') ?? pre).innerText);
            button.textContent = 'Copied';
            announce('Copied to the clipboard');
        } catch {
            const range = document.createRange();
            range.selectNodeContents(pre.querySelector('code') ?? pre);
            getSelection().removeAllRanges();
            getSelection().addRange(range);
            button.textContent = 'Selected';
            announce('Code selected. Use your device’s Copy command.');
        }
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => { button.textContent = 'Copy'; }, 1600);
    });
    wrap.append(pre, button);
}

// ---------------------------------------------------------------- sideways scrolling

// Make wide code blocks and tables reachable by keyboard when they scroll sideways.
for (const box of document.querySelectorAll('.prose pre, .prose .table-wrap')) {
    const label = box.matches('.table-wrap') ? 'Table, scrolls sideways' : null;
    const update = () => {
        if (box.scrollWidth > box.clientWidth) {
            box.tabIndex = 0;
            if (label) { box.setAttribute('role', 'region'); box.setAttribute('aria-label', label); }
        } else {
            box.removeAttribute('tabindex');
            if (label) { box.removeAttribute('role'); box.removeAttribute('aria-label'); }
        }
    };
    update();
    new ResizeObserver(update).observe(box);
}

// ---------------------------------------------------------------- on this page: the current section

const tocLinks = [...document.querySelectorAll('.toc a')];

if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
    const byId = new Map(tocLinks.map((a) => [decodeURIComponent(a.hash.slice(1)), a]));
    const headings = [...byId.keys()].map((id) => document.getElementById(id)).filter(Boolean);
    const visible = new Set();

    const mark = () => {
        // The first heading on screen, else the last one when at page bottom, else the last one passed.
        let current = headings.find((h) => visible.has(h)) ?? null;
        if (!current) {
            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
                current = headings[headings.length - 1];
            } else {
                current = [...headings].reverse().find((h) => h.getBoundingClientRect().top < 120) ?? headings[0];
            }
        }
        for (const a of tocLinks) {
            const isCurrent = byId.get(current?.id) === a;
            a.classList.toggle('current', isCurrent);
            if (isCurrent) a.setAttribute('aria-current', 'location');
            else a.removeAttribute('aria-current');
        }
    };

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target);
        mark();
    }, { rootMargin: '-64px 0px -55% 0px' });

    headings.forEach((h) => observer.observe(h));
    let scrollQueued = false;
    window.addEventListener('scroll', () => {
        if (scrollQueued) return;
        scrollQueued = true;
        requestAnimationFrame(() => { scrollQueued = false; mark(); });
    }, { passive: true });
    window.addEventListener('hashchange', mark);
    mark();
}

// ---------------------------------------------------------------- search

const input = document.getElementById('search-input');
const results = document.getElementById('search-results');
const panel = document.querySelector('.search-panel');
const empty = document.querySelector('.search-empty');
let index = null;
let indexPromise = null;
let active = -1;

async function loadIndex() {
    if (index) return index;
    if (!indexPromise) {
        indexPromise = fetch('/docs/search.json')
            .then((res) => {
                if (!res.ok) throw new Error('Search unavailable');
                return res.json();
            })
            .then((data) => {
                index = data.pages;
                return index;
            })
            .catch(() => {
                indexPromise = null;
                return null;
            });
    }
    return indexPromise;
}

const normalize = (s) => s.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

function search(query) {
    if (!index) return [];
    const words = normalize(query).split(/\s+/).filter(Boolean);
    if (words.length === 0) return [];
    const found = [];

    for (const page of index) {
        const title = normalize(page.title);
        const titleHit = words.every((w) => title.includes(w));
        const pageHits = [];

        for (const section of page.sections) {
            const heading = normalize(section.heading ?? '');
            const text = normalize(section.text);
            const all = `${title} ${heading} ${text}`;
            if (!words.every((w) => all.includes(w))) continue;

            // The page title, then the heading, then the whole phrase, then how often the words occur.
            // A page found by its title is listed by its opening (no heading) before its sections.
            const phrase = normalize(query).trim();
            const count = (w) => Math.min(5, text.split(w).length - 1);
            const score = (titleHit ? 8 : 0)
                + (words.some((w) => heading.includes(w)) ? 5 : 0)
                + (words.length > 1 && (text.includes(phrase) || text.includes(phrase.replace(/\s+/g, ''))) ? 4 : 0)
                + words.reduce((sum, w) => sum + count(w), 0) / 2;
            pageHits.push({ score, page, section, snippet: snippet(section.text, words) });
        }

        // A page found by its title is listed by its opening, above its own sections, whatever they score.
        const opening = pageHits.find((f) => !f.section.heading);
        if (titleHit && opening) opening.score = Math.max(...pageHits.map((f) => f.score)) + 0.01;
        pageHits.sort((a, b) => b.score - a.score);
        found.push(...pageHits.slice(0, 2));
    }

    return found.sort((a, b) => b.score - a.score).slice(0, 8);
}

/** About 90 characters around the first word found, cut at spaces, not inside words. */
function snippet(text, words) {
    const plain = normalize(text);
    const at = Math.min(...words.map((w) => plain.indexOf(w)).filter((i) => i >= 0));
    let start = 0;
    if (Number.isFinite(at) && at > 30) {
        const space = text.indexOf(' ', at - 30);
        start = space >= 0 && space < at ? space + 1 : at;
    }
    let end = Math.min(text.length, start + 90);
    if (end < text.length) {
        const space = text.lastIndexOf(' ', end);
        if (space > start + 40) end = space;
    }
    return (start > 0 ? '…' : '') + text.slice(start, end).trim() + (end < text.length ? '…' : '');
}

/** The text with the searched words in <mark>; plain text when normalizing changed its length. */
function highlight(el, text, words) {
    const plain = normalize(text);
    if (plain.length !== text.length) { el.textContent = text; return; }
    const ranges = [];
    for (const w of words) {
        for (let i = plain.indexOf(w); i >= 0; i = plain.indexOf(w, i + w.length)) ranges.push([i, i + w.length]);
    }
    // Overlapping matches ("form" in "forms" and "orms") become one mark.
    ranges.sort((a, b) => a[0] - b[0]);
    const merged = [];
    for (const [from, to] of ranges) {
        const last = merged[merged.length - 1];
        if (last && from <= last[1]) last[1] = Math.max(last[1], to);
        else merged.push([from, to]);
    }
    let at = 0;
    for (const [from, to] of merged) {
        el.append(text.slice(at, from));
        const mark = document.createElement('mark');
        mark.textContent = text.slice(from, to);
        el.append(mark);
        at = to;
    }
    el.append(text.slice(at));
}

function close() {
    panel.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
    active = -1;
}

function render(items, query, { error = false } = {}) {
    results.replaceChildren();
    close();

    if (query.trim() === '') {
        announce('');
        return;
    }

    if (error) {
        empty.hidden = false;
        empty.textContent = 'Search is unavailable. Try again later or browse the documentation.';
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'false');
        announce(empty.textContent, 200);
        return;
    }

    empty.hidden = items.length > 0;
    empty.textContent = items.length === 0 ? `No results for "${query.trim()}". Try a shorter search.` : '';
    // After a pause in typing, not on every key.
    announce(items.length === 0 ? empty.textContent : `${items.length} result${items.length === 1 ? '' : 's'}, use the arrow keys`, 500);

    const words = normalize(query).split(/\s+/).filter(Boolean);
    items.forEach(({ page, section, snippet: text }, i) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.id = `search-result-${i}`;
        const a = document.createElement('a');
        a.tabIndex = -1; // the input holds focus; the arrows move through the options
        a.href = `/docs/${page.slug}${section.id ? '#' + section.id : ''}`;
        const strong = document.createElement('strong');
        highlight(strong, section.heading ? `${page.title} › ${section.heading}` : page.title, words);
        const span = document.createElement('span');
        span.className = 'search-snippet';
        highlight(span, text, words);
        a.append(strong, ' ', span);
        li.append(a);
        results.append(li);
    });

    panel.hidden = false;
    input.setAttribute('aria-expanded', String(items.length > 0));
}

function move(step) {
    if (panel.hidden) {
        if (input.value.trim() === '' || !index) return;
        render(search(input.value), input.value);
    }
    const options = [...results.querySelectorAll('[role="option"]')];
    if (options.length === 0) return;
    active = (active + step + options.length) % options.length;
    options.forEach((o, i) => o.setAttribute('aria-selected', String(i === active)));
    input.setAttribute('aria-activedescendant', options[active].id);
    options[active].scrollIntoView({ block: 'nearest' });
}

if (input && results) {
    input.addEventListener('focus', () => {
        loadIndex().then((data) => {
            if (data && input.value.trim() !== '' && panel.hidden) render(search(input.value), input.value);
        });
    });
    input.addEventListener('input', async () => {
        const data = await loadIndex();
        if (!data) { render([], input.value, { error: true }); return; }
        render(search(input.value), input.value);
    });
    results.addEventListener('click', (event) => {
        if (event.target.closest('a')) close();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); move(-1); }
        else if (event.key === 'Enter') {
            if (panel.hidden) return;
            const target = results.querySelectorAll('[role="option"] a')[Math.max(active, 0)];
            if (target) { event.preventDefault(); close(); location.href = target.href; }
        } else if (event.key === 'Escape') {
            // The first Escape closes the list, the second clears the field; focus stays here.
            event.preventDefault();
            if (!panel.hidden) close();
            else { input.value = ''; render([], ''); }
        }
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.search')) close();
    });

    // Ctrl+K / ⌘K: a shortcut with a modifier, so typing or speech input cannot set it off.
    const mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
    const key = document.querySelector('.search-key');
    if (key && mac) key.textContent = '⌘K';
    document.addEventListener('keydown', (event) => {
        if (event.key.toLowerCase() === 'k' && (mac ? event.metaKey : event.ctrlKey) && !event.altKey && !event.shiftKey) {
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
}

// ---------------------------------------------------------------- plugins directory

document.addEventListener('click', async (event) => {
    const button = event.target.closest('.plugin-copy[data-copy]');
    if (!button) return;

    const command = button.dataset.copy ?? '';
    clearTimeout(Number(button.dataset.resetTimer || 0));

    try {
        await navigator.clipboard.writeText(command);
        button.textContent = 'Copied';
        announce('Copied to the clipboard');
    } catch {
        const code = button.previousElementSibling;
        if (code) {
            const range = document.createRange();
            range.selectNodeContents(code);
            getSelection().removeAllRanges();
            getSelection().addRange(range);
        }
        button.textContent = 'Selected';
        announce('Command selected. Use your device’s Copy command.');
    }

    button.dataset.resetTimer = String(setTimeout(() => { button.textContent = 'Copy'; }, 1600));
});

const pluginsSearch = document.querySelector('.plugins-search');
const pluginsFilter = document.getElementById('plugins-filter');

if (pluginsSearch && pluginsFilter) {
    let filterTimer = 0;
    let controller = null;

    function buildFilterUrl() {
        const params = new URLSearchParams(new FormData(pluginsSearch));
        const q = (params.get('q') ?? '').trim();
        if (q === '') params.delete('q');
        else params.set('q', q);

        const qs = params.toString();
        return qs === '' ? '/plugins' : `/plugins?${qs}`;
    }

    async function refreshPlugins(url) {
        controller?.abort();
        controller = new AbortController();

        try {
            const res = await fetch(url, { signal: controller.signal, headers: { 'X-Requested-With': 'fetch' } });
            if (!res.ok) throw new Error('Failed to load plugins');
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');

            const nextResults = doc.getElementById('plugins-results');
            const currentResults = document.getElementById('plugins-results');
            if (nextResults && currentResults) currentResults.replaceWith(nextResults);

            const nextCount = doc.querySelector('[data-plugins-count]');
            const currentCount = document.querySelector('[data-plugins-count]');
            if (nextCount && currentCount) {
                currentCount.textContent = nextCount.textContent;
                announce(`Showing ${nextCount.textContent}`, 150);
            }

            const nextChips = doc.querySelectorAll('.plugin-chips');
            const currentChips = document.querySelectorAll('.plugin-chips');
            nextChips.forEach((group, i) => {
                if (currentChips[i]) currentChips[i].replaceWith(group);
            });

            history.replaceState(null, '', url);
        } catch (err) {
            if (err.name === 'AbortError') return;
            location.href = url;
        }
    }

    pluginsFilter.addEventListener('input', () => {
        clearTimeout(filterTimer);
        filterTimer = setTimeout(() => { refreshPlugins(buildFilterUrl()); }, 250);
    });

    pluginsSearch.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(filterTimer);
        refreshPlugins(buildFilterUrl());
    });
}

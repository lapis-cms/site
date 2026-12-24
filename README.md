# lapis-cms.dev

The website of [Lapis CMS](https://github.com/lapis-cms/cms), built with Lapis. `App\Docs` combines the site's `guides/` with the reference from the installed package (`vendor/lapis/cms/docs`). When two files have the same slug, the package takes precedence. With `ENVIRONMENT=local`, the site prefers `../packages/cms/docs` when available. Set `LAPIS_DOCS_PATH` to override either location.

```bash
composer install
./lapis setup
php -S localhost:8000 -t public/
```

- `app/Docs.php`: the docs as pages (front matter, CommonMark, code highlighting, heading anchors, links between the files).
- `pages/docs/[slug].php`: a docs page (`#[Get]` loader, `#[Paths]` for the sitemap, and `/docs/{slug}.md` raw Markdown).
- `pages/docs/search.json.php`: the search index.
- `pages/llms.txt.php` and `pages/llms-full.txt.php`: index and full Markdown documentation for language models.
- `app/Plugins.php`, `app/PluginsSyncCommand.php`, and `pages/plugins.php`: the plugin directory (`/plugins`), reading a sibling `../plugins` checkout (or `LAPIS_PLUGINS_PATH`) locally and caching `LAPIS_PLUGINS_URL` in `storage/cache/plugins.json` (`./lapis plugins:sync`).
- `pages/index.php`: the home page, with editable blocks.
- `assets/`: the Lapis design system's colors and type, Schibsted Grotesk.

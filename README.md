# lapis-cms.dev

The documentation site of [Lapis CMS](https://github.com/lapis-cms/cms), built with Lapis. Its pages are the Markdown files of the package's `docs/` folder: `App\Docs` reads them from the installed package (`vendor/lapis/cms/docs`), so the site always shows the documentation of the version it requires.

```bash
composer install
./lapis setup
php -S localhost:8000 -t public/
```

- `app/Docs.php`: the docs as pages (front matter, CommonMark, code highlighting, heading anchors, links between the files).
- `pages/docs/[slug].php`: a docs page (`#[Get]` loader, `#[Paths]` for the sitemap, and `/docs/{slug}.md` raw Markdown); `pages/docs/search.json.php`: the search index.
- `pages/llms.txt.php` and `pages/llms-full.txt.php`: index and full Markdown documentation for language models.
- `app/Plugins.php`, `app/PluginsSyncCommand.php`, and `pages/plugins.php`: the plugin directory (`/plugins`), reading a sibling `../plugins` checkout (or `LAPIS_PLUGINS_PATH`) locally and caching `LAPIS_PLUGINS_URL` in `storage/cache/plugins.json` (`./lapis plugins:sync`).
- `pages/index.php`: the home page, with editable blocks.
- `assets/`: the Lapis design system's colors and type, Schibsted Grotesk.

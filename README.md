# lapis-cms.dev

This project runs the [Lapis CMS](https://github.com/lapis-cms/cms) website. To preview changes locally, run these commands from the site directory:

```bash
composer install
./lapis setup
php -S localhost:8000 -t public/
```

Open `http://localhost:8000` and check the page you changed.

## Where to edit the documentation

Edit site guides in `guides/`. For the CMS reference, edit `../packages/cms/docs` in the CMS checkout. With `ENVIRONMENT=local`, the site uses that directory if available. Otherwise it reads `vendor/lapis/cms/docs` from the installed package.

Set `LAPIS_DOCS_PATH` to choose another reference directory. If a guide and a reference page have the same filename, the reference page takes priority.

## How the site displays content

- `app/Docs.php`: the docs as pages (front matter, CommonMark, code highlighting, heading anchors, links between the files).
- `pages/docs/[slug].php`: a docs page (`#[Get]` loader, `#[Paths]` for the sitemap, and `/docs/{slug}.md` raw Markdown).
- `pages/docs/search.json.php`: the search index.
- `pages/llms.txt.php` and `pages/llms-full.txt.php`: index and full Markdown documentation for language models.
- `app/Plugins.php`, `app/PluginsSyncCommand.php` and `pages/plugins.php`: the plugin directory at `/plugins`. Locally, the site reads `../plugins` or `LAPIS_PLUGINS_PATH`. If `dist/registry.json` exists, run `php bin/build.php --offline` in the registry checkout after editing a plugin description. To refresh the remote feed from `LAPIS_PLUGINS_URL`, run `./lapis plugins:sync` in the site directory. It saves the feed in `storage/cache/plugins.json`.
- `pages/index.php`: the home page, with editable blocks.
- `assets/`: the Lapis design system's colors and type, Schibsted Grotesk.

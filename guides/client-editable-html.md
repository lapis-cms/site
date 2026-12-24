---
title: Making content editable
description: Take an ordinary HTML heading and a local photo and make both editable on the page itself.
section: Getting started
order: 40
---

# Making content editable

Make the heading and photo on the Crumb Bakery homepage editable while keeping your layout and CSS. If you already built the homepage, skip to [step 3](#3-swap-the-plain-html-for-blocks).

## 1. Start a site and sign in

Install the starter as shown in [Installation](installation.md) and run it locally.

```bash
composer create-project lapis/app my-site
cd my-site
php -S localhost:8000 -t public/
```

Open `http://localhost:8000/_lapis/login` and sign in with the admin account you created during setup. If setup ran without prompting, run `./lapis user:create` from the project directory in a second terminal.

## 2. Add a local photo

Save a photo as `assets/images/bread.jpg`, creating the folder if needed. In `pages/index.php`, replace the two blocks inside `<section class="hero">` with this HTML:

```html
<h1>Bread that had time to grow</h1>
<img src="/assets/images/bread.jpg" alt="Fresh loaves" class="hero-photo">
```

Add `.hero-photo { max-width: 100%; height: auto; }` to `assets/css/app.css` so the photo fits on smaller screens.

## 3. Swap the plain HTML for blocks

Replace the heading and image inside `<section class="hero">` with these two blocks. The heading text and the photo are defaults. The `tag` attribute keeps the heading an `h1`, and `$cms->asset()` supplies the versioned URL of your photo.

```html
<x-block name="hero_title" tag="h1">Bread that had time to grow</x-block>
<x-block type="image" name="photo" class="hero-photo"
    :src="$cms->asset('images/bread.jpg')" alt="Fresh loaves" />
```

Give every block a name that is unique on the page. Attributes such as `class` and `alt` go on the output element.

## 4. Edit it on the page

Reload the home page while signed in and click the heading to type a new one. Drag a new photo onto the photo block to replace the picture and give it an alt text. Both changes start as drafts.

## 5. Check the mobile view

Click **Preview** in the toolbar (or **More tools** on narrow screens) and switch to **Mobile** (`375 × 812`). The preview renders your latest drafts without the editor toolbar. Press `Esc` or click **Back to editing** to return.

## 6. Publish it

Open **Drafts** to compare your changes with the live page. Click **Publish** in the toolbar. Open the site in a private window to check what visitors see.

## 7. Restore an earlier version

Change the heading again and publish it a second time so you have two revisions to compare. Focus the heading and click **History**. For the photo the button is called **Earlier versions**. Expand an older revision, check what restoring it will change and click **Restore**. Restoring creates a draft, so preview it again and publish only when it looks right.

For the full picture see [Editable content](blocks.md) and [The editor and users](editor.md).

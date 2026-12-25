---
title: Making content editable
description: Let clients edit a heading and replace a photo. Preview the changes, publish them and restore a previous version.
section: Getting started
order: 40
---

# Making content editable

Make the heading and photo on the Crumb Bakery homepage editable while keeping your layout and CSS. If you completed [Your first website](first-website.md), sign in and skip to [step 3](#3-swap-the-plain-html-for-blocks).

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

1. Reload the homepage while signed in. Turn on editing.
2. Select the heading and type a new one.
3. Drag a new photo onto the existing one. Add a short description in the alt text field, for example “Three rye loaves on a cooling rack”.

Both changes start as drafts. Visitors still see the published page.

## 5. Check the mobile view

Click **Preview** in the toolbar (or **More tools** on narrow screens) and switch to **Mobile** (`375 × 812`). The preview renders your latest drafts without the editor toolbar. Press `Esc` or click **Back to editing** to return.

## 6. Publish it

Open **Drafts** to compare your changes with the live page. Click **Publish** in the toolbar. Open the site in a private window to check what visitors see.

## 7. Restore an earlier version

1. Change the heading and publish it again. You now have two versions to compare.
2. Select the heading and open **History**. For a photo, choose **Earlier versions**.
3. Expand an older version and check the differences.
4. Choose **Restore**. This creates a draft.
5. Preview the draft and publish it when you are ready.

For the full picture see [Editable content](blocks.md) and [The editor and users](editor.md).

# Solid Ground Kids Resources (WordPress plugin)

The classroom resource hub for Solid Ground Kids: classrooms, categories,
series, and TV-friendly viewers for YouTube videos and PDF slides. Pairs with
the [Solid Ground Kids theme](https://github.com/avo-on-toast/solid-ground-kids-theme),
which provides the look.

## Install

1. Download `solid-ground-kids-plugin.zip` from the latest
   [release](https://github.com/avo-on-toast/solid-ground-kids-plugin/releases)
   (not GitHub's green "Code → Download ZIP" button, whose folder name is
   different and breaks updates).
2. WordPress → Plugins → Add New → Upload Plugin → choose the zip → Activate.
3. Set **Settings → Permalinks** to "Post name" (any non-plain setting works).

On activation the plugin creates the starter structure:

```
Classrooms                         Categories
├── Noah’s Park                    ├── Slides
└── Downtown                       │   ├── Welcome Slides
    ├── Main Service               │   └── Bible Verse / Story Slides
    ├── Grade 1–3                  ├── Worship
    ├── Grade 4–5                  │   ├── Sunday Worship
    └── Grade 6–7                  │   ├── Background Music
                                   │   └── Clean-Up Music
                                   └── Bible Story
```

Edit, reorder (the **Order** field) or add to these under **Resources →
Classrooms / Categories**. Each one also has a **Description** (shown on the
card that links to it) and a **Page subtitle** (shown under its page title).

## How it works

- **Resources** are the individual items: a YouTube video/song, or a PDF
  slide deck.
- Each resource is ticked into one or more **classrooms** and exactly one
  last-level **category**. Ticking a parent (e.g. *Downtown*) shows it in all
  of that parent's classrooms.
- Optional **series** + **lesson number** group lessons together on the
  category page (newest series first, lessons in order). Items without a
  series (usually songs) are listed A–Z under them.
- Pages are generated automatically at
  `/class/{classroom}/{sub-classroom}/{category}/{sub-category}/`.

### Roles

The plugin adds a **Kids Teacher** role: Dashboard, Resources, Series and
Media only. Teachers can add/edit any resource and create series, but can't
change classrooms, categories, pages, plugins or settings. Administrators and
Editors get everything.

### Viewers

- **YouTube:** `youtube-nocookie.com` embed (no end-screen suggestions from
  other channels), with big Play / Start again / Full screen buttons. In full
  screen: OK/Enter = play/pause, ◀ ▶ = skip 10 s, Back/Esc = exit.
- **Slides:** PDF.js renders one slide at a time. ◀ ▶ buttons, arrow keys,
  Page Up/Down (presentation clickers), F = full screen, click the slide to
  advance. Reloading keeps your place (`#slide=3`).
- **TV remotes:** arrow keys move between cards, OK opens, Back goes to the
  previous page.

### Privacy

Not for search engines: `noindex, nofollow` meta tag and `X-Robots-Tag`
header on every page, `robots.txt` disallows everything, and the XML sitemap
is turned off.

## Customising the markup

Copy `templates/view.php` or `templates/resource.php` into
`{your-theme}/sgk/` and edit there. Templates receive everything from
`sgk_get_view()` and contain no queries. A theme that draws its own header and
breadcrumbs declares `add_theme_support( 'sgk' )`.

## Releasing an update

1. Bump the version in **both** places in `solid-ground-kids-plugin.php`
   (the `Version:` header and `SGK_VERSION`).
2. Commit and push to `main`.
3. On GitHub: **Releases → Draft a new release → Choose a tag →** type
   `v0.2.0` → **Create new tag** → **Publish release**.
   (Or from a terminal: `git tag v0.2.0 && git push origin v0.2.0`.)
4. The **Release** GitHub Action checks the version, builds
   `solid-ground-kids-plugin.zip` and attaches it to the release (Actions tab shows progress).
5. Sites show "Update available" within ~6 hours (or immediately via
   Dashboard → Updates → Check again).

### Keeping PDF.js patched

The only third-party code is Mozilla's PDF.js (`assets/vendor/pdfjs`, version
in `VERSION`). To update it:

```bash
bin/update-pdfjs.sh
```

Then release as above. Watch <https://github.com/mozilla/pdf.js/security> for
advisories.

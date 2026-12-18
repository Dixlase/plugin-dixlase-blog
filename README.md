<p align="center">
  <img src=".github/assets/social-preview.png" alt="Dixlase Blog" width="640">
</p>

# Dixlase Blog

For Japanese, see [README.ja.md](./README.ja.md).

A blog for Dixlase: posts with categories and tags, revisions and a trash; comments with moderation; a settings screen; a configurable sidebar; search and date archives; and public list, post, archive and RSS pages under `/blog` (the prefix is a setting). It works with DixlaseSEO for meta tags and the sitemap.

## Features

### Writing

- **Posts** — Title, slug, excerpt, body and featured image (picked from the core media library). The editor is the core content editor, with a live preview; the HTML editor is for admins only.
- **Publish workflow** — Draft / Published / Scheduled (a scheduled post turns published once its time passes, through `dls:blog:publish-scheduled`, which runs every minute), with an optional end date (`closed_at`) after which the post is hidden. A post can be previewed in any status from the admin.
- **Pinned posts** — Pinned posts come first in the list.
- **Categories** — Up to three levels. Reorder them by dragging, or with the buttons on each row (up, down, into the category above, up a level), which also work from the keyboard. A post can belong to several categories.
- **Tags** — Entered as free text on the post screen and created on save.
- **File storage** — In the advanced admin mode a post can keep its body, CSS and JavaScript as files under `storage/app/private/dixlase-blog/posts/`, to be edited locally and deployed. A change made to the files outside the admin waits on the edit screen until it is published, and is recorded in the audit log; only in a development environment (`APP_ENV=local`) can the settings take it in at once.
- **Revisions** — A snapshot on every save, restorable at any time, with notes and protection against pruning.
- **Trash** — Deleted posts can be restored or deleted permanently.
- **Roles** — Editors write and manage posts. Permanent deletion, the settings screen and personal-data requests are for admins.

### Comments

Off until the site turns them on on the settings screen. Each post can follow the blog setting, or open or close its own comments.

- **Moderation** — Publish at once, or hold for approval. A comment with more links than the limit is always held. The post list shows each post's published and pending counts, and the Comments screen approves, unpublishes, marks as spam or trashes them, one at a time or in bulk.
- **Replies** — Nested to any depth. An editor or above who is signed in comments as the site; those comments are published at once.
- **Notification mail** — Each new visitor comment can be mailed to an address set on the settings screen.
- **Spam protection** — Core's CAPTCHA (turn on "Blog: comment form" on the CAPTCHA settings screen) and a limit on comments per IP address within a period, set on the settings screen (five per ten minutes by default).
- **Personal data** — Commenters' IP addresses are kept for a set number of days and then cleared by `dls:blog:prune-comment-ips`, which runs daily. The personal data screen finds every comment written with one e-mail address, to anonymise or delete them.

### Public pages

- **Pages** — `/blog` (list), `/blog/{slug}` (post), `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/{year}/{month}` and `/blog/{year}/{month}/{day}` (date archives), `/blog/search?q=` (search) and `/blog/feed.xml` (RSS).
- **Sidebar** — On or off, left or right, with search, categories, recent posts, monthly archives, a calendar and tags as widgets, in any order.
- **On a post** — Previous / next and related posts, share buttons (X, Facebook, LINE, copy link) and breadcrumbs.

### Integrations

- **DixlaseSEO** — Meta tags, OGP images, hreflang and the sitemap, with the same fields as DixlasePages.

## Installation

Open the admin panel under **Dashboard → Plugins**, find this plugin, then download and enable it. The plugin's tables are created automatically on enable.

When you place the plugin by cloning the repository instead, regenerate the autoloader from the Dixlase root and build the front-end assets:

```bash
php scripts/sync-local-autoload.php && composer dump-autoload --no-scripts
cd plugins/DixlaseBlog && npm ci && npm run build
```

The built files under `resources/assets/` are not tracked in git. The release ZIP and the deploy workflow build them.

## Usage

Once enabled, **Blog Management** appears in the admin sidebar with the post list, new post, categories, comments, trash and blog settings screens.

A post's public URL is `/blog/{slug}`. Use a short English slug; it is the post's permanent address. The `/blog` prefix can be changed on the settings screen.

### Latest posts in other content

The `[blog]` shortcode lists the latest posts wherever content goes through core's shortcode parser, such as the front page. They come in the blog top page's order (pinned posts first).

| Attribute | Values | Default |
|---|---|---|
| `count` | 1 to 50 | `3` |
| `layout` | `cards`, `list` (date and title), `full` (each post in full) | `cards` |
| `category` / `tag` | a category or tag slug | all posts |
| `link` | `true` / `false` — a link to the blog's top page under the posts | `true` |

For example, `[blog count="5" layout="list" link="false"]`. With no posts to show, it renders nothing.

### Importing a post from a Markdown file

A post drafted outside the admin — by hand, with a script or with an assistant — can be brought in with one command instead of filling the editor:

```bash
php artisan dls:blog:post:import drafts/hello.md --as=author@example.com --dry-run
php artisan dls:blog:post:import drafts/hello.md --as=author@example.com
php artisan dls:blog:post:import drafts/ more/post.md --as=author@example.com   # several at once
```

```markdown
---
title: Hello, world
slug: hello-world
lang: en
status: draft                 # draft (default), scheduled or published
published_at: 2026-11-10 09:00 # in the site's display timezone
categories: [news]            # category slugs
tags: [dixlase, blog]
excerpt: A short summary
featured_image: ./images/cover.png
seo:
  description: Meta description
  ogp_image: ./images/ogp.png
custom_css: ./hello.css       # the post's own CSS, from a file next to this one
---

The body, in Markdown. ![A figure](./images/figure-1.png)
```

- The post is checked with the editor's own rules and saved the same way, with a revision. It is a Markdown post unless `editor: html` says otherwise, and a **draft unless the file says otherwise** — read it in the admin before publishing
- `editor: html` makes an HTML post, whose body is HTML. A saved post keeps its editor, as in the admin: for an existing post `editor` must match it or be left out. Only Markdown and HTML posts can be imported
- `custom_css` and `custom_js` name a file, relative to the post file, whose contents become the post's own CSS and JavaScript; `null` clears it. Custom JS is for HTML posts only. As in the editor, HTML posts, custom CSS and custom JS need a member who may author scripts (admin and above), and HTML is not offered in the simple admin mode; a file that asks for them otherwise is refused
- `--draft` saves a draft whatever `status` the file gives — for files written by someone else, or by an assistant, that should be read before they go live. A post that is already published or scheduled is refused rather than taken off the site
- A post whose slug already exists is **updated**; a key the file leaves out keeps its current value
- An update is refused when it would undo a change made since the file was written: a file from the export whose `revision` no longer matches the post, or a file without `revision` when the post was last saved outside the import (for example in the admin). Export the post again and edit that file, or pass `--overwrite` to overwrite. Revisions saved by the import are labelled *Import* in the post's revision list
- Local images (relative paths) in `featured_image`, `seo.ogp_image` and the body (`![]()` in Markdown, `<img src>` in HTML) are imported into the media library with core's `dls:media:import`, and the body points at them. URLs and site paths starting with `/` are left as they are. An image already in the library is reused
- Nothing is saved, and no image is imported, unless the whole file is valid. `--dry-run` only checks; `--json` prints the post and the images used
- `--storage=file` or `--storage=database` chooses where the post is stored, as the editor's storage choice does: a new post is created there and an existing one is moved (moving back to the database removes its files). Without it a new post takes the blog's default and an existing post stays where it is. Storage can be chosen only in the advanced admin mode; in the simple mode the option is refused
- Several files and directories can be given at once; a directory stands for the `*.md` files directly inside it, in name order. Each file is imported on its own: one that fails saves nothing and does not stop the others, and the command ends with a summary (and fails if any file did). With `--json` the output is then a list of results, one per file
- `--as` names the author by account name or e-mail address (not by member ID, so a mistyped number cannot name another member).
- The front matter is a small subset of YAML: `key: value`, lists as `[a, b]` or `- item` lines, and one level of indented keys under `seo`. Anything else is refused with the line number

#### On a site that is not local

Importing is meant above all for a local site whose content is then deployed. Outside `APP_ENV=local` — on staging or production — the command first asks for confirmation, as `php artisan migrate` does in production. `--force` runs it without asking, which is how to use it in a script; a run that cannot answer (no terminal, for example `docker exec` without `-t`) stops.

Every other safeguard holds there too: the author's role, drafts by default (`--draft` to insist), the overwrite check and the audit log. A site with no deploy step can draft locally, export, copy the file and its images to the server, and import it there with `--force`. A post that already exists on the server was saved there, not exported from it, so its `revision` does not match: updating it needs `--overwrite` as well.

### Exporting a post to a Markdown file

The way back: a post — for example one edited in the admin after it was imported — is written as the file the import reads, so it can be continued in the file and imported again.

```bash
php artisan dls:blog:post:export hello-world                       # to standard output
php artisan dls:blog:post:export hello-world --output=drafts/hello.md
```

- The post is named by its slug or ID. Markdown and HTML posts can be exported
- With `--output`, the post's CSS and JavaScript are written next to the file, named after it (`drafts/hello.css`, `drafts/hello.js`), and the front matter points at them. Written to standard output they are left out, with a note; importing that file keeps the post's current CSS and JavaScript
- `--output` refuses to overwrite an existing file — the post file or its CSS / JavaScript — unless `--force` is given
- The front matter holds the post's fields, its editor, its categories, tags and SEO description, and `revision`, the post's version when the file was taken
- Images are not written to the front matter: a key the import does not see keeps its value, so the featured and OGP images stay. Images in the body keep their site paths
- A post stored as files is exported from its working copy, the one the editor shows
- Importing the file again without editing it leaves the post unchanged
- It only reads, so it runs in any environment

### Managing categories and tags from the command line

The Categories and Tags screens have command-line counterparts, for preparing the categories and tags a batch of posts needs before importing them:

```bash
php artisan dls:blog:category:list
php artisan dls:blog:category:create "Security" --slug=security --parent=thinking --dry-run
php artisan dls:blog:category:create "Security" --slug=security --parent=thinking
php artisan dls:blog:category:update security --label="Security notes" --no-parent
php artisan dls:blog:category:delete security

php artisan dls:blog:tag:list
php artisan dls:blog:tag:create "Release notes" --slug=release-notes
php artisan dls:blog:tag:update release-notes --name="Releases"
php artisan dls:blog:tag:delete release-notes
```

- They check and save with the screens' own rules: the slug's form and uniqueness, the parent, the depth limit of the category tree
- A category or tag is named by its slug, and so is a parent (`--parent=<slug>`; `--no-parent` moves it to the top). `update` changes only what is given
- An import's `categories:` must name categories that exist, so create new ones first. A tag named in `tags:` is made on import, with a slug made from its name (a hash for a name with no Latin letters); create it first to choose the slug
- `delete` says how many posts lose the category or tag; the posts stay. A category with children is not deleted
- `--dry-run` shows what would change and writes nothing; `--json` prints one object for scripts
- As with the import, outside `APP_ENV=local` a command that writes asks first; `--force` answers for it

## Customising the templates

The front pages use the plugin's own templates and stylesheet. To change a template, copy it from `resources/views/` to one of these directories, keeping its relative path (for example `front/show.blade.php`). The first directory that holds the file wins:

1. `custom/plugins/DixlaseBlog/resources/views/` — one site
2. `themes/<active theme>/plugins/DixlaseBlog/resources/views/` — one theme
3. `plugins/DixlaseBlog/resources/views/` — the defaults

The templates are:

- `front/_layout` (the page frame with the sidebar), `front/index`, `front/show` and `front/archive` (category, tag, date and search pages)
- `front/_card` (a post in a list), `front/_pagination`, `front/_breadcrumbs`, `front/_post-nav` (previous / next), `front/_related` and `front/_share`
- `front/_comments` (the comment list and form) and `front/_comment` (one comment and its replies)
- `front/sidebar/*` (one file per widget)
- `front/shortcode` (the `[blog]` shortcode)
- `front/feed` (RSS)

Colours follow the theme's Tailwind colour tokens and its dark mode; to restyle without copying a template, override the `--dlsb-*` CSS variables on `.dixlase-blog`.

## License

Dixlase Blog is distributed under a **dual license**:

- **Open Source License**: [GNU General Public License v3](./LICENSE)
- **Commercial License**: For use cases where GPL v3 compliance is not feasible, a separate commercial license is available — see [LICENSE.commercial](./LICENSE.commercial) (currently a draft) or contact **info@dixlase.org**.

A short overview of how these files fit together is in [NOTICE](./NOTICE) ([日本語](./NOTICE.ja)).

## Contributing

We do not yet accept external code Pull Requests. They will open once we have assessed core API stability and how the project operates after the initial release, and prepared a Contributor License Agreement (CLA) that has passed legal review. Once the CLA is finalized, contributions will fall under the [Dixlase Copyright Policy](https://github.com/Dixlase/dixlase-core/blob/main/COPYRIGHT-POLICY.md) and the Dixlase CLA (see CONTRIBUTING.md). Bug reports and proposals via Issues are welcome. For feature proposals, please take a look at [the Dixlase philosophy](https://dixlase.org/en/philosophy) — and consider whether the feature belongs in the core or could work as a plugin. It helps us align on direction.

---
© 2026 exc-D inc. and Dixlase contributors

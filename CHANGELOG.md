# Changelog

All notable changes to the Dixlase Blog plugin are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this plugin follows Semantic Versioning.

## [0.5.6] — 2027-01-01

Version 0.5.6 is named by the maintainer; it collects every change since 0.5.5 (#304, #306).

### Added

- The blog settings take a name for the blog index on this site. It is used for the index heading and page
  title, the breadcrumb, the front-page body's title, the `[blog]` shortcode's link, the sidebar and search
  labels and the feed's title and description. Left empty, the translated "Blog" is used, so nothing changes
  until a site sets one (#306)

### Fixed

- The confirmation modals of the admin screens (move to trash, delete permanently, tag edit and delete,
  category delete, comment delete and the personal data confirmation) open under the strict (CSP) Alpine
  build: the buttons call core's `$openModal` magic (#304)

## [0.5.5] — 2026-12-21

Version 0.5.5 is named by the maintainer; it collects every change since 0.5.4 (#297, #299).

### Added

- Categories and tags can be managed from the command line: `dls:blog:category:list`, `create`, `update`
  and `delete`, and the same for `dls:blog:tag`, so the categories and tags a batch of posts needs can be
  prepared before `dls:blog:post:import` (#297).
- The post list shows which editor each entry is written in, with core's `<x-content-editor.type-icon>`
  beside the title; the editor's name is the tooltip and the screen-reader text. `requires.dixlase` is now
  `>=0.3.5`, the first core release with the component (#299).

## [0.5.4] — 2026-12-18

Version 0.5.4 is named by the maintainer; it collects every change since 0.5.3 (#289, #290, #293).

### Changed

- The plugin is licensed under the GNU General Public License version 3, without "or later". The
  source headers and the license fields in the manifests now say `GPL-3.0-only`; the text of
  `LICENSE` is unchanged (#293).

### Development

- Vite is updated to 8.3.7 for CVE-2026-140097, which concerns a development server exposed to the
  network (#290).
- The deploy workflow reconciles the recorded versions after deploying (#289).

## [0.5.3] — 2026-12-13

Version 0.5.3 is named by the maintainer; it collects every change since 0.5.2 (#286). It requires
core 0.3.2 or later.

### Changed

- The post editor uses core's shared editor parts instead of its own copies: the public-URL block,
  the preview's title and frame listener, the publish-settings section with its date handling,
  the SEO helper, and the source-language field. With an SEO plugin from 0.2.12 the SEO fields are
  its editor section; an older one falls back to its meta fields. Nothing a member sees or
  submits should change (#286, fixes #285).

## [0.5.2] — 2026-12-11

Version 0.5.2 is named by the maintainer; it collects #281 and #282.

### Fixed

- The `[blog]` shortcode's own text sets its size instead of inheriting the host page's, as the
  cards already do: the link to the index and the list layout's date at `0.875rem`, the list
  layout's title at `1rem` (#281, fixes #278).

### Changed

- The post and category screens ask core whether locale URLs are on, and the post sidebar shows
  core's translate button, asking the registered translation UI providers whether there is one
  for the post (#282, fixes #144). With a translation provider that implements both, the screens
  behave as before.

## [0.5.1] — 2026-12-11

Version 0.5.1 is named by the maintainer; it collects #275 and #277.

### Changed

- The post editor follows the layout of the other content editors (#275, fixes #274). The title
  sits in the centre column above the body; the first sidebar section is "Slug & excerpt" and
  starts closed. A new "Listing & comments" section holds "Pin to the top" and "Comments", and
  "Publish" holds the status, the publish date and the close date.

### Added

- The post's URL is shown under the preview button for every post, with a copy button (#275,
  #277, fixes #276). It reads "Public URL" for a visible post and "URL when published" for a new
  post, a draft or a scheduled post, and follows the slug field as it is typed. The open link is
  offered only for a visible post whose slug is unchanged.

## [0.5.0] — 2026-12-06

### Upgrade notes

- 0.5.0 is a minor release named by the maintainer. Nothing breaks, but on a site where the
  Dixlase Cookie banner is on, YouTube and X embeds in posts now wait for the visitor's consent.
  Install Dixlase Cookie 0.2.0 or later first: the X embed needs its script re-run on consent.

### Added

- YouTube embeds in a post body load only after the visitor allows the `embed_youtube`
  category in the Cookie banner; until then a placeholder with a "Show content" button is shown
  (#268). Without an active cookie-consent banner, embeds render as before.
- X posts pasted into a post body (the official `twitter-tweet` blockquote with `widgets.js`)
  are held back the same way until the visitor allows `embed_x` (#270). Showing them also needs
  the X hosts in the site's CSP custom directives.
- The translation editor's "Preview" button for a post opens the site view in the requested
  locale, with the field values the editor is currently showing standing in for the stored
  translation. Opt in to the editor's `multilingual_content` preview flow by declaring
  `preview_route` on the `dixlase-blog:post` entry in `plugin.json`, and the button appears
  as soon as a translation provider that reads the key is installed (#266).

## [0.4.2] — 2026-11-23

### Upgrade notes

- Requires Dixlase core 0.2.18 or later, for the front page body contract.

### Added

- The blog's top page can be shown as a theme's front page body. The listing is rendered by the
  blog, so every setting that decides how it looks (the layout, the full text, posts per page, the
  card fields, the sidebar) applies without the theme knowing any of their keys (#263).
- A post's preview links back to the editor, and reuses one preview tab instead of opening a new
  one each time (#262).

### Development

- The deploy runs on a tag rather than on a merge (#260).

## [0.4.1] — 2026-11-17

### Added

- `dls:blog:post:import` and `dls:blog:post:export` handle a post's custom CSS and JS, and HTML
  posts. New front matter keys `editor`, `custom_css` and `custom_js` name files next to the post
  file; the editor's rules apply (scripts need a member who may author them, custom JS is for HTML
  posts only), and a relative `<img src>` in an HTML body is imported into the media library.
  With `--output`, the export writes the CSS and JS next to the file so it imports back unchanged
  (#252, fixes #251).
- An `@[service](URL)` line alone in its paragraph in an HTML post is shown as an embed, the same
  way as in Markdown. It needs core 0.2.18; on an older core the body is shown as written
  (#256, fixes #255).

### Changed

- Taking in a post's file changes now says they were **applied**, not published, matching core
  (#254, fixes #253).

## [0.4.0] — 2026-11-12

### Breaking

- `dls:blog:post:import --as` no longer accepts a member ID. Pass the member's account name or
  e-mail address: a value containing `@` is an e-mail address, anything else an account name, so
  a mistyped number cannot name another member (#246, fixes #245).
- `--allow-non-local` is removed from the import. Outside `APP_ENV=local` the import now asks for
  confirmation, as `migrate` does in production; pass `--force` to run without asking. A run
  that cannot answer (no terminal) stops (#248, fixes #247).

### Added

- `dls:blog:post:export {post}` writes a Markdown post as the file the import reads, to standard
  output or to `--output=<path>`. It carries a `revision` token for the post's version (#241,
  fixes #235).
- Re-importing a file no longer overwrites changes made in the admin since the file was taken:
  a stale `revision`, or a post last saved outside the import, is refused unless `--overwrite`
  is given. Import revisions are recorded with the new type `import` (#242, fixes #236).
- `--draft` saves every imported post as a draft, and refuses rather than unpublishes an existing
  published or scheduled post (#243, fixes #238).
- The import takes several files or directories at once. A directory stands for the `*.md`
  files directly inside it; each file is imported on its own, and the command fails when any
  file failed (#244, fixes #237).
- `--storage=file|database` chooses where an imported post is stored, and moves an existing post
  there as the editor does (#234, fixes #233).

### Fixed

- An imported `seo:` block that names only one key no longer clears the other (#240, fixes #239).

## [0.3.7] — 2026-11-10

### Changed

- The plugin states PHP 8.3 as its floor, as core does, instead of 8.2 (#230, fixes #229).

### Development

- The tests run on the newest MySQL and MariaDB LTS (9.7, 12.3) alongside SQLite for every PHP
  version, on the supported floor (MySQL 8.4, MariaDB 10.11) for PHP 8.3, and, as a warning only,
  on MySQL 8.0 and MariaDB 11.8 (#228, part of Dixlase/dixlase-core#981).

## [0.3.6] — 2026-11-09

### Development

- A release is deployed automatically when it lands on `main`, as the other plugins' releases
  are, instead of waiting for a manual run (#224, fixes #223).
- The tests run on every PHP version from 8.3 up: 8.3, 8.4, 8.5, and 8.6 while it is a
  development build, on SQLite and MariaDB alike (#225, part of Dixlase/dixlase-core#977).

No change to the plugin itself.

## [0.3.5] — 2026-11-08

### Added

- Publishing a post is a permission of its own, `blog.publish` (#220, fixes #219). Editors and
  above hold it by default, so no existing role changes. A role without it can write drafts but
  cannot publish or schedule a post, and cannot save, trash, restore or restore a revision of a
  post that is already published or scheduled; the edit screen says so and offers only Draft.
  `dls:blog:post:import` follows the same rules for the member named by `--as`. Scheduled
  publishing is unaffected.

## [0.3.4] — 2026-11-06

### Added

- `dls:blog:post:import` creates or updates a post from a Markdown file with front matter
  (#211, fixes #210). The input goes through the same validation and saving as the post editor,
  under the member named by `--as`, and an existing slug updates that post as a new revision.
  Relative image paths in the file are imported into the media library and replaced by the
  media item. New posts are drafts unless the file says otherwise, `--dry-run` checks the file
  without writing anything, and `--json` prints the result. It runs only when `APP_ENV` is
  `local`, unless `--allow-non-local` is given.

### Changed

- Requires Dixlase core 0.2.8 or later (`requires.dixlase: >=0.2.8`), whose media importer the
  command uses.

## [0.3.3] — 2026-11-06

### Changed

- The front-end build uses Vite 8 (8.3.6), as the core and the other extensions do (#216).
  Vite 5 had advisories with no fix inside 5.x. The built files get new names, since their
  names are content hashes.

## [0.3.2] — 2026-11-06

### Changed

- SCSS is compiled with `sass-embedded` only; the unused `sass` package is no longer installed
  (#213). The built stylesheet is unchanged.

## [0.3.1] — 2026-11-06

### Added

- The tag field of the post form suggests the blog's existing tags as you type, with their post
  counts, and offers to create a new tag below them (#206, fixes #205). Space, a leading `#` and
  Backspace behave as before.

### Fixed

- The live preview shows the post's title again instead of the featured image's media ID, and
  typing in the title field reaches it (#204, fixes #203).

### Changed

- The front-end assets are built once, when the plugin is released, and ship with it in
  `resources/assets`. A site no longer builds them itself (#207).

## [0.3.0] — 2026-11-01

### Added

- **A post can be stored as files** (#196, fixes #193). In the advanced admin mode its body, CSS and
  JavaScript can live under `storage/app/private/dixlase-blog/posts/<id>/`, to be edited locally and
  deployed. A post stored this way takes part in core's file-stored content layer: a change made to
  its files outside the admin waits on the edit screen until someone publishes it, is audited, and
  counts towards the admin's banner of pending changes. A Storage settings screen chooses where new
  posts go and the publish mode. Existing posts stay in the database. **This adds a migration** (a
  `storage_type` column and two content hashes on the posts table); see *Upgrade notes*.
- The blog settings open from a group in the admin sidebar, one screen per area: Listing, Sidebar,
  Share buttons and Comments (#184, fixes #181). `/blog/settings` still opens the Listing screen.
- Blog tags have a screen of their own under the blog menu, to list, add, rename and delete them
  (#192, fixes #191). Deleting a tag leaves its posts; editors may list, add and rename, and
  deleting is for administrators.
- The Listing screen chooses which fields the posts show — featured image, date, author, categories,
  tags, comment count — for the cards, the latest posts and the `[blog]` shortcode's full layout,
  and whether the cards show the excerpt (#185, fixes #182; #187, fixes #186).
- The top page's latest posts can show each post's excerpt, followed by a *Read more* link, instead
  of its full text (#187, fixes #186).
- The post cards can be laid out in one column, with the featured image beside the text (#188, fixes
  #183).
- A new post starts in the admin's own language when the site serves it, and on a site with several
  languages a saved post's language can be changed; the text stays and the translations move with it
  (#200, fixes #133).
- The post editor's right sidebar is grouped into sections that open and close, built on core's
  sidebar-section part (#202, fixes #201).

### Changed

- **This release needs core 0.2.0** (`requires.dixlase` is `>=0.2.0`).
- The recent posts widget shows each date above its title, as the cards and the post page do (#190,
  fixes #189).
- Both READMEs open with the social preview image (#179, fixes #178).

### Fixed

- A post kept as files is rendered through core's file-content resolver, so the page shows what core
  decides a visitor should see rather than the stored column (#198, fixes #197).

### Development

- The tests can be run by hand against another core ref (#195, fixes #194).

### Upgrade notes

- This release adds the migration
  `0001_01_01_000013_add_storage_type_and_content_hashes_to_dixlase_blog_posts`. An update from the
  admin panel runs it. A site that receives the plugin by a git deploy runs `php artisan
  dls:plugin:migrate DixlaseBlog --force` right after the files arrive; until then the blog pages
  cannot read the new columns.

## [0.2.0] - 2026-10-30

### Added

- A `[blog]` shortcode lists the latest posts wherever content goes through core's shortcode parser,
  such as the front page (#168, fixes #167). `count` (1 to 50, default 3), `layout` (`cards`, `list`
  or `full`), `category` / `tag` (a slug) and `link` (whether to link to the blog) choose what it
  shows. It renders nothing when there are no posts.
- A Markdown post carries its own CSS, as an HTML post does, so the classes it gives elements
  (`{.class}`) have something to style them (#163, fixes #162). The post page, the previews and the
  top page in full load it; JavaScript stays HTML-only. Only members who may author scripts (ADMIN
  and above) set the CSS, and an editor who saves the post keeps the CSS an admin wrote. The editor
  shows the CSS tab for Markdown with core 0.1.20 or later; on an earlier core the tab stays
  HTML-only and nothing else changes.

### Changed

- A scheduled post is marked published once its publish datetime has passed (#177, fixes #176). It
  appeared on the site on time, but the admin kept calling it scheduled.
  `dls:blog:publish-scheduled` runs every minute from the scheduler; it records no revision and
  leaves `updated_at` alone. A post still appears on time when the scheduler runs late.
- `requires.dixlase` states the oldest core this works on as a floor (`>=0.1.13`) rather than a
  caret, so a core 0.2 release does not refuse to install or update it (#180;
  Dixlase/dixlase-core#790).
- The plugin thumbnail is replaced with a version with an adjusted layout and colours (#171, fixes
  #170).

### Fixed

- The publish and close datetimes of a post are read and saved in the site's display timezone (#165,
  fixes #164). They were read as UTC, so on a site displaying `Asia/Tokyo` a post scheduled for
  10:00 went live at 19:00. The help text names the timezone.
- A post saves when an empty tag or category field arrives as `null` rather than `''` (#173, fixes
  #169). It was refused with a validation error.

### Development

- Pull requests against `next`, the development branch, run the checks (#161, fixes #160).
- The release build compares the files with the signature manifest at the tag and stops before
  building the ZIP on a mismatch (#166; part of Dixlase/dixlase-core#520).
- The deploy workflow recognises a checkout of this repository by its identity rather than by the
  text of its URL, and a site it refuses no longer holds the update back from the others (#172;
  fixes Dixlase/dixlase-core#518 and #519).
- `Plugin Lint` lets a stale signature through on `next` and on pull requests; the plugin is signed
  only at a release (#175, fixes #174).
- `BlogAdminBarEditLinkTest` pins its locale, so it passes where `APP_LOCALE` is not English (#159,
  fixes #158).

## [0.1.4] - 2026-10-24

### Added

- The blog settings choose how the top page (`/{blog}`) shows posts: as cards (the default,
  unchanged) or the latest posts in full (#155, fixes #154). In full, each post shows its date,
  author, linked title, featured image, body, categories and tags; pinned posts come first, and an
  HTML post's own CSS is loaded but not its JavaScript. "Posts per page" now applies to both
  layouts, and its default drops from 12 to 10; a site that already stored a count keeps it. The
  category, tag and date archives keep their cards.
- The post editor shows the post's URL under "Author info" (#148, fixes #147). A post readers can
  see links to its page; a draft, a scheduled post or a closed post links to the preview, with a
  note that it is not public yet. A new post shows nothing until it has been saved.
- A published post's page offers core's admin bar a link to the post's edit screen, for a member
  signed in to the admin who may edit posts (#157, fixes #156). The link appears with Dixlase
  0.1.19 or later.

### Fixed

- The live preview in the post editor starts below the theme's fixed header, so the post title is
  no longer hidden under it (#153, fixes #152).
- In the tag field, confirming an input-method conversion with Enter or Space no longer adds the
  unconverted text as a tag (#146, fixes #145).

### Changed

- The package descriptions call the product Dixlase instead of Dixlase CMS (#149).

### Development

- `BlogPostSeoPageMetaTest` ends as skipped, instead of as six failures, when DixlaseSEO is loaded
  (#151, fixes #150). No runtime code changed.

## [0.1.3] - 2026-10-20

### Added

- With the HTML editor, a post can carry its own CSS and JavaScript, under the same rules as
  DixlasePages (#143, fixes #142). Only members who may author scripts (ADMIN and above) see the
  tabs. The code is kept in revisions and served as `/blog/{slug}/custom-style.css` and
  `custom-script.js` for a published HTML post only. The live preview applies the CSS as it is
  typed; the new-tab preview runs the JavaScript as well.

### Upgrade notes

This release adds a database migration (two columns on the posts table). Plugin migrations are
not run by `php artisan migrate`. Updating with `dls:plugin:update` runs it; a site that receives
the files another way runs `php artisan dls:plugin:migrate DixlaseBlog --force` once.

## [0.1.2] - 2026-10-18

### Added

- The "Preview" button on the post editor shows the text being edited, before it is saved, and
  works on the create screen as well, where it used to be disabled (#141, fixes #140). Nothing is
  written while previewing. The preview is rendered in the post's source language and sent with
  `noindex, nofollow`.

### Changed

- The README, comments, tests, language files, `plugin.json` and this changelog no longer name plugins that are not distributed publicly. Each integration is
  described by the core mechanism it goes through (#137, fixes #136; #139, fixes #138). No behaviour changed.

## [0.1.1] - 2026-10-17

### Added

- Each language shares its own OGP image (#135, fixes #134). The translation editor takes an OGP
  image per language (`seo_ogp_media_id`, type `media`). In a translated language a shared post
  shows that language's OGP image, else its featured image, then the source language's SEO image
  and featured image, then the site's default. The source language is unchanged. Needs
  DixlaseSEO 0.2.3.

### Fixed

- The "Preview" button opens a draft that has no publish date again, instead of a 500 error
  (#132, fixes #131). A post with no publish date has no previous or next post.

## [0.1.0] - 2026-10-16

The first release (#13).

### Added

- Category reordering with buttons (#110, #113): every row has up, down and "move into the
  category above" buttons, for keyboard and touch users. The row moves in place and the tree is
  saved like a drop; focus stays on the pressed button, and the save status is read out.
- Comment counts in the post list (#116): published comments, and the ones waiting for approval as
  a link to the comments screen's Pending tab.
- The comment rate limit is set on the settings screen (#123): a number of comments per period
  from one IP address, five per ten minutes by default.
- A plugin thumbnail for the plugin list (#109, #119).
- A featured image per language (#99). The translation editor takes a featured image for each
  language. The post page, the lists, related posts and the fallback OGP
  image show it, and fall back to the post's own image when none is set or the media item is gone.
- Commenters' personal data (#63). An ADMIN finds every comment written with one e-mail address
  (the trash included) and removes the name, e-mail and IP address from them or deletes them.
  IP addresses are kept for a set number of days (30 by default; 0 keeps none) and then cleared by
  the daily `dls:blog:prune-comment-ips` task. Trashed comments are offered to core's database
  cleanup. The comment form links the privacy policy a plugin provides, else a URL set on the
  settings screen.
- A comments screen (#62): every post's comments in tabs (pending, published, spam, trash), with
  approve, unpublish, mark as spam, trash and restore, singly or in bulk, and a reply as the site
  (which approves the comment it answers). Editors moderate; deleting a comment for good stays with
  ADMIN. A new visitor comment is e-mailed to the address on the settings screen, or to the site's
  system admin address, and the dashboard shows how many comments wait for approval.
- Comments on posts (#61). The settings screen turns them on (off by default), chooses whether a
  new comment is published at once or held for approval, can close comments a number of days after
  publishing, and holds a comment with too many links. Each post follows the blog setting or is
  opened or closed on its own. Visitors give a name, an e-mail address (never shown) and consent to
  the privacy notice (linked when a plugin provides one); an editor or above signed in comments
  as the site. Replies nest to any depth, comments are shared by every language of a post, and the
  cards show the comment count. Spam is kept down by core's CAPTCHA (the form is listed in its
  settings), a rate limit and a honeypot field. Overridable as `front/_comments.blade.php` and
  `front/_comment.blade.php`.
- The blog's URL prefix can be changed on the settings screen (`/blog` by default, e.g. `/news`)
  (#79). Through core's route slug registry, a prefix another plugin, the admin URL or a reserved
  word already uses is refused, as are the site's language codes; other plugins' checks see the
  blog's prefix too. The route cache is cleared when the prefix changes.
- Breadcrumbs on every public blog page — Home > Blog > the category path, the date or the search
  > the page — with matching BreadcrumbList structured data (#60). Overridable as
  `front/_breadcrumbs.blade.php`.
- Share buttons under each post for X, Facebook and LINE, and a copy-link button (#59). They are
  plain links, so nothing from these services loads until a reader clicks; the settings screen
  chooses which show. A small front script (`js/front.js`) handles the copy button.
- The post page links the previous and next visible posts and lists up to three related posts
  (sharing a category or tag, most shared first) (#58). Overridable as `front/_post-nav.blade.php`
  and `front/_related.blade.php`.
- A sidebar on the blog index, archives and post pages (#57), set up on the settings screen: on
  or off, left or right, and which items show in which order (search, categories with post counts,
  recent posts, monthly archive, calendar, tags). It moves below the content on narrow screens.
  Each item is its own overridable template under `front/sidebar/`, and every page now renders
  through `front/_layout.blade.php`.
- The settings entry in the Blog menu reads "Blog Settings" (#70).
- Month and day archives (`/blog/2026/10`, `/blog/2026/10/10`) and a blog search
  (`/blog/search?q=`) (#56). Search matches every word in the title, excerpt or body of the text a
  post was written in; translations are not searched yet. Search results send
  `X-Robots-Tag: noindex`.
- Posts can be pinned to the top of the blog index (#55), with a toggle on the edit screen; the
  card shows a "Pinned" badge. Archives and the feed keep date order. Run the plugin's migrations
  to add the column.
- A blog settings screen (#54), under the Blog menu and behind the plugin card's Settings button,
  for ADMIN and above. Its first setting is the number of posts per page on the index and the
  archives (default 12). Run the plugin's migrations to add the settings table.
- Editors can write posts (#31). They create, edit, preview and trash posts, restore them
  from the trash, work with revisions and manage categories; permanent deletion, deleting
  a category and protecting a revision stay with ADMIN. Writing an HTML body is still
  ADMIN-only. The defaults are in `config/admin/roles.php` and can be changed per role in
  the admin panel.
- With DixlaseSEO 0.2.0 or later, a shared post shows its own title, its OGP image or else its
  featured image, and `og:type` `article` (#26). Older DixlaseSEO versions keep working as before.
- DixlaseSEO integration (#11): published posts appear in the sitemap, blog pages offer
  their other-language URLs for hreflang, and each post has an SEO description and OGP
  image on its edit screen. The description is translatable and falls back to the
  excerpt. Nothing changes when DixlaseSEO is not installed.
- Default templates and styles for the blog index, post, category and tag pages, with
  previous / next pagination and dark mode (#12). A site or theme overrides a template
  under `custom/plugins/DixlaseBlog/resources/views/` or
  `themes/<theme>/plugins/DixlaseBlog/resources/views/`, as with DixlasePages; the old
  `themes/<theme>/views/dixlase-blog/` path is no longer read.
- Posts can be translated (#8). A post is written in one language,
  chosen when it is created, and other languages are added as translations sharing the
  post's slug. Where a translation is missing, the original text is shown.
- Category and tag names can be translated the same way (#9); slugs stay shared. A
  category's language is chosen when it is created, and a new tag takes the language of
  its post. Run the plugin's migrations to add the language column.

### Fixed

- Reordering categories by drag and drop saves again (#107). Every save sent an empty tree and
  was refused, and the error showed as "[object Object]".
- The comments screen and the personal data screen show their titles instead of a translation key
  (#115). A test now checks that every admin page has a title in English and Japanese.
- The post editor's "Preview" button opens the post again (#105). The preview moved under the
  admin URL: core keeps the admin session apart from the front one, so the front route never saw
  the admin login and answered 404 for every post.
- The live preview beside the post editor shows the featured image, and follows when it is
  chosen, changed or removed in the sidebar (#97).
- The post editor's "Preview" button opens drafts, scheduled and closed posts too (#96). It opens
  `/{blog}/preview/{id}`, which shows a post in any status in the site's layout to members who may
  edit posts, with a banner, `noindex` and no caching; anyone else gets 404.
- Post and category slugs may contain underscores (#95).
- The post editor with core's shared content editor (#93): a Markdown post no longer shows a
  second preview inside the editor, the editor fits beside the right sidebar again after the
  sidebar is closed and reopened, and the title and status carry the required badge.
- Saving a post with an existing tag whose slug does not come from its name (such as the sample
  tag 「はじめまして」) no longer fails with a 500 error (#72).
- The revision diff screen labels the category and tag rows instead of showing translation
  keys (#49).
- Restoring a post from the trash, or restoring a revision, no longer gives it a slug that
  another post uses; it takes the next free one (such as `hello-2`) and the message says so (#43).
- A post saved as scheduled appears once its publish date passes; it used to stay hidden for
  good (#42). A scheduled post now needs a publish date.
- Editing a category no longer fails with "The slug has already been taken" when its slug is
  unchanged, and a category can no longer be chosen as its own parent (#45).
- The language badge on the post edit screen names the language in the admin's language
  ("日本語" in the Japanese admin) instead of its English name (#37).
- Saving a new post or creating a category no longer fails with a 500 error on MySQL (#33).
  Fields left empty are stored as NULL instead of an empty string.
- The admin routes moved to `routes/admin.php` (#21): the admin screens no longer sit under
  a language prefix, and they get the same middleware as core's admin screens, including
  the role check (`config/admin/roles.php`; without one, ADMIN and above).
- A bare `php artisan migrate` no longer tries to re-create the blog's tables; the plugin's
  migrations run only through core's plugin migrator (#28).
- Post, category and tag pages open under a language prefix such as `/en/blog/{slug}`;
  they used to read the language as the slug (#10). Links and the RSS feed stay in the
  current language, and the blog index links its feed.

### Changed

- The package metadata describes 0.1.0 (#121): the description, tags and permission notes in
  `plugin.json`, the `composer.json` description, and `license-info.json` (GPL-3.0-or-later with
  the dual-license header). The README is rewritten for 0.1.0 in both languages (#122).
- The post editor uses the live preview of core's shared content editor (#90), with the blog's own
  frame and renderer, instead of a split pane of its own; the title and the featured image are sent
  to it from the sidebar. Requires Dixlase 0.1.13.
- Wider blog on large screens (#98): from Tailwind's `xl` the blog grows to 80rem and from `2xl`
  to 96rem, a post beside the sidebar fills its column, and listings show three cards beside the
  sidebar at `2xl`. Every media query uses Tailwind's breakpoints. The translation screen names
  the types "Blog post", "Blog category" and "Blog tag", and the category tree's action buttons
  line up at every depth.
- The category screen builds the tree in place (#88). A row's + creates a child under it, and
  "Move up a level" moves a child or grandchild next to its parent, so the parent select box is
  gone from both forms. Categories nest three levels deep at most; the forms, the reorder endpoint
  and drag and drop all refuse a fourth, and while dragging the drop target is highlighted. Edit
  and delete are icon buttons, as on the post list. A form that fails validation opens again with
  its errors.
- The post trash uses the same table as the post list: ID column, deletion date, Actions header
  and icon buttons, and cards at phone width (#85).
- The admin screens name their Alpine components and pass values through `data-*` attributes
  (post form, post editor, tag input, category reorder), ready for the CSP build of Alpine (#84).
- The admin post list shows each post's permalink instead of its slug (a link while the post is
  public) and uses the DixlasePages table: ID column, status badge, Actions header, icon buttons
  (#74).
- A click anywhere on a post card in the listings opens the post; the category and tag chips
  still open their archives (#52). Hovering a card lightens its background; the title keeps its
  colour (#64).
- The built front-end assets under `resources/assets/` are no longer tracked in git, and
  their file names carry a content hash so browsers pick up a new build (#5). Run
  `npm run build` in a local checkout.

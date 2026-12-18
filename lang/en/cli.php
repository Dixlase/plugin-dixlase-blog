<?php

/**
 * This file is part of Dixlase Blog.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase Blog is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 */

/*
 * The dls:blog:category:* and dls:blog:tag:* commands (#296).
 */
return [
    'not_local' => 'APP_ENV is ":env", not "local". This changes the blog\'s categories or tags on this site.',
    'nothing_saved' => 'Nothing was saved.',
    'no_changes' => 'Nothing to change.',
    'parent_or_no_parent' => 'Give --parent or --no-parent, not both.',

    'no_categories' => 'There are no categories.',
    'category_not_found' => 'No category has the slug ":slug".',
    'category_would_create' => 'Would create the category ":label" (slug: :slug, parent: :parent).',
    'category_created' => 'Created category #:id ":label" (slug: :slug, parent: :parent).',
    'category_would_update' => 'Would change the category ":slug".',
    'category_updated' => 'Changed the category ":slug".',
    'category_would_delete' => 'Would delete the category ":label" (:slug); :posts post(s) would lose it.',
    'category_deleted' => 'Deleted the category ":label" (:slug); :posts post(s) lost it.',

    'no_tags' => 'There are no tags.',
    'tag_not_found' => 'No tag has the slug ":slug".',
    'tag_would_create' => 'Would create the tag ":name" (slug: :slug).',
    'tag_created' => 'Created tag #:id ":name" (slug: :slug).',
    'tag_would_update' => 'Would change the tag ":slug".',
    'tag_updated' => 'Changed the tag ":slug".',
    'tag_would_delete' => 'Would delete the tag ":name" (:slug); :posts post(s) would lose it.',
    'tag_deleted' => 'Deleted the tag ":name" (:slug); :posts post(s) lost it.',
];

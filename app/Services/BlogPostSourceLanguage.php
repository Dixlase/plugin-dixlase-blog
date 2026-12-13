<?php

/**
 * This file is part of Dixlase Blog.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase Blog is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace Plugins\DixlaseBlog\App\Services;

use App\Services\I18n\SourceLanguageChange;
use Plugins\DixlaseBlog\App\Models\BlogPost;

/**
 * Changing the language a saved post is written in (#133)
 *
 * The post's own text stays where it is; only the language labels move.
 * The usual reason to change it is a post saved under the wrong language,
 * whose text is already in the language being chosen. A translation filed
 * under that language is then in the old one, so it moves there.
 *
 * The work is core's SourceLanguageChange (#285), which reaches the
 * translations through the TranslationResolver contract; this names the
 * post's translatable fields once.
 */
final class BlogPostSourceLanguage
{
    /**
     * The fields plugin.json declares translatable for dixlase-blog:post.
     */
    public const TRANSLATABLE_FIELDS = [
        'title',
        'excerpt',
        'content',
        'seo_description',
        'featured_media_id',
        'seo_ogp_media_id',
    ];

    /**
     * Whether the post has a translation of any field in the locale,
     * published or not.
     */
    public function hasTranslation(BlogPost $post, string $locale): bool
    {
        return $post->exists && $this->change()->hasTranslation($post, self::TRANSLATABLE_FIELDS, $locale);
    }

    /**
     * @param  list<string>  $locales
     * @return list<string>
     */
    public function translatedLocales(BlogPost $post, array $locales): array
    {
        return $post->exists ? $this->change()->translatedLocales($post, self::TRANSLATABLE_FIELDS, $locales) : [];
    }

    /**
     * Move the translations filed under the new language to the old one.
     */
    public function move(BlogPost $post, string $from, string $to): void
    {
        $this->change()->move($post, self::TRANSLATABLE_FIELDS, $from, $to);
    }

    private function change(): SourceLanguageChange
    {
        return app(SourceLanguageChange::class);
    }
}

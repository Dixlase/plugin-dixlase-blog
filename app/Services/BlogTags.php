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
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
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

use App\Helpers\LocaleHelper;
use Illuminate\Validation\Rule;
use Plugins\DixlaseBlog\App\Models\BlogPost;
use Plugins\DixlaseBlog\App\Models\BlogTag;

/**
 * Adding, renaming and deleting tags (#296)
 *
 * The Tags screen and the dls:blog:tag:* commands both go through here,
 * so a tag is checked and saved the same way from either. Tags are also
 * made from the post form and by the import, by name (BlogPostService).
 */
class BlogTags
{
    /**
     * Rules for a tag. The name and the slug are each unique across tags;
     * $exceptId is the tag being renamed.
     *
     * @return array<string, mixed>
     */
    public static function rules(?int $exceptId = null): array
    {
        $unique = fn (string $column) => Rule::unique('plg_dixlase_blog_tags', $column)->ignore($exceptId);

        return [
            'name' => ['required', 'string', 'max:'.BlogTag::NAME_MAX, $unique('name')],
            'slug' => ['nullable', 'string', 'max:'.BlogTag::NAME_MAX, 'regex:'.BlogPost::SLUG_PATTERN, $unique('slug')],
            // Used only while the site serves several languages.
            'lang' => ['nullable', 'string', Rule::in(LocaleHelper::supportedLocales())],
        ];
    }

    /**
     * Save a new tag from validated input. A blank slug is made from the
     * name; the language is the one chosen, or the site's.
     *
     * @param  array{name: string, slug?: ?string, lang?: ?string}  $data
     */
    public function create(array $data): BlogTag
    {
        return BlogTag::create([
            'name' => $data['name'],
            'slug' => BlogTag::freeSlug($data['slug'] ?? null, $data['name']),
            'lang' => $this->chosenLang($data['lang'] ?? null) ?? LocaleHelper::getSiteDefaultLocale(),
        ]);
    }

    /**
     * Rename a tag from validated input. A blank slug is made from the
     * name again; the language is kept unless one is chosen.
     *
     * @param  array{name: string, slug?: ?string, lang?: ?string}  $data
     */
    public function update(BlogTag $tag, array $data): BlogTag
    {
        $tag->update([
            'name' => $data['name'],
            'slug' => BlogTag::freeSlug($data['slug'] ?? null, $data['name'], $tag->id),
            // A tag saved without one (the sample tag) takes the site's language.
            'lang' => $this->chosenLang($data['lang'] ?? null) ?? $tag->lang ?? LocaleHelper::getSiteDefaultLocale(),
        ]);

        return $tag;
    }

    /**
     * Delete a tag. Its posts stay and only lose it (the pivot rows cascade).
     */
    public function delete(BlogTag $tag): void
    {
        $tag->delete();
    }

    /**
     * The chosen language, honoured only while the site serves several.
     */
    public function chosenLang(?string $lang): ?string
    {
        return LocaleHelper::localeUrlRoutingEnabled() && filled($lang) ? $lang : null;
    }
}

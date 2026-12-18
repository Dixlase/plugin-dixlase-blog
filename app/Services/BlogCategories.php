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
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Plugins\DixlaseBlog\App\Models\BlogCategory;
use Plugins\DixlaseBlog\App\Models\BlogPost;

/**
 * Adding, changing and deleting categories (#296)
 *
 * The Categories screen and the dls:blog:category:* commands both go
 * through here, so they check and save a category the same way: the same
 * rules, the same slug made from the label, the same place at the end of
 * its siblings. The tree itself (depth, cycles, the depth limit) is kept
 * by BlogCategory's saving hooks, which throw a DomainException.
 */
class BlogCategories
{
    /**
     * Rules for a new category.
     *
     * @return array<string, mixed>
     */
    public static function createRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:200', 'regex:'.BlogPost::SLUG_PATTERN,
                Rule::unique('plg_dixlase_blog_categories', 'slug'),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:plg_dixlase_blog_categories,id'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'lang' => ['nullable', 'string', Rule::in(LocaleHelper::supportedLocales())],
        ];
    }

    /**
     * Rules for changing a category. Its language is fixed once made.
     *
     * @return array<string, mixed>
     */
    public static function updateRules(?int $categoryId): array
    {
        $slugRule = Rule::unique('plg_dixlase_blog_categories', 'slug');
        if ($categoryId !== null) {
            $slugRule = $slugRule->ignore($categoryId);
        }

        return [
            'label' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:'.BlogPost::SLUG_PATTERN, $slugRule],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:plg_dixlase_blog_categories,id',
                // Disallow self-parent at the validation layer; the model's
                // saving hook also catches this and any deeper cycles.
                $categoryId !== null
                    ? Rule::notIn([$categoryId])
                    : 'string',
            ],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Save a new category from validated input. A blank slug is made from
     * the label, a blank language is the site's, and with no order it goes
     * after its siblings.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException when the place in the tree is not allowed
     */
    public function create(array $data): BlogCategory
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, (string) $data['label']);
        $data['lang'] = filled($data['lang'] ?? null) ? $data['lang'] : LocaleHelper::getSiteDefaultLocale();
        // Form input is text: "3", not 3.
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $data['parent_id'] = $parentId;
        $data['display_order'] = $data['display_order'] ?? $this->nextDisplayOrder($parentId);

        return BlogCategory::create($data);
    }

    /**
     * Change a category from validated input. A blank slug is made from
     * the label again.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException when the place in the tree is not allowed
     */
    public function update(BlogCategory $category, array $data): BlogCategory
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, (string) $data['label'], $category->id);
        $category->update($data);

        return $category;
    }

    /**
     * Delete a category. Its posts stay and only lose it (the pivot rows
     * cascade). A category with children is refused rather than leaving
     * them without a parent.
     *
     * @throws DomainException when the category has children
     */
    public function delete(BlogCategory $category): void
    {
        if (BlogCategory::query()->where('parent_id', $category->id)->exists()) {
            throw new DomainException(__('dixlase-blog::admin.flash.category_has_children'));
        }

        $category->delete();
    }

    /**
     * The given slug, or one made from the label, numbered on a clash.
     */
    public function resolveSlug(?string $candidate, string $label, ?int $excludeId = null): string
    {
        $base = trim((string) $candidate);
        if ($base === '') {
            $base = Str::slug($label);
            if ($base === '') {
                $base = 'category-'.substr(md5($label.microtime(true)), 0, 8);
            }
        }

        $slug = $base;
        $suffix = 2;
        while (
            BlogCategory::query()
                ->where('slug', $slug)
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * The order that puts a category after the parent's other children.
     */
    public function nextDisplayOrder(?int $parentId): int
    {
        $max = (int) BlogCategory::query()
            ->where('parent_id', $parentId)
            ->max('display_order');

        return $max + 10;
    }
}

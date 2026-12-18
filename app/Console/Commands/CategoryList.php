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

namespace Plugins\DixlaseBlog\App\Console\Commands;

use Illuminate\Console\Command;
use Plugins\DixlaseBlog\App\Models\BlogCategory;

/**
 * List the blog's categories in tree order (#296)
 */
class CategoryList extends Command
{
    protected $signature = 'dls:blog:category:list
                            {--json : Print the categories as JSON}';

    protected $description = 'List the blog categories in tree order, with their slugs and number of posts';

    public function handle(): int
    {
        $all = BlogCategory::query()->withCount('posts')->orderBy('display_order')->orderBy('label')->get();
        $slugs = $all->pluck('slug', 'id');
        $byParent = $all->groupBy(fn (BlogCategory $category) => (string) $category->parent_id);

        // Parents before their children, each level in display order.
        $rows = [];
        $walk = function (string $parentKey) use (&$walk, &$rows, $byParent, $slugs): void {
            foreach ($byParent->get($parentKey, collect()) as $category) {
                $rows[] = [
                    'id' => $category->id,
                    'slug' => $category->slug,
                    'label' => $category->label,
                    'parent' => $category->parent_id !== null ? $slugs->get($category->parent_id) : null,
                    'depth' => (int) $category->depth,
                    'display_order' => (int) $category->display_order,
                    'lang' => $category->lang,
                    'posts' => (int) $category->posts_count,
                ];
                $walk((string) $category->id);
            }
        };
        $walk('');

        if ($this->option('json')) {
            $this->line((string) json_encode(['categories' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($rows === []) {
            $this->line(__('dixlase-blog::cli.no_categories'));

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Slug', 'Label', 'Parent', 'Order', 'Lang', 'Posts'],
            array_map(fn (array $row): array => [
                $row['id'],
                $row['slug'],
                str_repeat('  ', $row['depth']).$row['label'],
                $row['parent'] ?? '',
                $row['display_order'],
                $row['lang'] ?? '',
                $row['posts'],
            ], $rows),
        );

        return self::SUCCESS;
    }
}

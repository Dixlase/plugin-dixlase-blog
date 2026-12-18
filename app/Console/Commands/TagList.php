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
use Plugins\DixlaseBlog\App\Models\BlogTag;

/**
 * List the blog's tags in name order (#296)
 */
class TagList extends Command
{
    protected $signature = 'dls:blog:tag:list
                            {--json : Print the tags as JSON}';

    protected $description = 'List the blog tags, with their slugs and number of posts';

    public function handle(): int
    {
        $rows = BlogTag::query()->withCount('posts')->orderBy('name')->get()
            ->map(fn (BlogTag $tag): array => [
                'id' => $tag->id,
                'slug' => $tag->slug,
                'name' => $tag->name,
                'lang' => $tag->lang,
                'posts' => (int) $tag->posts_count,
            ])
            ->values()
            ->all();

        if ($this->option('json')) {
            $this->line((string) json_encode(['tags' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($rows === []) {
            $this->line(__('dixlase-blog::cli.no_tags'));

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Slug', 'Name', 'Lang', 'Posts'],
            array_map(fn (array $row): array => [$row['id'], $row['slug'], $row['name'], $row['lang'] ?? '', $row['posts']], $rows),
        );

        return self::SUCCESS;
    }
}

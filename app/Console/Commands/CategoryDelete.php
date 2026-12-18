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
use Plugins\DixlaseBlog\App\Console\Commands\Concerns\ManagesTerms;
use Plugins\DixlaseBlog\App\Services\BlogCategories;

/**
 * Delete a blog category, as the Categories screen does (#296)
 *
 * Its posts stay and only lose the category. A category with children is
 * refused: move or delete them first.
 */
class CategoryDelete extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:category:delete
                            {category : The slug of the category to delete}
                            {--dry-run : Check and show what would be deleted, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Delete a blog category; its posts stay';

    public function handle(BlogCategories $categories): int
    {
        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $category = $this->categoryBySlug((string) $this->argument('category'));
        if ($category === null) {
            return self::FAILURE;
        }

        $json = $this->categoryJson($category);
        $posts = $category->posts()->count();

        $done = $this->write(function () use ($categories, $category): bool {
            $categories->delete($category);

            return true;
        });
        if ($done === null) {
            return self::FAILURE;
        }

        $this->printOutcome(__($this->isDryRun() ? 'dixlase-blog::cli.category_would_delete' : 'dixlase-blog::cli.category_deleted', [
            'label' => $json['label'],
            'slug' => $json['slug'],
            'posts' => $posts,
        ]), ['action' => 'delete', 'category' => $json, 'posts' => $posts]);

        return self::SUCCESS;
    }
}

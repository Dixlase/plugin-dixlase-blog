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
use Plugins\DixlaseBlog\App\Models\BlogCategory;
use Plugins\DixlaseBlog\App\Services\BlogCategories;

/**
 * Add a blog category, as the Categories screen does (#296)
 */
class CategoryCreate extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:category:create
                            {label : The category\'s name, as shown on the site}
                            {--slug= : The URL slug (default: made from the label)}
                            {--parent= : The parent category\'s slug (default: a top-level category)}
                            {--order= : The position among its siblings (default: after them)}
                            {--lang= : The language the name is written in (default: the site\'s)}
                            {--dry-run : Check and show what would be created, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Add a blog category';

    public function handle(BlogCategories $categories): int
    {
        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $parentSlug = $this->optionText('parent');
        $parent = null;
        if ($parentSlug !== null && $parentSlug !== '') {
            $parent = $this->categoryBySlug($parentSlug);
            if ($parent === null) {
                return self::FAILURE;
            }
        }

        $data = $this->validated([
            'label' => trim((string) $this->argument('label')),
            'slug' => $this->optionText('slug') ?: null,
            'parent_id' => $parent?->id,
            'display_order' => $this->orderOption(),
            'lang' => $this->optionText('lang') ?: null,
        ], BlogCategories::createRules(), $this->categoryAttributes());
        if ($data === null) {
            return self::FAILURE;
        }

        /** @var BlogCategory|null $category */
        $category = $this->write(fn (): BlogCategory => $categories->create($data));
        if ($category === null) {
            return self::FAILURE;
        }

        $json = $this->categoryJson($category, ! $this->isDryRun());
        $this->printOutcome(__($this->isDryRun() ? 'dixlase-blog::cli.category_would_create' : 'dixlase-blog::cli.category_created', [
            'id' => $category->id,
            'label' => $category->label,
            'slug' => $category->slug,
            'parent' => $json['parent'] ?? '-',
        ]), ['action' => 'create', 'category' => $json]);

        return self::SUCCESS;
    }
}

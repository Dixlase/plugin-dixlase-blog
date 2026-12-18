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
 * Change a blog category, as the Categories screen does (#296)
 *
 * Only what is given changes. Posts keep the category whatever changes:
 * they refer to it by id, not by slug. Its old URL stops answering when
 * the slug changes.
 */
class CategoryUpdate extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:category:update
                            {category : The slug of the category to change}
                            {--label= : A new name}
                            {--slug= : A new URL slug}
                            {--parent= : Move it under the category with this slug}
                            {--no-parent : Move it to the top level}
                            {--order= : A new position among its siblings}
                            {--dry-run : Check and show what would change, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Change a blog category\'s name, slug, parent or order';

    public function handle(BlogCategories $categories): int
    {
        $parentSlug = $this->optionText('parent');
        if ($parentSlug !== null && $this->option('no-parent')) {
            $this->failWith([__('dixlase-blog::cli.parent_or_no_parent')]);

            return self::FAILURE;
        }

        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $category = $this->categoryBySlug((string) $this->argument('category'));
        if ($category === null) {
            return self::FAILURE;
        }

        $parentId = $category->parent_id;
        if ($this->option('no-parent')) {
            $parentId = null;
        } elseif ($parentSlug !== null) {
            $parent = $this->categoryBySlug($parentSlug);
            if ($parent === null) {
                return self::FAILURE;
            }
            $parentId = $parent->id;
        }

        $order = $this->orderOption();
        $before = $this->categoryJson($category);

        $data = $this->validated([
            'label' => $this->optionText('label') ?? $category->label,
            'slug' => $this->optionText('slug') ?? $category->slug,
            'parent_id' => $parentId,
            'display_order' => $order ?? $category->display_order,
        ], BlogCategories::updateRules($category->id), $this->categoryAttributes());
        if ($data === null) {
            return self::FAILURE;
        }

        /** @var BlogCategory|null $updated */
        $updated = $this->write(fn (): BlogCategory => $categories->update($category, $data));
        if ($updated === null) {
            return self::FAILURE;
        }

        $after = $this->categoryJson($updated);
        $changes = [];
        foreach (['label', 'slug', 'parent', 'display_order'] as $field) {
            if ($before[$field] !== $after[$field]) {
                $changes[$field] = ['from' => $before[$field], 'to' => $after[$field]];
            }
        }

        $text = __($this->isDryRun() ? 'dixlase-blog::cli.category_would_update' : 'dixlase-blog::cli.category_updated', ['slug' => $before['slug']]);
        if ($changes === []) {
            $text .= ' '.__('dixlase-blog::cli.no_changes');
        }
        foreach ($changes as $field => $change) {
            $text .= "\n  {$field}: ".($change['from'] ?? '-').' -> '.($change['to'] ?? '-');
        }

        $this->printOutcome($text, ['action' => 'update', 'category' => $after, 'changes' => (object) $changes]);

        return self::SUCCESS;
    }
}

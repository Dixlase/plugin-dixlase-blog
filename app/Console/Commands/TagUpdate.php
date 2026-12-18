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
use Plugins\DixlaseBlog\App\Models\BlogTag;
use Plugins\DixlaseBlog\App\Services\BlogTags;

/**
 * Rename a blog tag or change its slug, as the Tags screen does (#296)
 *
 * Only what is given changes. Posts keep the tag: they refer to it by id.
 * Its old URL stops answering when the slug changes.
 */
class TagUpdate extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:tag:update
                            {tag : The slug of the tag to change}
                            {--name= : A new name}
                            {--slug= : A new URL slug}
                            {--lang= : The language the name is written in; used only while the site serves several}
                            {--dry-run : Check and show what would change, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Rename a blog tag or change its slug';

    public function handle(BlogTags $tags): int
    {
        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $tag = $this->tagBySlug((string) $this->argument('tag'));
        if ($tag === null) {
            return self::FAILURE;
        }

        $before = $this->tagJson($tag);

        $data = $this->validated([
            'name' => $this->optionText('name') ?? $tag->name,
            'slug' => $this->optionText('slug') ?? $tag->slug,
            'lang' => $this->optionText('lang') ?: null,
        ], BlogTags::rules($tag->id), $this->tagAttributes());
        if ($data === null) {
            return self::FAILURE;
        }

        /** @var BlogTag|null $updated */
        $updated = $this->write(fn (): BlogTag => $tags->update($tag, $data));
        if ($updated === null) {
            return self::FAILURE;
        }

        $after = $this->tagJson($updated);
        $changes = [];
        foreach (['name', 'slug', 'lang'] as $field) {
            if ($before[$field] !== $after[$field]) {
                $changes[$field] = ['from' => $before[$field], 'to' => $after[$field]];
            }
        }

        $text = __($this->isDryRun() ? 'dixlase-blog::cli.tag_would_update' : 'dixlase-blog::cli.tag_updated', ['slug' => $before['slug']]);
        if ($changes === []) {
            $text .= ' '.__('dixlase-blog::cli.no_changes');
        }
        foreach ($changes as $field => $change) {
            $text .= "\n  {$field}: ".($change['from'] ?? '-').' -> '.($change['to'] ?? '-');
        }

        $this->printOutcome($text, ['action' => 'update', 'tag' => $after, 'changes' => (object) $changes]);

        return self::SUCCESS;
    }
}

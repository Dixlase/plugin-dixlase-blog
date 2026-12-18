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
 * Add a blog tag, as the Tags screen does (#296)
 *
 * A tag named in a post's front matter is found by this name, so a tag
 * made here first gets the slug given here rather than one made from the
 * name on import.
 */
class TagCreate extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:tag:create
                            {name : The tag\'s name, as shown on the site}
                            {--slug= : The URL slug (default: made from the name)}
                            {--lang= : The language the name is written in; used only while the site serves several (default: the site\'s)}
                            {--dry-run : Check and show what would be created, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Add a blog tag';

    public function handle(BlogTags $tags): int
    {
        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $data = $this->validated([
            'name' => trim((string) $this->argument('name')),
            'slug' => $this->optionText('slug') ?: null,
            'lang' => $this->optionText('lang') ?: null,
        ], BlogTags::rules(), $this->tagAttributes());
        if ($data === null) {
            return self::FAILURE;
        }

        /** @var BlogTag|null $tag */
        $tag = $this->write(fn (): BlogTag => $tags->create($data));
        if ($tag === null) {
            return self::FAILURE;
        }

        $this->printOutcome(__($this->isDryRun() ? 'dixlase-blog::cli.tag_would_create' : 'dixlase-blog::cli.tag_created', [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
        ]), ['action' => 'create', 'tag' => $this->tagJson($tag, ! $this->isDryRun())]);

        return self::SUCCESS;
    }
}

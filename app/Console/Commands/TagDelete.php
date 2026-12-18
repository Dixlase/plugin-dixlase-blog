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
use Plugins\DixlaseBlog\App\Services\BlogTags;

/**
 * Delete a blog tag, as the Tags screen does (#296)
 *
 * Its posts stay and only lose the tag.
 */
class TagDelete extends Command
{
    use ManagesTerms;

    protected $signature = 'dls:blog:tag:delete
                            {tag : The slug of the tag to delete}
                            {--dry-run : Check and show what would be deleted, writing nothing}
                            {--json : Print the result as JSON}
                            {--force : Run without asking when APP_ENV is not "local"}';

    protected $description = 'Delete a blog tag; its posts stay';

    public function handle(BlogTags $tags): int
    {
        if (! $this->mayWrite()) {
            return self::FAILURE;
        }

        $tag = $this->tagBySlug((string) $this->argument('tag'));
        if ($tag === null) {
            return self::FAILURE;
        }

        $json = $this->tagJson($tag);
        $posts = $tag->posts()->count();

        $done = $this->write(function () use ($tags, $tag): bool {
            $tags->delete($tag);

            return true;
        });
        if ($done === null) {
            return self::FAILURE;
        }

        $this->printOutcome(__($this->isDryRun() ? 'dixlase-blog::cli.tag_would_delete' : 'dixlase-blog::cli.tag_deleted', [
            'name' => $json['name'],
            'slug' => $json['slug'],
            'posts' => $posts,
        ]), ['action' => 'delete', 'tag' => $json, 'posts' => $posts]);

        return self::SUCCESS;
    }
}

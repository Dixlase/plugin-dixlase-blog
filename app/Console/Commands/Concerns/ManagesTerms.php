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

namespace Plugins\DixlaseBlog\App\Console\Commands\Concerns;

use Closure;
use DomainException;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Plugins\DixlaseBlog\App\Models\BlogCategory;
use Plugins\DixlaseBlog\App\Models\BlogTag;
use Throwable;

/**
 * What the dls:blog:category:* and dls:blog:tag:* commands share (#296)
 *
 * - Outside APP_ENV=local a command that writes asks first, as
 *   dls:blog:post:import does; --force answers for it. A dry run writes
 *   nothing and does not ask.
 * - Input is checked with the admin screens' own rules.
 * - A dry run does the work inside a transaction and rolls it back, so it
 *   reports exactly what a real run would do, slugs and tree checks
 *   included.
 * - --json prints one object for scripts; otherwise a line of text.
 */
trait ManagesTerms
{
    use ConfirmableTrait;

    /**
     * Ask before writing outside APP_ENV=local. A run that cannot answer
     * (no TTY) is treated as a no.
     */
    protected function mayWrite(): bool
    {
        if ($this->isDryRun()) {
            return true;
        }

        return $this->confirmToProceed(
            __('dixlase-blog::cli.not_local', ['env' => (string) app()->environment()]),
            fn (): bool => ! app()->environment('local'),
        );
    }

    protected function isDryRun(): bool
    {
        return (bool) $this->option('dry-run');
    }

    /**
     * The input checked against the rules, or null after printing why not.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>|null
     */
    protected function validated(array $data, array $rules, array $attributes = []): ?array
    {
        $validator = Validator::make($data, $rules, [], $attributes);
        if ($validator->fails()) {
            $this->failWith($validator->errors()->all());

            return null;
        }

        return $validator->validated();
    }

    /**
     * Run the change, rolled back on a dry run. Returns what $work returns,
     * or null after printing the error a tree rule (or anything else)
     * raised.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T|null
     */
    protected function write(Closure $work): mixed
    {
        DB::beginTransaction();
        try {
            $result = $work();
        } catch (DomainException $e) {
            DB::rollBack();
            $this->failWith([$e->getMessage()]);

            return null;
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            $this->failWith([$e->getMessage()]);

            return null;
        }

        $this->isDryRun() ? DB::rollBack() : DB::commit();

        return $result;
    }

    /**
     * @param  list<string>  $errors
     */
    protected function failWith(array $errors): void
    {
        if ($this->option('json')) {
            $this->line($this->encode(['ok' => false, 'errors' => array_values($errors)]));

            return;
        }

        foreach ($errors as $error) {
            $this->error($error);
        }
        $this->line(__('dixlase-blog::cli.nothing_saved'));
    }

    /**
     * Print the outcome: the JSON object, or the text line.
     *
     * @param  array<string, mixed>  $json
     */
    protected function printOutcome(string $text, array $json): void
    {
        if ($this->option('json')) {
            $this->line($this->encode(['ok' => true, 'dry_run' => $this->isDryRun()] + $json));

            return;
        }

        $this->info($text);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    protected function encode(array $value): string
    {
        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The trimmed option, or null when it is not given.
     */
    protected function optionText(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) ? trim($value) : null;
    }

    /**
     * The category with this slug, or null after printing that none has it.
     */
    protected function categoryBySlug(string $slug): ?BlogCategory
    {
        $category = BlogCategory::query()->where('slug', $slug)->first();
        if ($category === null) {
            $this->failWith([__('dixlase-blog::cli.category_not_found', ['slug' => $slug])]);
        }

        return $category;
    }

    /**
     * The tag with this slug, or null after printing that none has it.
     */
    protected function tagBySlug(string $slug): ?BlogTag
    {
        $tag = BlogTag::query()->where('slug', $slug)->first();
        if ($tag === null) {
            $this->failWith([__('dixlase-blog::cli.tag_not_found', ['slug' => $slug])]);
        }

        return $tag;
    }

    /**
     * A category as the commands print it.
     *
     * @return array<string, mixed>
     */
    protected function categoryJson(BlogCategory $category, bool $withId = true): array
    {
        $parent = $category->parent_id !== null ? BlogCategory::query()->find($category->parent_id) : null;

        return [
            'id' => $withId ? $category->id : null,
            'slug' => $category->slug,
            'label' => $category->label,
            'parent' => $parent?->slug,
            'display_order' => (int) $category->display_order,
            'lang' => $category->lang,
        ];
    }

    /**
     * A tag as the commands print it.
     *
     * @return array<string, mixed>
     */
    protected function tagJson(BlogTag $tag, bool $withId = true): array
    {
        return [
            'id' => $withId ? $tag->id : null,
            'slug' => $tag->slug,
            'name' => $tag->name,
            'lang' => $tag->lang,
        ];
    }

    /**
     * An --order value: a number as an int, null when not given, anything
     * else as given so the rules refuse it.
     */
    protected function orderOption(): mixed
    {
        $order = $this->optionText('order');
        if ($order === null || $order === '') {
            return null;
        }

        return ctype_digit($order) ? (int) $order : $order;
    }

    /**
     * @return array<string, string>
     */
    protected function categoryAttributes(): array
    {
        return [
            'label' => 'label',
            'slug' => '--slug',
            'parent_id' => '--parent',
            'display_order' => '--order',
            'lang' => '--lang',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function tagAttributes(): array
    {
        return [
            'name' => 'name',
            'slug' => '--slug',
            'lang' => '--lang',
        ];
    }
}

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

namespace Plugins\DixlaseBlog\Tests\Feature;

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Plugins\DixlaseBlog\App\Console\Commands\CategoryCreate;
use Plugins\DixlaseBlog\App\Console\Commands\CategoryDelete;
use Plugins\DixlaseBlog\App\Console\Commands\CategoryList;
use Plugins\DixlaseBlog\App\Console\Commands\CategoryUpdate;
use Plugins\DixlaseBlog\App\Console\Commands\TagCreate;
use Plugins\DixlaseBlog\App\Console\Commands\TagDelete;
use Plugins\DixlaseBlog\App\Console\Commands\TagList;
use Plugins\DixlaseBlog\App\Console\Commands\TagUpdate;
use Plugins\DixlaseBlog\App\Models\BlogCategory;
use Plugins\DixlaseBlog\App\Models\BlogPost;
use Plugins\DixlaseBlog\App\Models\BlogTag;
use Plugins\DixlaseBlog\App\Services\BlogPostService;
use Tests\TestCase;

/**
 * The dls:blog:category:* and dls:blog:tag:* commands (#296)
 */
class BlogTermCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => base_path('plugins/DixlaseBlog/database/migrations'),
            '--realpath' => true,
        ]);
        $this->app['translator']->addNamespace('dixlase-blog', base_path('plugins/DixlaseBlog/lang'));
        app()->setLocale('en');

        $kernel = $this->app->make(ConsoleKernel::class);
        foreach ([CategoryList::class, CategoryCreate::class, CategoryUpdate::class, CategoryDelete::class,
            TagList::class, TagCreate::class, TagUpdate::class, TagDelete::class] as $command) {
            $kernel->registerCommand($this->app->make($command));
        }
    }

    public function test_a_category_is_created_under_its_parent_after_its_siblings(): void
    {
        $parent = BlogCategory::create(['label' => 'Thinking', 'slug' => 'thinking-cli', 'display_order' => 10]);
        BlogCategory::create(['label' => 'First', 'slug' => 'first-cli', 'parent_id' => $parent->id, 'display_order' => 30]);

        $this->artisan('dls:blog:category:create', ['label' => 'Security', '--slug' => 'security-cli', '--parent' => 'thinking-cli', '--force' => true])
            ->expectsOutputToContain('(slug: security-cli, parent: thinking-cli)')
            ->assertSuccessful();

        $category = BlogCategory::query()->where('slug', 'security-cli')->sole();
        $this->assertSame('Security', $category->label);
        $this->assertSame($parent->id, (int) $category->parent_id);
        $this->assertSame(1, $category->depth);
        $this->assertSame(40, $category->display_order);
    }

    public function test_a_blank_slug_is_made_from_the_label(): void
    {
        $this->artisan('dls:blog:category:create', ['label' => 'Release Notes', '--force' => true])->assertSuccessful();

        $this->assertTrue(BlogCategory::query()->where('slug', 'release-notes')->exists());
    }

    public function test_a_dry_run_writes_nothing_and_says_what_it_would_do(): void
    {
        $before = BlogCategory::count();

        Artisan::call('dls:blog:category:create', ['label' => 'Dry', '--slug' => 'dry-cli', '--dry-run' => true, '--json' => true]);
        $result = json_decode(Artisan::output(), true);

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['dry_run']);
        $this->assertSame('dry-cli', $result['category']['slug']);
        $this->assertNull($result['category']['id']);
        $this->assertSame($before, BlogCategory::count());
    }

    public function test_the_screen_rules_refuse_bad_input(): void
    {
        BlogCategory::create(['label' => 'Taken', 'slug' => 'taken-cli', 'display_order' => 10]);
        $before = BlogCategory::count();

        $this->artisan('dls:blog:category:create', ['label' => 'Again', '--slug' => 'taken-cli', '--force' => true])->assertFailed();
        $this->artisan('dls:blog:category:create', ['label' => 'Bad', '--slug' => 'Not A Slug', '--force' => true])->assertFailed();
        $this->artisan('dls:blog:category:create', ['label' => 'Orphan', '--parent' => 'no-such-cli', '--force' => true])
            ->expectsOutputToContain('No category has the slug "no-such-cli".')
            ->assertFailed();
        $this->artisan('dls:blog:category:create', ['label' => 'Order', '--order' => 'first', '--force' => true])->assertFailed();

        $this->assertSame($before, BlogCategory::count());
    }

    public function test_the_tree_depth_limit_is_kept(): void
    {
        $a = BlogCategory::create(['label' => 'A', 'slug' => 'a-cli', 'display_order' => 10]);
        $b = BlogCategory::create(['label' => 'B', 'slug' => 'b-cli', 'parent_id' => $a->id, 'display_order' => 10]);
        BlogCategory::create(['label' => 'C', 'slug' => 'c-cli', 'parent_id' => $b->id, 'display_order' => 10]);

        $this->artisan('dls:blog:category:create', ['label' => 'D', '--slug' => 'd-cli', '--parent' => 'c-cli', '--force' => true])
            ->expectsOutputToContain(BlogCategory::tooDeepMessage())
            ->assertFailed();
        $this->assertFalse(BlogCategory::query()->where('slug', 'd-cli')->exists());
    }

    public function test_only_the_given_fields_of_a_category_change(): void
    {
        $parent = BlogCategory::create(['label' => 'Parent', 'slug' => 'parent-cli', 'display_order' => 10]);
        $category = BlogCategory::create(['label' => 'Old', 'slug' => 'old-cli', 'parent_id' => $parent->id, 'display_order' => 20]);

        $this->artisan('dls:blog:category:update', ['category' => 'old-cli', '--label' => 'New', '--force' => true])
            ->expectsOutputToContain('label: Old -> New')
            ->assertSuccessful();

        $category->refresh();
        $this->assertSame('New', $category->label);
        $this->assertSame('old-cli', $category->slug);
        $this->assertSame($parent->id, (int) $category->parent_id);
        $this->assertSame(20, $category->display_order);

        $this->artisan('dls:blog:category:update', ['category' => 'old-cli', '--slug' => 'new-cli', '--no-parent' => true, '--order' => '5', '--force' => true])
            ->assertSuccessful();

        $category->refresh();
        $this->assertSame('new-cli', $category->slug);
        $this->assertNull($category->parent_id);
        $this->assertSame(0, $category->depth);
        $this->assertSame(5, $category->display_order);
    }

    public function test_a_category_cannot_move_under_its_own_child(): void
    {
        $parent = BlogCategory::create(['label' => 'Parent', 'slug' => 'loop-parent', 'display_order' => 10]);
        BlogCategory::create(['label' => 'Child', 'slug' => 'loop-child', 'parent_id' => $parent->id, 'display_order' => 10]);

        $this->artisan('dls:blog:category:update', ['category' => 'loop-parent', '--parent' => 'loop-child', '--force' => true])->assertFailed();
        $this->artisan('dls:blog:category:update', ['category' => 'loop-parent', '--parent' => 'loop-parent', '--force' => true])->assertFailed();
        $this->artisan('dls:blog:category:update', ['category' => 'loop-parent', '--parent' => 'loop-child', '--no-parent' => true, '--force' => true])
            ->expectsOutputToContain('Give --parent or --no-parent, not both.')
            ->assertFailed();

        $this->assertNull($parent->fresh()->parent_id);
    }

    public function test_deleting_a_category_keeps_its_posts(): void
    {
        $category = BlogCategory::create(['label' => 'Gone', 'slug' => 'gone-cli', 'display_order' => 10]);
        $post = $this->makePost('kept-post', categories: [$category->id]);

        $this->artisan('dls:blog:category:delete', ['category' => 'gone-cli', '--dry-run' => true])
            ->expectsOutputToContain('1 post(s) would lose it')
            ->assertSuccessful();
        $this->assertTrue(BlogCategory::query()->whereKey($category->id)->exists());

        $this->artisan('dls:blog:category:delete', ['category' => 'gone-cli', '--force' => true])
            ->expectsOutputToContain('1 post(s) lost it')
            ->assertSuccessful();

        $this->assertFalse(BlogCategory::query()->whereKey($category->id)->exists());
        $this->assertTrue(BlogPost::query()->whereKey($post->id)->exists());
        $this->assertSame(0, $post->categories()->count());
    }

    public function test_a_category_with_children_is_not_deleted(): void
    {
        $parent = BlogCategory::create(['label' => 'Parent', 'slug' => 'has-child', 'display_order' => 10]);
        BlogCategory::create(['label' => 'Child', 'slug' => 'the-child', 'parent_id' => $parent->id, 'display_order' => 10]);

        $this->artisan('dls:blog:category:delete', ['category' => 'has-child', '--force' => true])
            ->expectsOutputToContain(__('dixlase-blog::admin.flash.category_has_children'))
            ->assertFailed();
        $this->assertTrue(BlogCategory::query()->whereKey($parent->id)->exists());
    }

    public function test_the_category_list_is_in_tree_order(): void
    {
        $b = BlogCategory::create(['label' => 'B', 'slug' => 'order-b', 'display_order' => 9002]);
        BlogCategory::create(['label' => 'A', 'slug' => 'order-a', 'display_order' => 9001]);
        BlogCategory::create(['label' => 'B child', 'slug' => 'order-b-child', 'parent_id' => $b->id, 'display_order' => 10]);

        Artisan::call('dls:blog:category:list', ['--json' => true]);
        $slugs = array_column(json_decode(Artisan::output(), true)['categories'], 'slug');

        $this->assertSame(['order-a', 'order-b', 'order-b-child'], array_values(array_filter($slugs, fn (string $slug): bool => str_starts_with($slug, 'order-'))));
    }

    public function test_a_tag_is_created_with_its_own_slug(): void
    {
        Artisan::call('dls:blog:tag:create', ['name' => 'セキュリティ', '--slug' => 'security', '--force' => true, '--json' => true]);
        $result = json_decode(Artisan::output(), true);

        $this->assertTrue($result['ok']);
        $tag = BlogTag::query()->where('slug', 'security')->sole();
        $this->assertSame('セキュリティ', $tag->name);
        $this->assertSame($tag->id, $result['tag']['id']);

        // A post that names the tag finds it, and keeps the slug given here.
        $post = $this->makePost('tagged-post', tags: ['セキュリティ']);
        $this->assertSame(['security'], $post->tags()->pluck('slug')->all());
    }

    public function test_a_tag_name_or_slug_already_used_is_refused(): void
    {
        BlogTag::create(['name' => 'Release', 'slug' => 'release-cli', 'lang' => 'en']);
        $before = BlogTag::count();

        $this->artisan('dls:blog:tag:create', ['name' => 'Release', '--force' => true])->assertFailed();
        $this->artisan('dls:blog:tag:create', ['name' => 'Other', '--slug' => 'release-cli', '--force' => true])->assertFailed();

        $this->assertSame($before, BlogTag::count());
    }

    public function test_a_tag_is_renamed_and_deleted(): void
    {
        $tag = BlogTag::create(['name' => 'Old tag', 'slug' => 'old-tag-cli', 'lang' => 'en']);
        $post = $this->makePost('tag-post', tags: ['Old tag']);

        $this->artisan('dls:blog:tag:update', ['tag' => 'old-tag-cli', '--name' => 'New tag', '--force' => true])
            ->expectsOutputToContain('name: Old tag -> New tag')
            ->assertSuccessful();
        $this->assertSame('New tag', $tag->fresh()->name);
        $this->assertSame('old-tag-cli', $tag->fresh()->slug);

        $this->artisan('dls:blog:tag:delete', ['tag' => 'old-tag-cli', '--force' => true])
            ->expectsOutputToContain('1 post(s) lost it')
            ->assertSuccessful();
        $this->assertNull($tag->fresh());
        $this->assertTrue(BlogPost::query()->whereKey($post->id)->exists());

        $this->artisan('dls:blog:tag:delete', ['tag' => 'old-tag-cli', '--force' => true])
            ->expectsOutputToContain('No tag has the slug "old-tag-cli".')
            ->assertFailed();
    }

    public function test_the_tag_list_counts_posts(): void
    {
        BlogTag::create(['name' => 'Counted', 'slug' => 'counted-cli', 'lang' => 'en']);
        $this->makePost('counted-post', tags: ['Counted']);

        Artisan::call('dls:blog:tag:list', ['--json' => true]);
        $tags = collect(json_decode(Artisan::output(), true)['tags'])->keyBy('slug');

        $this->assertSame(1, $tags['counted-cli']['posts']);
    }

    public function test_outside_a_local_environment_it_asks_first(): void
    {
        $this->artisan('dls:blog:tag:create', ['name' => 'Asked'])
            ->expectsConfirmation('Are you sure you want to run this command?', 'no')
            ->assertFailed();
        $this->assertFalse(BlogTag::query()->where('name', 'Asked')->exists());

        // A dry run writes nothing, so it does not ask.
        $this->artisan('dls:blog:tag:create', ['name' => 'Asked', '--dry-run' => true])->assertSuccessful();
        $this->assertFalse(BlogTag::query()->where('name', 'Asked')->exists());
    }

    public function test_it_runs_in_a_local_environment_without_asking(): void
    {
        $this->app['env'] = 'local';

        $this->artisan('dls:blog:tag:create', ['name' => 'Local'])->assertSuccessful();
        $this->assertTrue(BlogTag::query()->where('name', 'Local')->exists());
    }

    /**
     * @param  list<int>  $categories
     * @param  list<string>  $tags
     */
    private function makePost(string $slug, array $categories = [], array $tags = []): BlogPost
    {
        return app(BlogPostService::class)->create([
            'title' => $slug,
            'slug' => $slug,
            'content' => 'Body',
            'editor_type' => 'markdown',
            'status' => 'draft',
            'categories' => $categories,
            'tags' => $tags,
        ], null);
    }
}

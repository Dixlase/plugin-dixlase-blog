<?php

/**
 * This file is part of Dixlase Blog.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase Blog is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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

use App\Contracts\Cookie\ConsentStateProviderInterface;
use Plugins\DixlaseBlog\App\Services\BlogEmbedConsentGate;
use Tests\TestCase;

/**
 * The gate wraps the core YouTube embed in the cookie plugin's placeholder
 * convention only when a consent provider is active, and leaves everything
 * else (static cards, code samples, already-wrapped embeds) untouched.
 */
class BlogEmbedConsentGateTest extends TestCase
{
    /** Deterministic core YouTube embed markup (see ContentEmbedRenderer). */
    private const YOUTUBE = '<div class="dls-embed dls-embed-youtube" style="position:relative;width:100%;aspect-ratio:16 / 9"><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="A video" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe></div>';

    /** Static X link card: no external request, must never be wrapped. */
    private const X_CARD = '<p class="dls-embed dls-embed-card dls-embed-x"><a href="https://x.com/a/status/1" target="_blank" rel="noopener noreferrer"><strong>x.com</strong><span>/a/status/1</span></a></p>';

    private function gate(): BlogEmbedConsentGate
    {
        return app(BlogEmbedConsentGate::class);
    }

    /**
     * Bind a consent provider. $bannerEnabled drives the duck-typed
     * isBannerEnabled() probe the gate uses.
     */
    private function bindProvider(bool $bannerEnabled = true): void
    {
        $this->app->instance(
            ConsentStateProviderInterface::class,
            new class($bannerEnabled) implements ConsentStateProviderInterface {
                public function __construct(private bool $bannerEnabled) {}

                public function has(string $category): bool
                {
                    return false;
                }

                public function snapshot(): array
                {
                    return [];
                }

                public function version(): int
                {
                    return 1;
                }

                public function isBannerEnabled(): bool
                {
                    return $this->bannerEnabled;
                }
            },
        );
    }

    public function test_youtube_embed_is_wrapped_when_consent_is_active(): void
    {
        $this->bindProvider(true);

        $out = $this->gate()->wrap(self::YOUTUBE);

        $this->assertStringContainsString('data-dxlc-embed="embed_youtube"', $out);
        $this->assertStringContainsString('data-dxlc-provider="Google LLC"', $out);
        $this->assertStringContainsString('<template data-dxlc-embed-content>', $out);
        // The real iframe is preserved, now deferred inside the template.
        $this->assertStringContainsString('www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $out);
        // The wrapper encloses the original embed.
        $this->assertMatchesRegularExpression(
            '#data-dxlc-embed="embed_youtube"[^>]*>\s*<template data-dxlc-embed-content><div class="dls-embed dls-embed-youtube"#',
            $out,
        );
    }

    public function test_not_wrapped_when_no_consent_provider_is_bound(): void
    {
        // No provider bound: a site without consent collection must load
        // embeds as before, never strand them in an un-activatable template.
        $out = $this->gate()->wrap(self::YOUTUBE);

        $this->assertSame(self::YOUTUBE, $out);
        $this->assertStringNotContainsString('data-dxlc-embed', $out);
    }

    public function test_not_wrapped_when_banner_is_disabled(): void
    {
        $this->bindProvider(false);

        $this->assertSame(self::YOUTUBE, $this->gate()->wrap(self::YOUTUBE));
    }

    public function test_static_link_cards_are_never_wrapped(): void
    {
        $this->bindProvider(true);

        // X / GitHub cards make no external request, so they stay as-is even
        // with consent gating active.
        $this->assertSame(self::X_CARD, $this->gate()->wrap(self::X_CARD));
    }

    public function test_youtube_markup_inside_a_code_block_is_left_alone(): void
    {
        $this->bindProvider(true);

        $code = '<pre>'.self::YOUTUBE.'</pre>';

        $this->assertSame($code, $this->gate()->wrap($code));
    }

    public function test_already_wrapped_embed_is_not_double_wrapped(): void
    {
        $this->bindProvider(true);

        $once = $this->gate()->wrap(self::YOUTUBE);
        $twice = $this->gate()->wrap($once);

        $this->assertSame($once, $twice);
        $this->assertSame(1, substr_count($twice, 'data-dxlc-embed="embed_youtube"'));
    }

    public function test_every_youtube_embed_on_the_page_is_wrapped(): void
    {
        $this->bindProvider(true);

        $html = self::YOUTUBE.'<p>between</p>'.self::YOUTUBE;

        $out = $this->gate()->wrap($html);

        $this->assertSame(2, substr_count($out, 'data-dxlc-embed="embed_youtube"'));
        $this->assertSame(2, substr_count($out, '<template data-dxlc-embed-content>'));
    }
}

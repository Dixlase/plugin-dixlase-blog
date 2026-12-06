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

namespace Plugins\DixlaseBlog\App\Services;

use App\Contracts\Cookie\ConsentStateProviderInterface;

/**
 * Wrap embeds that transmit to a third party before consent in the cookie
 * plugin's client placeholder convention, so they do not load until the
 * visitor allows the matching consent category.
 *
 * Only the core YouTube embed makes an external request on render (the X
 * and GitHub embeds are static link cards). The real markup is moved into
 * a `<template data-dxlc-embed-content>` inside a
 * `[data-dxlc-embed="embed_youtube"]` wrapper; a site-wide script shipped
 * by the cookie plugin activates it once consent is present. See that
 * plugin's `docs/embeds.md` for the convention.
 *
 * This is a soft dependency on *a* consent provider, by the core contract
 * and a duck-typed `isBannerEnabled()` probe (the same one DixlaseSEO
 * uses); it never references the cookie plugin's own classes. When no
 * provider is active, or its banner is off, embeds are left untouched —
 * so a site without consent collection, or with the script absent, never
 * leaves an embed stranded in an un-activatable `<template>`.
 */
final class BlogEmbedConsentGate
{
    /** The consent category the YouTube embed is gated behind. */
    private const YOUTUBE_CATEGORY = 'embed_youtube';

    /** Shown in the placeholder as the destination of the transmission. */
    private const YOUTUBE_PROVIDER = 'Google LLC';

    public function wrap(string $html): string
    {
        // Cheap pre-check: nothing to do when there is no YouTube embed, or
        // when no consent mechanism is gating it.
        if ($html === '' || ! str_contains($html, 'dls-embed-youtube')) {
            return $html;
        }

        if (! $this->isGatingActive()) {
            return $html;
        }

        // Groups: 1 = a region to leave verbatim (a matched code/raw/template
        // block — tag closed by the backreference \2 — or an HTML comment);
        // 3 = the deterministic core YouTube embed block to wrap (class match
        // is order-insensitive). The skip list mirrors core's
        // HtmlEmbedExpander, plus `template` so an already-wrapped embed is
        // not wrapped again.
        $pattern = '#(<(pre|code|textarea|script|style|template)\b[^>]*>.*?</\2>|<!--.*?-->)'
            .'|(<div\b[^>]*\bclass="[^"]*\bdls-embed-youtube\b[^"]*"[^>]*>.*?</div>)#is';

        $result = preg_replace_callback($pattern, static function (array $m): string {
            // A skip region: return it verbatim.
            if (($m[1] ?? '') !== '') {
                return $m[1];
            }

            $embed = $m[3] ?? '';
            if ($embed === '') {
                return $m[0];
            }

            return '<div data-dxlc-embed="'.self::YOUTUBE_CATEGORY.'" data-dxlc-provider="'.e(self::YOUTUBE_PROVIDER).'">'
                .'<template data-dxlc-embed-content>'.$embed.'</template>'
                .'</div>';
        }, $html);

        // preg_replace_callback returns null only on an internal error (e.g.
        // backtrack limit); keep the original HTML rather than losing it.
        return $result ?? $html;
    }

    /**
     * Whether a consent mechanism is present and actively gating. A soft
     * dependency: the core contract must be bound, and if the provider
     * exposes isBannerEnabled() it must not be false. References no plugin.
     */
    private function isGatingActive(): bool
    {
        if (! app()->bound(ConsentStateProviderInterface::class)) {
            return false;
        }

        $provider = app(ConsentStateProviderInterface::class);

        if (method_exists($provider, 'isBannerEnabled') && ! $provider->isBannerEnabled()) {
            return false;
        }

        return true;
    }
}

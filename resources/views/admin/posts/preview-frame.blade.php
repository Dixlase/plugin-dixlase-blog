{{--
This file is part of Dixlase Blog.

Copyright (C) 2026 exc-D inc.
https://exc-d.com

Dixlase Blog is dual-licensed. Same terms as edit.blade.php.

Iframe shell view for the post editor's live preview pane. The page is
loaded by the iframe inside the editor's split-pane container; the
parent window posts { type: 'dixlase-preview-update', action, ... }
messages. Core's content editor sends 'updateContent' (html) on every
debounced edit, 'updateTitle' as the title is typed and 'updateCustomCss';
core's <x-content-editor.preview-frame-listener> applies those to the
[data-preview-content] and [data-preview-title] nodes and tells the
editor the frame is ready (#285). The sidebar's blogFeaturedPreview sends
'updateFeatured', the blog's own, which the script below takes from the
listener's window event.
--}}

@extends('themes::layouts.preview')

@section('title', ' - ' . __('dixlase-blog::admin.post_form.preview_button'))

@section('content')
{{-- The preview layout's header is fixed at the top (3.5rem), so the
     article starts below it, as the post page does (.dixlase-blog). pt-28
     is a utility the theme already builds; one only this view used would
     need every site's theme rebuilt. --}}
<article class="dixlase-blog-preview prose prose-lg dark:prose-invert mx-auto pt-28 pb-8 px-4 max-w-3xl">
    <h1 id="preview-title" class="dixlase-blog-preview__title" data-preview-title>{{ $initialTitle ?? '' }}</h1>
    {{-- The featured image, as the post page shows it above the body;
         blogFeaturedPreview in the editor swaps it ("updateFeatured"). --}}
    <figure id="preview-featured" class="dixlase-blog-preview__featured not-prose" @if (empty($initialFeatured)) hidden @endif>
        <img id="preview-featured-image"
             src="{{ $initialFeatured['url'] ?? '' }}"
             alt="{{ $initialFeatured['alt'] ?? '' }}"
             class="w-full h-auto rounded-xl">
    </figure>
    <div id="preview-content" class="dixlase-blog-preview__content" data-preview-content>
        {!! $initialContent ?? '' !!}
    </div>
</article>
@endsection

@push('scripts')
<x-content-editor.preview-frame-listener />
<script @cspNonce>
/**
 * The featured image, as blogFeaturedPreview in the editor picks it.
 * Core's listener re-dispatches every preview message as a
 * "dixlase-preview-update" window event, so only the blog's own action is
 * handled here.
 */
(function () {
    var featuredEl = document.getElementById('preview-featured');
    var featuredImg = document.getElementById('preview-featured-image');

    window.addEventListener('dixlase-preview-update', function (event) {
        var data = event.detail;
        if (!data || data.action !== 'updateFeatured' || !featuredEl || !featuredImg) return;

        var url = typeof data.url === 'string' ? data.url : '';
        featuredImg.src = url;
        featuredImg.alt = typeof data.alt === 'string' ? data.alt : '';
        featuredEl.hidden = url === '';
    });
})();
</script>
@endpush

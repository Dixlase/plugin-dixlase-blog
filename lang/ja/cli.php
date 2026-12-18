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
 */

/*
 * The dls:blog:category:* and dls:blog:tag:* commands (#296).
 */
return [
    'not_local' => 'APP_ENV が "local" ではなく ":env" です。このサイトのブログのカテゴリーやタグを変更します。',
    'nothing_saved' => '何も保存していません。',
    'no_changes' => '変更するものはありません。',
    'parent_or_no_parent' => '--parent と --no-parent は、どちらか一方だけを指定してください。',

    'no_categories' => 'カテゴリーはありません。',
    'category_not_found' => 'スラッグが「:slug」のカテゴリーはありません。',
    'category_would_create' => 'カテゴリー「:label」を作ります（スラッグ: :slug、親: :parent）。',
    'category_created' => 'カテゴリー #:id「:label」を作りました（スラッグ: :slug、親: :parent）。',
    'category_would_update' => 'カテゴリー「:slug」を変更します。',
    'category_updated' => 'カテゴリー「:slug」を変更しました。',
    'category_would_delete' => 'カテゴリー「:label」（:slug）を削除します。:posts 件の記事からこのカテゴリーが外れます。',
    'category_deleted' => 'カテゴリー「:label」（:slug）を削除しました。:posts 件の記事からこのカテゴリーが外れました。',

    'no_tags' => 'タグはありません。',
    'tag_not_found' => 'スラッグが「:slug」のタグはありません。',
    'tag_would_create' => 'タグ「:name」を作ります（スラッグ: :slug）。',
    'tag_created' => 'タグ #:id「:name」を作りました（スラッグ: :slug）。',
    'tag_would_update' => 'タグ「:slug」を変更します。',
    'tag_updated' => 'タグ「:slug」を変更しました。',
    'tag_would_delete' => 'タグ「:name」（:slug）を削除します。:posts 件の記事からこのタグが外れます。',
    'tag_deleted' => 'タグ「:name」（:slug）を削除しました。:posts 件の記事からこのタグが外れました。',
];

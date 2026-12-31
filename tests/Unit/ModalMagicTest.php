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

namespace Plugins\DixlaseBlog\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The strict (CSP) Alpine build evaluates expressions against Alpine's
 * scope only, so a bare openModal() / closeModal() on window is an
 * "Undefined variable" there and the button does nothing. The views call
 * core's $openModal / $closeModal magics instead (#303).
 *
 * Pure file reads: no framework boot, no database.
 */
class ModalMagicTest extends TestCase
{
    public function test_no_view_calls_the_modal_helpers_on_window(): void
    {
        $offenders = [];
        $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views'));

        foreach ($views as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            foreach (file($file->getPathname()) as $number => $line) {
                if (preg_match('/(?<![$\w.])(openModal|closeModal)\(/', $line)) {
                    $offenders[] = substr($file->getPathname(), strlen(dirname(__DIR__, 2)) + 1).':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $offenders, 'Use $openModal() / $closeModal() so the strict Alpine build can evaluate it');
    }
}

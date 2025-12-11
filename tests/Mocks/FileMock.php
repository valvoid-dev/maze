<?php
/*
 * Maze - PHP Router
 * Copyright © Valvoid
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
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Maze\Tests\Mocks;

use Closure;
use Valvoid\Maze\Wrappers\File;

class FileMock extends File
{
    public array $contents;
    public Closure $callback;
    public bool $exists;
    public array $files;
    public Closure $existsCallback;
    public bool|Closure $is;
    public bool|Closure $unlink;
    public bool|Closure $put;

    public function require(string $file): array
    {
        $this->files[] = $file;

        return isset($this->callback) ?
            call_user_func($this->callback, $file) :
            $this->contents;
    }

    public function is(string $file): bool
    {
        return is_callable($this->is) ?
            call_user_func($this->is, $file) :
            $this->is;
    }

    public function unlink(string $file): bool
    {
        return is_callable($this->unlink) ?
            call_user_func($this->unlink, $file) :
            $this->unlink;
    }

    public function put(string $file, string $content): int|false
    {
        return is_callable($this->put) ?
            call_user_func($this->put, $file, $content) :
            $this->put;
    }

    public function exists(string $file): bool
    {
        $this->files[] = $file;

        return isset($this->existsCallback) ?
            call_user_func($this->existsCallback, $file) :
            $this->exists;
    }
}
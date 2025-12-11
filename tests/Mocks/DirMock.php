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
use Valvoid\Maze\Wrappers\Dir;

class DirMock extends Dir
{
    public array $filenames;
    public Closure $callback;

    public array $dirs;

    public bool|Closure $is;
    public bool|Closure $delete;
    public bool|Closure $create;

    public function getFilenames(string $dir, int $order = SCANDIR_SORT_ASCENDING): array|false
    {
        $this->dirs[] = [
            "dir" => $dir,
            "order" => $order
        ];

        return isset($this->callback) ?
            call_user_func($this->callback, $dir, $order) :
            $this->filenames;
    }

    public function create(string $dir): bool
    {
        return is_callable($this->create) ?
            call_user_func($this->create, $dir) :
            $this->create;
    }

    public function is(string $dir): bool
    {
        return is_callable($this->is) ?
            call_user_func($this->is, $dir) :
            $this->is;
    }

    public function delete(string $dir): bool
    {
        return is_callable($this->delete) ?
            call_user_func($this->delete, $dir) :
            $this->delete;
    }
}
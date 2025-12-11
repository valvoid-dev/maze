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

namespace Valvoid\Maze\Tests\Compiler\Mocks;

use Valvoid\Maze\Compiler\Parser;

class ParserMock extends Parser
{
    public array $rawRoutes = [];
    public array $routes = [
        "get" => ["/r1, /r2"],
        "post" => ["/r3"],
    ];

    public function __construct(){}

    public function add(mixed $routes, string $file): void
    {
        $this->rawRoutes[$file] = $routes;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}
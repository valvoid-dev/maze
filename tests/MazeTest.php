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

namespace Valvoid\Maze\Tests;

use Valvoid\Maze\Maze;
use Valvoid\Maze\Route\Parser\Parser;
use Valvoid\Maze\Tests\Mocks\BoxMock;
use Valvoid\Maze\Tests\Mocks\CacheConfigMock;
use Valvoid\Maze\Tests\Mocks\FileMock;
use Valvoid\Maze\Wrappers\Dir;
use Valvoid\Maze\Wrappers\File;
use Valvoid\Maze\Route\Parser\Cache as CacheParser;
use Valvoid\Maze\Route\Parser\Raw as RawParser;

class MazeTest extends Test
{
    protected string|array $coverage = [
        Maze::class,

        // ballast
        File::class,
        Dir::class
    ];
    protected BoxMock $box;
    protected CacheConfigMock $config;
    public function __construct()
    {
        $this->config = new CacheConfigMock;
        $this->box = new BoxMock;
        $this->box->cacheConfig = $this->config;

        $this->testCachedVariation();
        $this->testRawVariation();
    }

    public function testCachedVariation(): void
    {
        $this->config->parameters = ["p1", "p2"];
        $maze = new Maze($this->box);

        // arguments injected
        // parser implementation mapped
        if ($maze->getRoute() !== $this->box->route ||
            $this->box->route->args != ["parameters" => ["p1", "p2"]] ||
            !isset($this->box->abstractions[CacheParser::class]) ||
            $this->box->abstractions[CacheParser::class] !== Parser::class)
            $this->handleFailedTest();
    }

    public function testRawVariation(): void
    {
        // no cached config
        $this->config->parameters = null;
        $this->box->file = new FileMock;
        $this->box->file->callback = function ($file) {
            if (!str_ends_with($file, "/src/../state/extensions.php"))
                $this->handleFailedTest();

            return [
                "/config" => ["i0", "i1"],
                "/routes" => ["i2", "i3"]
            ];
        };

        $maze = new Maze($this->box);

        // extension ids passed
        // config arguments injected
        // parser implementation mapped
        // parser arguments injected
        if ($this->box->rawConfig->parameters != ["i0", "i1"] ||
            $maze->getRoute() !== $this->box->route ||
            $this->box->route->args != ["parameters" => ["i0", "i1"]] ||
            !isset($this->box->abstractions[RawParser::class]) ||
            $this->box->abstractions[RawParser::class] !== Parser::class ||
            !isset($this->box->arguments[RawParser::class]) ||
            $this->box->arguments[RawParser::class] != ["ids" => ["i2", "i3"]])
            $this->handleFailedTest();
    }
}

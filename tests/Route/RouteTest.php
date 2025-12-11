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

namespace Valvoid\Maze\Tests\Route;

use Valvoid\Maze\Route\Route;
use Valvoid\Maze\Tests\Route\Mocks\ParserMock;
use Valvoid\Maze\Tests\Route\Mocks\RequestMock;
use Valvoid\Maze\Tests\Test;

class RouteTest extends Test
{
    protected string|array $coverage = Route::class;

    protected ParserMock $parser;
    protected RequestMock $request;
    protected Route $route;

    public function __construct()
    {
        $this->parser = new ParserMock;
        $this->request = new RequestMock;
        $this->parser->entry = ["c", "m"];
        $this->parser->code = 200;
        $this->request->path = ["a", "b", "c", "d", "e", "f"];
        $this->parser->parameters = [
            2 => ":g",
            4 => ":h"
        ];

        $this->route = new Route($this->request, $this->parser);

        $this->testEntry();
        $this->testParameters();
        $this->testRepetitiveParameters();
        $this->testNoEntry();
    }

    public function testEntry(): void
    {
        if ($this->route->getEntry() !== ["c", "m"])
            $this->handleFailedTest();
    }

    public function testParameters(): void
    {
        if ($this->route->getArguments() !== ["g" => "c", "h" => "e"])
            $this->handleFailedTest();
    }

    public function testRepetitiveParameters(): void
    {
        $this->parser->parameters = [
            2 => ":g",
            3 => ":h",
            4 => ":h"
        ];
        $this->route = new Route($this->request, $this->parser);

        if ($this->route->getArguments() !== ["g" => "c", "h" => ["d", "e"]])
            $this->handleFailedTest();
    }

    public function testNoEntry(): void
    {
        $this->parser->code = 404; // or 405 -> != 200
        $this->route = new Route($this->request, $this->parser);

        if ($this->route->getEntry() !== null ||
            $this->route->getArguments() !== null)
            $this->handleFailedTest();
    }
}
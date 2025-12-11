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

namespace Valvoid\Maze\Tests\Route\Parser;

use Valvoid\Maze\Route\Parser\Raw;
use Valvoid\Maze\Tests\Mocks\DirMock;
use Valvoid\Maze\Tests\Mocks\FileMock;
use Valvoid\Maze\Tests\Route\Mocks\InterpreterMock;
use Valvoid\Maze\Tests\Route\Mocks\RequestMock;
use Valvoid\Maze\Tests\Test;

class RawTest extends Test
{
    protected string|array $coverage = Raw::class;
    protected DirMock $dir;
    protected FileMock $file;
    protected InterpreterMock $interpreter;
    protected RequestMock $request;

    public function __construct()
    {
        $this->dir = new DirMock;
        $this->file = new FileMock;
        $this->request = new RequestMock;
        $this->interpreter = new InterpreterMock([]);

        $this->testNoEntry();

        $this->request->method = "m";
        $this->dir->filenames = ["f"];

        $this->testEmptyPath();
        $this->testPath();
        $this->testSubPath();
        $this->testExplicitParameter();
        $this->testInvalidParameter();
        $this->testDefaultParameter();
        $this->testAliasParameter();
    }

    public function testInvalidParameter(): void
    {
        $this->interpreter->valid = false;
        $this->request->path = ["p0", "p1"];
        $this->file->contents = [
            "/p0" => [

                // check and roll back
                "/:pa0" => [
                    "regex" => "r0",
                    "/p2" => [
                        "m" => ["e0"]
                    ]
                ]
            ],

            "/p0/:pa1" => [
                "m" => ["e1"],
                "regex" => "r1"
            ]
        ];

        $parser = $this->getParser();

        if ($parser->getEntry() !== null ||
            $parser->getParameters() !== [])
            $this->handleFailedTest();
    }

    public function testAliasParameter(): void
    {
        $this->request->path = ["p0", "p1"];
        $this->interpreter->valid = true;
        $this->file->contents = [
            "/p0" => [

                // check and roll back
                "/:pa0" => [
                    "regex" => "r0",
                    "/p2" => [
                        "m" => ["e0"]
                    ]
                ]
            ],

            "/p0/:pa1" => [
                "m" => ["e1"],
                "regex" => ":pa2",
            ]
        ];

        $parser = $this->getParser();

        // default regex by alias
        if ($this->interpreter->regex !== ":pa2" ||
            $parser->getEntry() !== ["e1"] ||

            // index inside path/route and
            // parameter name
            $parser->getParameters() !== [1 => ":pa1"])
            $this->handleFailedTest();
    }

    public function testDefaultParameter(): void
    {
        $this->request->path = ["p0", "p1"];
        $this->interpreter->valid = true;
        $this->file->contents = [
            "/p0" => [

                // check and roll back
                "/:pa0" => [
                    "regex" => "r0",
                    "/p2" => [
                        "m" => ["e0"]
                    ]
                ]
            ],

            // take param name
            "/p0/:pa1" => [
                "m" => ["e1"]
            ]
        ];

        $parser = $this->getParser();

        // default regex by param name
        if ($this->interpreter->regex !== ":pa1" ||
            $parser->getEntry() !== ["e1"] ||

            // index inside path/route and
            // parameter name
            $parser->getParameters() !== [1 => ":pa1"])
            $this->handleFailedTest();
    }

    public function testExplicitParameter(): void
    {
        $this->request->path = ["p0", "p1"];
        $this->interpreter->valid = true;
        $this->file->contents = [
            "/p0" => [

                // check and roll back
                "/:pa0" => [
                    "regex" => "r0",
                    "/p2" => [
                        "m" => ["e0"]
                    ]
                ]
            ],

            "/p0/:pa1" => [
                "m" => ["e1"],
                "regex" => "r1"
            ]
        ];

        $parser = $this->getParser();

        if ($parser->getEntry() !== ["e1"] ||

            // index inside path/route and
            // parameter name
            $parser->getParameters() !== [1 => ":pa1"])
            $this->handleFailedTest();
    }

    public function testNoEntry(): void
    {
        $this->request->method = "get";
        $this->request->path = [];

        if ($this->getParser([])->getEntry() !== null)
            $this->handleFailedTest();
    }

    public function testSubPath(): void
    {
        $this->request->path = ["p0", "p1"];
        $this->file->contents = [

            // sub path of next loop
            "/p0" => [

                // go back and
                // loop next
                "/p1/p2" => [
                    "m" => ["e0"]
                ]
            ],

            "/p0/p1" => [
                "m" => ["e1"]
            ]
        ];

        if ($this->getParser()->getEntry() !== ["e1"])
            $this->handleFailedTest();
    }

    public function testPath(): void
    {
        $this->request->path = ["p0", "p1", "p2"];
        $this->file->contents = [

            // stacked path key
            "/p0/p1" => [
                "/p2" => [
                    "m" => ["e"]
                ]
            ]
        ];

        if ($this->getParser()->getEntry() !== ["e"])
            $this->handleFailedTest();
    }

    public function testEmptyPath(): void
    {
        // empty = root index page
        $this->request->path = [];
        $this->dir->is = false;
        $this->file->contents = [
            "m" => ["e"]
        ];

        if ($this->getParser()->getEntry() !== ["e"])
            $this->handleFailedTest();
    }

    private function getParser(array $ids = ["i"]): Raw
    {
        return new Raw($this->dir,
            $this->file,
            $this->request,
            $this->interpreter,
            $ids
        );
    }
}
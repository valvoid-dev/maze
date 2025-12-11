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

namespace Valvoid\Maze\Tests\Compiler;

use Valvoid\Maze\Compiler\Compiler;
use Valvoid\Maze\Tests\Compiler\Mocks\NormalizerMock;
use Valvoid\Maze\Tests\Compiler\Mocks\ParserMock;
use Valvoid\Maze\Tests\Mocks\BoxMock;
use Valvoid\Maze\Tests\Mocks\DirMock;
use Valvoid\Maze\Tests\Mocks\FileMock;
use Valvoid\Maze\Tests\Test;

class CompilerTest extends Test
{
    protected string|array $coverage = Compiler::class;
    protected BoxMock $box;
    protected DirMock $dir;
    protected ParserMock $parser;
    protected FileMock $file;
    protected NormalizerMock $normalizer;
    protected Compiler $compiler;
    protected string $root;
    protected string $cache;
    protected string $state;
    protected string $routes;

    public function __construct()
    {
        $this->box = new BoxMock;
        $this->file = new FileMock;
        $this->dir = new DirMock;
        $this->parser = new ParserMock;
        $this->box->parser = $this->parser;
        $this->normalizer = new NormalizerMock;
        $this->root = realpath(__DIR__ . "/../..");
        $this->cache = "$this->root/src/Compiler/../../cache";
        $this->state = "$this->root/src/Compiler/../../state";
        $this->routes = "$this->root/src/Compiler/../../routes";

        $this->testInit();
        $this->testConfig();
        $this->testClear();
        $this->testCache();
        $this->testRoutes();
    }

    public function testInit(): void
    {
        $this->file->callback = function ($file) {

            if ($file == "$this->state/extensions.php")
                return [
                    "/config" => [
                        2 => "/id0",
                        6 => "/id1"
                    ],
                    "/routes" => [
                        2 => "/id0",
                        6 => "/id1"
                    ]
                ];

            if ($file == "/id1/f1/f3")
                return ["c0"];

            if ($file == "/id1/f2")
                return ["c1"];

            if ($file == "/id0/f4")
                return ["c2"];

            $this->handleFailedTest();

            return [];
        };

        $this->dir->is = function ($file) {
            return $file == "/id1/f1";
        };

        $this->dir->callback = function ($file) {
            if ($file == "/id1")
                return ["f1", "f2"];

            if ($file == "/id1/f1")
                return ["f3"];

            if ($file == "/id0")
                return ["f4"];

            $this->handleFailedTest();

            return [];
        };

        $this->compiler = new Compiler($this->box, $this->dir, $this->file, $this->normalizer);

        if ($this->normalizer->reset === false ||
            $this->normalizer->extensions != [
                "get" => "/r1, /r2",
                "post" => "/r3"] ||
            $this->box->parser->rawRoutes != [
                "/id1/f1/f3" => ["c0"],
                "/id1/f2" => ["c1"],
                "/id0/f4" => ["c2"],
            ]) $this->handleFailedTest();
    }

    public function testClear(): void
    {
        $deletes =
        $unlinks = [];

        $this->dir->is = function ($file) {
            return !str_ends_with($file, ".php");
        };

        $this->dir->callback = function ($file) {
            if ($file == "$this->cache/routes")
                return ["get.php", "post.php"];

            $this->handleFailedTest();

            return [];
        };

        $this->dir->delete = function ($dir) use (&$deletes) {
            $deletes[] = str_replace($this->cache, "", $dir);

            return true;
        };

        $this->file->is = function ($file) {
            return str_ends_with($file, ".php");
        };

        $this->file->unlink = function ($file) use (&$unlinks) {
            $unlinks[] = str_replace($this->cache, "", $file);

            return true;
        };

        $this->compiler->clear();

        if ($this->root === false ||
            $deletes != ["/routes"] ||
            $unlinks != [
                "/config.php",
                "/routes/get.php",
                "/routes/post.php"

            ]) $this->handleFailedTest();
    }

    public function testCache(): void
    {
        $this->dir->create = function ($dir) {
            if ($dir != "$this->cache/routes")
                $this->handleFailedTest();

            return true;
        };

        $this->file->put = function ($file, $content) {
            if ($file == "$this->cache/routes/get.php" &&
                $content != "<?php
return array (
  '/r2' => 1,
  '/:r1' => 0,
);") $this->handleFailedTest();

            if ($file == "$this->cache/routes/post.php" &&
                $content != "<?php
return array (
  '/r3' => 2,
);") $this->handleFailedTest();

            if ($file == "$this->cache/config.php" &&
                $content != "<?php
return array (
  'parameters' => 
  array (
    2 => '/id0',
    6 => '/id1',
  ),
);") $this->handleFailedTest();

            return true;
        };

        $this->compiler->cache();
    }

    public function testConfig(): void
    {
        // config IDs passed to parser
        if ($this->compiler->getConfig() != ["parameters" => [
                2 => "/id0",
                6 => "/id1"
            ]]) $this->handleFailedTest();
    }

    public function testRoutes(): void
    {
        if ($this->compiler->getRoutes() !== [
                "get" => ["/r2" => 1,

                    // sort
                    "/:r1" => 0],
                "post" => ["/r3" => 2],
            ])
            $this->handleFailedTest();
    }
}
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

namespace Valvoid\Maze\Tests\Config\Raw;

use Valvoid\Maze\Config\Raw\Raw;
use Valvoid\Maze\Tests\Config\Raw\Mocks\NormalizerMock;
use Valvoid\Maze\Tests\Mocks\DirMock;
use Valvoid\Maze\Tests\Mocks\FileMock;
use Valvoid\Maze\Tests\Test;

class RawTest extends Test
{
    protected string|array $coverage = Raw::class;
    protected FileMock $file;
    protected DirMock $dir;
    protected NormalizerMock $normalizer;

    public function __construct()
    {
        $this->dir = new DirMock;
        $this->file = new FileMock;
        $this->normalizer = new NormalizerMock;

        $this->testOrder();
        $this->testExtensionsDir();
        $this->testNoExtensions();
        $this->testParameter();
    }

    public function testParameter(): void
    {
        $this->dir = new DirMock;
        $this->file = new FileMock;
        $this->file->files = [];
        $this->normalizer = new NormalizerMock;
        $this->dir->callback = function (string $dir) {
            if (str_ends_with($dir, "/#1"))
                return [
                    "1.1", // dir asc order
                    "1.2" // file
                ];

            if (str_ends_with($dir, "/#1/1.1"))
                return [
                    "1.1.1"
                ];

            // #2
            return ["2.1"];
        };

        // nested dir
        $this->dir->is = fn (string $dir) =>
            str_ends_with($dir, "/#1/1.1");

        $this->file->callback = function (string $dir) {
            if (str_ends_with($dir, "/#2/2.1"))
                return [
                    "p1" => "v1"
                ];

            if (str_ends_with($dir, "/#1/1.1./1.1.1"))
                return [
                    "p2" => "v2",
                    "p3" => "v3"
                ];

            return [
                "p2" => "v2",
                "p3" => null,
                "p4" => "v4",
            ];
        };

        // no default parameters
        $config = new Raw($this->dir, $this->file, ["/#1", "/#2"], $this->normalizer);

        if ($config->getParameters() !== [
                "p2" => "v2",
                "p4" => "v4",
                "p1" => "v1"])
            $this->handleFailedTest();
    }

    public function testNoExtensions(): void
    {
        // no default parameters
        $config = new Raw($this->dir, $this->file, [], $this->normalizer);

        if ($config->getParameters() !== [])
            $this->handleFailedTest();
    }

    public function testExtensionsDir(): void
    {
        $this->dir->callback = function (string $dir): array {
            if (!str_ends_with($dir, "/#"))
                $this->handleFailedTest();

            return [];
        };

        new Raw($this->dir, $this->file, ["/#"], $this->normalizer);
    }

    public function testOrder(): void
    {
        $this->dir->filenames =
        $this->dir->dirs =
        $dirs = [];

        new Raw($this->dir, $this->file, ["#1", "#2"], $this->normalizer);

        foreach ($this->dir->dirs as $entry) {

            // alphabetically assertions
            // inside individual extension
            if ($entry["order"] !== SCANDIR_SORT_ASCENDING)
                $this->handleFailedTest();

            $dirs[] = substr($entry["dir"], -2);
        }

        // reversed assertions
        // higher package overrider lower
        if ($dirs !== ["#1", "#2"])
            $this->handleFailedTest();
    }
}
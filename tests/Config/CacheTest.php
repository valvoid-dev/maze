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

namespace Valvoid\Maze\Tests\Config;

use Valvoid\Maze\Config\Cache;
use Valvoid\Maze\Tests\Mocks\FileMock;
use Valvoid\Maze\Tests\Test;

class CacheTest extends Test
{
    protected string|array $coverage = Cache::class;
    private FileMock $file;
    private string $root;

    public function __construct()
    {
        $this->file = new FileMock;
        $this->root = realpath(__DIR__ . "/../..");

        $this->testNoCachedConfig();
        $this->testParameters();
        $this->testFile();
    }

    public function testNoCachedConfig(): void
    {
        $this->file->exists = false;
        $cache = new Cache($this->file);

        if ($cache->getParameters() !== null)
            $this->handleFailedTest();
    }

    public function testParameters(): void
    {
        $this->file->exists = true;
        $this->file->contents = ["parameters" => ["###"]];
        $cache = new Cache($this->file);

        if ($cache->getParameters() !== ["###"])
            $this->handleFailedTest();
    }

    public function testFile(): void
    {
        $this->file->existsCallback = function (string $file): bool {
            if (!$this->isConfigFile($file))
                $this->handleFailedTest();

            return true;
        };

        $this->file->callback = function (string $file): array {
            if (!$this->isConfigFile($file))
                $this->handleFailedTest();

            return ["parameters" => []];
        };

        new Cache($this->file);
    }

    private function isConfigFile(string $file): bool
    {
        return str_ends_with($file, "/cache/config.php") &&
            $this->root == realpath(substr($file, 0,-17)) &&
            $this->root !== false;
    }
}
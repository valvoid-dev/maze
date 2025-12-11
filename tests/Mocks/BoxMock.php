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

use Valvoid\Box\Box;
use Valvoid\Maze\Compiler\Parser;
use Valvoid\Maze\Config\Cache;
use Valvoid\Maze\Config\Raw\Raw;
use Valvoid\Maze\Route\Route;
use Valvoid\Maze\Tests\Compiler\Mocks\ParserMock;
use Valvoid\Maze\Wrappers\File;

class BoxMock extends Box
{
    public FileMock $file;
    public RouteMock $route;
    public ParserMock $parser;
    public CacheConfigMock $cacheConfig;
    public RawConfigMock $rawConfig;
    public array $references = [];
    public array $abstractions = [];
    public array $arguments = [];
    public function get(string $class, ...$args): object
    {
        if ($class === Parser::class) {
            $this->parser->add(...$args);
            return $this->parser;
        } else
        return match ($class) {
            Cache::class => $this->cacheConfig ??= new CacheConfigMock,
            Raw::class => $this->rawConfig ??= new RawConfigMock(...$args),
            File::class => $this->file ??= new FileMock,
            Route::class => $this->route = new RouteMock(...$args),
            default => new $class(...$args)
        };
    }

    public function recycle(string|array ...$classes): void {}
    public function inject(string $class, ...$arguments): void {
        $this->arguments[$class] = $arguments;
    }
    public function map(string $class, string $abstraction): void {
        $this->abstractions[$class] = $abstraction;
    }
    public function unset(string $class): void {}
}
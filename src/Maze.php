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

namespace Valvoid\Maze;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Maze\Config\Cache as CachedConfig;
use Valvoid\Maze\Config\Raw\Raw as RawConfig;
use Valvoid\Maze\Route\Parser\Cache as CacheParser;
use Valvoid\Maze\Route\Parser\Parser;
use Valvoid\Maze\Route\Parser\Raw as RawParser;
use Valvoid\Maze\Route\Route;
use Valvoid\Maze\Wrappers\File;

/**
 * Router to map HTTP requests to custom entries.
 */
class Maze
{
    /** @var array<string, string> Default parameters. */
    private array|null $parameters;

    /**
     * Constructs the router.
     *
     * @param Box $box Dependency container.
     * @throws Exception Error.
     */
    public function __construct(
        private readonly Box $box)
    {
        $this->parameters = $box->get(CachedConfig::class)
            ->getParameters();

        // cache variation or
        // raw fallback
        if ($this->parameters !== null)
            $box->map(CacheParser::class, Parser::class);

        else {
            $extensions = $box->get(File::class)

                // default error is enough
                ->require(__DIR__ . "/../state/extensions.php");

            $box->map(RawParser::class, Parser::class);
            $box->inject(RawParser::class,

                // raw route dirs
                ids: $extensions["/routes"]);

            $this->parameters = $box->get(RawConfig::class,

                // raw config dirs
                ids: $extensions["/config"])
                ->getParameters();
        }
    }

    /**
     * Returns route.
     *
     * @return Route Route.
     * @throws Exception Error.
     */
    public function getRoute(): Route
    {
        return $this->box->get(Route::class,

            // default interpreter parameters
            parameters: $this->parameters);
    }
}
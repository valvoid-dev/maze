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

namespace Valvoid\Maze\Route;

use Valvoid\Maze\Route\Parser\Parser;

/**
 * Route wrapper to provide callable response entry.
 */
class Route
{
    /** @var null|array<string, string> Named arguments. */
    private null|array $arguments = null;

    /** @var null|array Callable response entry. */
    private null|array $entry = null;

    /** @var int HTTP status code. */
    private int $code;

    /**
     * Constructs the route.
     *
     * @param Request $request Server request.
     * @param Parser $parser Parser.
     */
    public function __construct(Request $request, Parser $parser)
    {
        $this->code = $parser->getStatusCode();

        if ($this->code == 200) {
            $this->entry = $parser->getEntry();
            $path = $request->getPath();

            // named arguments (parameter => value)
            foreach ($parser->getParameters() as $index => $parameter) {

                // remove :parameter indicator
                $parameter = substr($parameter, 1);

                // parameter
                if (!isset($this->arguments[$parameter]))
                    $this->arguments[$parameter] = $path[$index];

                // nth repetitive parameter
                elseif (is_array($this->arguments[$parameter]))
                    $this->arguments[$parameter][] = $path[$index];

                // first repetitive parameter
                else $this->arguments[$parameter] = [
                    $this->arguments[$parameter],
                    $path[$index]
                ];
            }
        }
    }

    /**
     * Returns HTTP status code.
     *
     * @return int 200, 404, or 405
     */
    public function getStatusCode(): int
    {
        return $this->code;
    }

    /**
     * Returns callable response entry.
     *
     * @return null|array Entry.
     */
    public function getEntry(): null|array
    {
        return $this->entry;
    }

    /**
     * Returns named entry arguments (parameter => argument).
     *
     * @return null|array<string, string> Arguments.
     */
    public function getArguments(): null|array
    {
        return $this->arguments;
    }
}

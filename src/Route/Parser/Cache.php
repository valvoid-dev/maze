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

namespace Valvoid\Maze\Route\Parser;

use Exception;
use Valvoid\Maze\Route\Interpreter;
use Valvoid\Maze\Route\Request;
use Valvoid\Maze\Wrappers\File;

/**
 * Cache route parser to extract a normalized route.
 */
class Cache extends Parser
{
    /**
     * Constructs the route parser.
     *
     * @param Interpreter $interpreter Parameter validator.
     * @param File $file File wrapper.
     * @param Request $request Server request.
     * @throws Exception Error.
     */
    public function __construct(Request $request, Interpreter $interpreter,
                                File $file)
    {
        $this->interpreter = $interpreter;
        $this->fileWrapper = $file;
        $this->method = $request->getMethod();
        $this->path = $request->getPath();
        $this->pathSize = count($this->path);
        $this->file = __DIR__ . "/../../../cache/routes/$this->method.php";

        if ($file->exists($this->file)) {

            // require wrapper
            // default error is enough
            $routes = $this->fileWrapper->require($this->file);

            // index page without path
            if ($this->pathSize == 0) {
                if (isset($routes[$this->method])) {
                    $this->entry = $routes[$this->method];
                    $this->code = 200;
                }

            // nested page
            } elseif (!$this->parseRoute($routes))
                $this->code = 404;

        } else $this->code = 405;
    }

    /**
     * Parses route.
     *
     * @param mixed $entry Eventually a route.
     * @param int $offset Segment of the server path to validate against.
     * @throws Exception Error.
     */
    private function parseRoute(mixed $entry, int $offset = 0): bool
    {
        $nextOffset = $offset + 1;

        // impossible match
        if ($nextOffset > $this->pathSize)
            return false;

        foreach ($entry as $key => $value) {

            // jump over indicators like:
            // regex, get, post, delete, ...
            if ($key[0] != '/')
                continue;

            // normalize key
            $segment = substr($key, 1);
            $slug = $this->path[$offset];

            // parameter segment
            if ($segment[0] == ':') {
                if ($this->interpreter->isValid(

                    // explicit, alias or
                    // default from config
                    $value["regex"] ?? $segment, $slug))
                    $this->parameters[$offset] =

                        // keep only parameter name and
                        // get value from request path by index
                        $segment;

                else {
                    $this->unsetParameters($offset);

                    continue;
                }

            // path segment
            } elseif ($slug != $segment) {
                $this->unsetParameters($offset);

                continue;
            }

            // has more slugs
            if ($nextOffset < $this->pathSize) {
                if ($this->parseRoute($value, $nextOffset))
                    return true;

            // all done
            // check entry by method
            } elseif (isset($value[$this->method])) {
                $this->entry = $value[$this->method];
                $this->code = 200;

                return true;
            }
        }

        return false;
    }
}
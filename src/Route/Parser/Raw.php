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
use Valvoid\Maze\Wrappers\Dir;
use Valvoid\Maze\Wrappers\File;

/**
 * Raw route parser to extract a non-normalized route defined
 * in extension files.
 */
class Raw extends Parser
{
    /** @var Dir Directory wrapper. */
    private Dir $dirWrapper;

    /**
     * Constructs the route parser.
     *
     * @param Interpreter $interpreter Parameter validator.
     * @param Dir $dir Directory wrapper.
     * @param File $file File wrapper.
     * @param Request $request Server request.
     * @param array $ids Extender package IDs.
     * @throws Exception Error.
     */
    public function __construct(Dir $dir, File $file, Request $request,
                                Interpreter $interpreter, array $ids)
    {
        $this->interpreter = $interpreter;
        $this->dirWrapper = $dir;
        $this->fileWrapper = $file;
        $this->method =  $request->getMethod();
        $this->path = $request->getPath();
        $this->pathSize = count($this->path);
        $this->code = 404;

        // flip default top-down (ascending) order
        // take topmost match
        foreach (array_reverse($ids) as $path) {

            // take first match
            // parse only current request
            if ($this->loadRoutes($path))
                break;

            // reset parameters
            $this->parameters = [];
        }
    }

    /**
     * Loads routes from persisted files.
     *
     * @param string $dir Directory to loop.
     * @throws Exception Error.
     */
    private function loadRoutes(string $dir): bool
    {
        // scan dir wrapper
        $filenames = $this->dirWrapper->getFilenames($dir);

        if ($filenames === false)
            throw new Exception(
                "Can't read route files from dir '$dir'"
            );

        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $this->file = "$dir/$filename";

                // maybe nested dirs
                if ($this->dirWrapper->is($this->file))
                    $this->loadRoutes($this->file);

                else {

                    // require wrapper
                    // default error is enough
                    $routes = $this->fileWrapper->require($this->file);

                    // index page without path
                    if ($this->pathSize == 0) {
                        if (isset($routes[$this->method])) {
                            $this->entry = $routes[$this->method];
                            $this->code = 200;

                            return true;
                        }

                    // nested page
                    } elseif ($this->parseRoute($routes))
                        return true;
                }
            }

        return false;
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
        if (!is_array($entry))
            throw new Exception(
                "The file '$this->file' contains invalid " .
                "routes structure. It must return an array. Route " .
                "keys must point to an array."
            );

        foreach ($entry as $key => $value) {
            if (!is_string($key))
                throw new Exception(
                    "The file '$this->file' contains a " .
                    "non-string key ($key). All keys must be a string."
                );

            // jump over indicators like:
            // regex, get, post, delete, ...
            if ($key[0] != '/')
                continue;

            // remove leading, trailing, or multi slash values
            $route = array_filter(

                // loopable segments
                explode('/', $key)
            );

            // normalize keys
            $route = array_values($route);
            $segments = count($route);
            $nextOffset = $offset + $segments;

            if ($segments == 0)
                throw new Exception(
                    "The key '$key' in the file " .
                    "'$this->file' contains empty segments."
                );

            // impossible match
            if ($nextOffset > $this->pathSize)
                continue;

            // index is relative to key segments
            // offset is absolute to server path slugs
            foreach ($route as $index => $segment) {
                $slug = $this->path[$offset + $index];

                // parameter segment
                if ($segment[0] == ':') {
                    if ($this->interpreter->isValid(

                        // explicit, alias or
                        // default from config
                        $value["regex"] ?? $segment, $slug))
                        $this->parameters[$offset + $index] =

                            // keep only parameter name and
                            // get value from request path by index
                            $segment;

                    else {
                        $this->unsetParameters($offset);

                        continue 2;
                    }

                // path segment
                } elseif ($slug != $segment) {
                    $this->unsetParameters($offset);

                    continue 2;
                }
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

            // keep code  and
            // check other file maybe
            } else $this->code = 405;
        }

        return false;
    }
}

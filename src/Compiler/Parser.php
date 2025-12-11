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

namespace Valvoid\Maze\Compiler;

use Exception;

/**
 * Routes parser.
 */
class Parser
{
    /** @var string Current file. */
    private string $file;

    /** @var string[] HTTP methods.  */
    private array $methods = [
        "get",
        "post",
        "put",
        "delete",
        "patch",
        "options",
        "head"
    ];

    /** @var array Extracted routes by HTTP method. */
    private array $routes = [
        "get" => [],
        "post" => [],
        "put" => [],
        "delete" => [],
        "patch" => [],
        "options" => [],
        "head" => []
    ];

    /**
     * Constructs the parser.
     *
     * @param mixed $routes Maybe routes.
     * @throws Exception
     */
    public function __construct(mixed $routes, string $file)
    {
        $this->file = $file;

        if (!is_array($routes))
            throw new Exception(
                "The routes file '$file' must return an array."
            );

        // root can't be param
        if (isset($routes["regex"]))
            throw new Exception(
                "The root in '$file' wraps regex ballast."
            );

        $this->extract($routes);
    }

    /**
     * Extracts routes.
     *
     * @param array $routes
     * @param array $breadcrumb
     * @throws Exception
     */
    private function extract(mixed $routes, array $breadcrumb = []): void
    {
        foreach ($routes as $key => $value)
            if (!is_string($key) || $key === "")
                throw new Exception(
                    "The file '$this->file' contains " .
                    "invalid key '$key' that must be a non-empty " .
                    "string."
                );

            // path indicator
            elseif ($key[0] == '/') {

                // remove leading, trailing, or multi slash values
                $segments = array_filter(

                    // loopable segments
                    explode('/', $key));

                if (count($segments) == 0)
                    throw new Exception(
                        "The file '$this->file' contains an " .
                        "invalid path '$key'."
                    );

                $segments = array_merge($breadcrumb, $segments);

                // all methods path reset
                if ($value === null) {
                    foreach ($this->methods as $method)
                        $this->append($segments, $method, $method, $value);

                } elseif (is_array($value)) {

                    // extract regex individually
                    // due to free order HTTP method maybe match first
                    // value can be null reset
                    if (array_key_exists("regex", $value)) {
                        $index = array_key_last($segments);
                        $parameter = $segments[$index];
                        $segments[$index] = [
                            "parameter" => $parameter,
                            "regex" => $value["regex"]
                        ];

                        // is parameter
                        // 0 = no leading slash
                        if ($parameter[0] != ':')
                            throw new Exception(
                                "The file '$this->file' contains " .
                                "a ballast regex '" . $value["regex"] . "'."
                            );
                    }

                    $this->extract($value, $segments);

                // unknown value
                } else throw new Exception(
                    "The key '$key' in file '$this->file' " .
                    "must point to an array or null value."
                );

            // method indicator
            } elseif (in_array($key, $this->methods))
                $this->append($breadcrumb, $key, $key, $value);

            // unknown indicator
            elseif ($key != "regex")
                throw new Exception(
                    "The file '$this->file' contains an " .
                    "unknown indicator key '$key'."
                );
    }

    /**
     * Appends route.
     *
     * @param array $breadcrumb
     * @param string $method
     * @param string $key
     * @param mixed $value
     */
    private function append(array $breadcrumb, string $method,
                            string $key, mixed $value): void
    {
        // result the route points to
        // reset variable since multi methods possible
        $assignment = [$key => $value];

        foreach (array_reverse($breadcrumb) as $segment) {

            // normalize individual regex parameter
            if (is_array($segment)) {
                $assignment["regex"] = $segment["regex"];
                $segment = $segment["parameter"];
            }

            $assignment = ["/$segment" => $assignment];
        }

        // append loopable
        $this->routes[$method][] = $assignment;
    }

    /**
     * Returns routes by HTTP method.
     *
     * @return array Routes.
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
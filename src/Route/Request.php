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

use Exception;

/**
 * Request wrapper to normalize server path and HTTP method.
 */
class Request
{
    /** @var string HTTP method. */
    private string $method;

    /** @var string[] Server path segments. */
    private array $path;

    /**
     * Constructs the request.
     *
     * @throws Exception Error.
     */
    public function __construct()
    {
        // method spoofing (PUT, DELETE, ...) or
        // fall back to default
        $this->method = $_POST['_method'] ??
            $_GET['_method'] ??
            $_SERVER['REQUEST_METHOD'];

        // normalize
        $this->method = strtolower($this->method);
        $path = parse_url($_SERVER['REQUEST_URI'],

            // remove ballast
            PHP_URL_PATH);

        if (!is_string($path))
            throw new Exception(
                "Can't extract path from request URI '".
                $_SERVER['REQUEST_URI'] . "'"
            );

        // remove leading, trailing, or multi slash values
        $this->path = array_filter(

            // loopable segments
            explode('/', $path)
        );

        // normalize keys
        $this->path = array_values($this->path);

        // comparable segments
        foreach ($this->path as &$segment)
            $segment = urldecode($segment);
    }

    /**
     * Returns loopable, comparable path segments.
     *
     * @return string[] Path.
     */
    public function getPath(): array
    {
        return $this->path;
    }

    /**
     * Returns lowercased HTTP method.
     *
     * @return string Method.
     */
    public function getMethod(): string
    {
        return $this->method;
    }
}

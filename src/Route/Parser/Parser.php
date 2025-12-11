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

use Valvoid\Maze\Route\Interpreter;
use Valvoid\Maze\Wrappers\File;

/**
 * Parser to extract a route.
 */
abstract class Parser
{
    /** @var Interpreter Parameter validator. */
    protected Interpreter $interpreter;

    /** @var string HTTP method. */
    protected string $method;

    /** @var string[] Server path. */
    protected array $path;

    /** @var int Number of server path segments. */
    protected int $pathSize;

    /** @var array Extracted path parameters. */
    protected array $parameters = [];

    /** @var null|array Entry the method and path are pointing to. */
    protected null|array $entry = null;

    /** @var string Current routes file. */
    protected string $file;

    /** @var File File wrapper. */
    protected File $fileWrapper;

    /** @var int HTTP status code. */
    protected int $code;

    /**
     * Removes parameters with key bigger than or
     * equal to index.
     *
     * @param int $index Index.
     */
    protected function unsetParameters(int $index): void
    {
        foreach ($this->parameters as $key => $value)
            if ($key >= $index)
                unset($this->parameters[$key]);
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
     * Returns entry the method and path are pointing to or
     * null for no such entry.
     *
     * @return null|array Nullable entry.
     */
    public function getEntry(): null|array
    {
        return $this->entry;
    }

    /**
     * Returns extracted path parameters.
     *
     * @return array Parameters.
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }
}
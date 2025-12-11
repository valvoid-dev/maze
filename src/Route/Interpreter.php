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
 * Interpreter to validate server path slugs (data) against route
 * constraint segments (parameter).
 */
class Interpreter
{
    /** @var array Default parameters. */
    private array $parameters;

    /**
     * Constructs the interpreter.
     *
     * @param array $parameters Default parameters.
     */
    public function __construct(array $parameters)
    {
        // injected from config files
        $this->parameters = $parameters;
    }

    /**
     * Returns true indicator for a valid slug that passes
     * the regex else false.
     *
     * @param string $regex Route constraint segment.
     * @param string $slug Server path segment.
     * @return bool Indicator.
     * @throws Exception Error.
     */
    public function isValid(string $regex, string $slug): bool
    {
        // default/alias
        if ($regex[0] == ':')
            $regex = $this->parameters[$regex] ??
                throw new Exception(
                    "Default parameter ($regex) does not exists."
                );

        return match (preg_match("/$regex/", $slug)) {
            default => true,
            0 => false,
            false => throw new Exception(
                preg_last_error_msg()
            )
        };
    }
}
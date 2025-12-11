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

/**
 * Extension normalizer to merge route extensions into
 * a common data set.
 */
class Normalizer
{
    /** @var array Merged routes. */
    private array $data = [];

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

    /**
     *  Adds extension layer.
     *
     * @param array $extension Individual file content.
     */
    public function add(array $extension): void
    {
        // add on top to method category
        foreach ($extension as $method => $route) {
            if (!isset($this->data[$method]))
                $this->data[$method] = [];

            $this->overlay($this->data[$method], $route);
        }
    }

    /**
     * Overlays existing data.
     *
     * @param array $data Existing extension.
     * @param array $extension Layer on top.
     */
    private function overlay(array &$data, array $extension): void
    {
        foreach ($extension as $key => $value)

            // unique values
            // override regex, methods, null
            if (in_array($key, $this->methods) ||
                $key == "regex" ||
                $value === null)
                $data[$key] = $value;

            // merge paths
            else {

                // prev reset null value or
                // not exists yet
                if (!isset($data[$key]))
                    $data[$key] = [];

                $this->overlay($data[$key], $value);
            }
    }

    /**
     * Normalizes extension.
     */
    public function reset(): void
    {
        foreach ($this->data as $method => $routes) {
            $this->data[$method] = $this->getEntries($method, $routes);

            if (empty($this->data[$method]))
                unset($this->data[$method]);
        }
    }

    /**
     * Removes reset (null) entries.
     *
     * @param string $method
     * @param array $routes
     * @return array
     */
    private function getEntries(string $method, array $routes): array
    {
        $entries = [];

        foreach ($routes as $key => $value)
            if ($key == $method) {
                if ($value !== null) {
                    if (isset($routes["regex"]))
                        $entries["regex"] = $routes["regex"];

                    $entries[$key] = $value;
                }

            } elseif (is_array($value))  {
                $result = $this->getEntries($method, $value);

                if (!empty($result)) {
                    if (isset($routes["regex"]))
                        $entries["regex"] = $routes["regex"];

                    $entries[$key] = $result;
                }
            }

        return $entries;
    }

    /**
     * Returns normalized extension.
     *
     * @return array Extension.
     */
    public function getExtension(): array
    {
        return $this->data;
    }
}
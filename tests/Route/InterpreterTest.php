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

namespace Valvoid\Maze\Tests\Route;

use Exception;
use Valvoid\Maze\Route\Interpreter;
use Valvoid\Maze\Tests\Test;

class InterpreterTest extends Test
{
    protected string|array $coverage = Interpreter::class;
    protected Interpreter $interpreter;

    public function __construct()
    {
        $this->interpreter = new Interpreter([
            ":a" => "a"
        ]);

        $this->testDefaultParameter();
        $this->testValidSlug();
        $this->testInvalidSlug();
        $this->testRegexError();
    }

    public function testDefaultParameter(): void
    {
        if (!$this->interpreter->isValid(":a", "a"))
            $this->handleFailedTest();
    }

    public function testValidSlug(): void
    {
        if (!$this->interpreter->isValid("a", "a"))
            $this->handleFailedTest();
    }

    public function testInvalidSlug(): void
    {
        if ($this->interpreter->isValid("b", "a"))
            $this->handleFailedTest();
    }

    public function testRegexError(): void
    {
        try {
            @$this->interpreter->isValid("//", "");

            $this->handleFailedTest();

        // assertion
        } catch (Exception) {}
    }
}
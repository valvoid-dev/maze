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

namespace Valvoid\Maze\Tests\Config\Raw;

use Valvoid\Maze\Config\Raw\Normalizer;
use Valvoid\Maze\Tests\Test;

class NormalizerTest extends Test
{
    protected string|array $coverage = Normalizer::class;
    protected Normalizer $normalizer;

    public function __construct()
    {
        $this->normalizer = new Normalizer;

        $this->testOverlay();
        $this->testReset();
    }

    public function testOverlay(): void
    {
        $this->normalizer->add(["parameters" => ["p1" => "v1"]]);
        $this->normalizer->add(["parameters" => ["p2" => "v2"]]);
        $this->normalizer->add(["parameters" => ["p1" => null]]);

        if ($this->normalizer->getExtension() !=
            ["parameters" => ["p1" => null, "p2" => "v2"]])
            $this->handleFailedTest();
    }

    public function testReset(): void
    {
        $this->normalizer->reset();

        if ($this->normalizer->getExtension() !=
            ["parameters" => ["p2" => "v2"]])
            $this->handleFailedTest();
    }
}
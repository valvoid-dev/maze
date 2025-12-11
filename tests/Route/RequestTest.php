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

use Valvoid\Maze\Route\Request;
use Valvoid\Maze\Tests\Test;

class RequestTest extends Test
{
    protected string|array $coverage = Request::class;

    protected Request $request;

    public function __construct()
    {
        $_SERVER["REQUEST_METHOD"] = "POST";
        $_SERVER["REQUEST_URI"] = "/";
        $this->request = new Request;

        $this->testEmptyRootPath();
        $this->testPathSegments();
        $this->testQueryDrop();
        $this->testMethodNormalization();
        $this->testMethodSpoofing();
        $this->testEncodedDivider();
    }

    public function testEmptyRootPath(): void
    {
        if ($this->request->getPath() !== [])
            $this->handleFailedTest();
    }

    public function testPathSegments(): void
    {
        $_SERVER["REQUEST_URI"] = "/test/param";

        $this->request = new Request;

        if ($this->request->getPath() !== ["test", "param"])
            $this->handleFailedTest();
    }

    public function testEncodedDivider(): void
    {
        $_SERVER["REQUEST_URI"] = "/test/whatever%2Fparam";

        $this->request = new Request;

        if ($this->request->getPath() !== ["test", "whatever/param"])
            $this->handleFailedTest();
    }

    public function testQueryDrop(): void
    {
        $_SERVER["REQUEST_URI"] = "/?ballast=t/est";

        $this->request = new Request;

        if ($this->request->getPath() !== [])
            $this->handleFailedTest();

        $_SERVER["REQUEST_URI"] = "/path?ballast=t/est";

        $this->request = new Request;

        if ($this->request->getPath() !== ["path"])
            $this->handleFailedTest();
    }

    public function testMethodNormalization(): void
    {
        if ($this->request->getMethod() !== "post")
            $this->handleFailedTest();
    }

    public function testMethodSpoofing(): void
    {
        $_GET["_method"] = "WhaTeVer-GeT";
        $this->request = new Request;

        if ($this->request->getMethod() !== "whatever-get")
            $this->handleFailedTest();

        unset($_GET["_method"]);

        $_POST["_method"] = "WhaTeVer-poST";
        $this->request = new Request;

        if ($this->request->getMethod() !== "whatever-post")
            $this->handleFailedTest();
    }
}
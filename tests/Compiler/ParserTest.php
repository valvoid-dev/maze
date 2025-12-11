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

namespace Valvoid\Maze\Tests\Compiler;

use Exception;
use Valvoid\Maze\Compiler\Parser;
use Valvoid\Maze\Tests\Test;

class ParserTest extends Test
{
    protected string|array $coverage = Parser::class;

    public function __construct()
    {
        $this->testPathReset();
        $this->testIndicatorReset();
        $this->testMethodPlaceholder();
        $this->testIndividualRegex();
        $this->testNonArrayPathValue();
        $this->testRootRegexBallast();
        $this->testSlugRegexBallast();
        $this->testExtraction();
        $this->testRepetitiveStaticPathSegments();
        $this->testRepetitiveParameterSegments();
        $this->testFileContent();
        $this->testEmptyStringKey();
        $this->testIntKey();
        $this->testUnknownKey();
    }

    public function testPathReset(): void
    {
        $parser = new Parser(["/p1/:p1" => [
            "/:p1" => null,
            "get" => "v1",
            "regex" => "r1"
        ]], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "get" => null
                            ]
                        ]]],
                    1 => ["/p1" => [
                        "/:p1" => [
                            "get" => "v1",
                            "regex" => "r1"
                        ]]]
                ],
                "post" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "post" => null
                            ]
                        ]]],
                ],
                "delete" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "delete" => null
                            ]
                        ]]],
                ],
                "put" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "put" => null
                            ]
                        ]]],
                ],
                "options" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "options" => null
                            ]
                        ]]],
                ],
                "patch" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "patch" => null
                            ]
                        ]]],
                ],
                "head" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "regex" => "r1",
                            "/:p1" => [
                                "head" => null
                            ]
                        ]]],
                ]
            ])
            $this->handleFailedTest();
    }

    public function testIndicatorReset(): void
    {
        $parser = new Parser(["/p1/:p1" => [
            "/:p1" => [
                "get" => "v1",
                "regex" => null
            ],
            "get" => null,
            "regex" => "r2"
        ]], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "/:p1" => [
                                "get" => "v1",
                                "regex" => null
                            ],
                            "regex" => "r2"
                        ]]],
                    1 => ["/p1" => [
                        "/:p1" => [
                            "get" => null,
                            "regex" => "r2"
                        ]]]
                ],
                "post" => [],
                "delete" => [],
                "put" => [],
                "options" => [],
                "patch" => [],
                "head" => []
            ])
            $this->handleFailedTest();
    }

    public function testMethodPlaceholder(): void
    {
        $parser = new Parser([], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [],
                "post" => [],
                "delete" => [],
                "put" => [],
                "options" => [],
                "patch" => [],
                "head" => []
            ])
            $this->handleFailedTest();
    }

    public function testIndividualRegex(): void
    {
        $parser = new Parser(["/p1/:p1" => [
            "/:p1" => [
                "get" => "v1",
                "regex" => "r1"
            ],
            "get" => "v2",
            "regex" => "r2"
        ]], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/p1" => [
                        "/:p1" => [
                            "/:p1" => [
                                "get" => "v1",
                                "regex" => "r1"
                            ],
                            "regex" => "r2"
                        ]]],
                    1 => ["/p1" => [
                        "/:p1" => [
                            "get" => "v2",
                            "regex" => "r2"
                        ]]]
                ],
                "post" => [],
                "delete" => [],
                "put" => [],
                "options" => [],
                "patch" => [],
                "head" => []
            ])
            $this->handleFailedTest();
    }

    public function testRepetitiveStaticPathSegments(): void
    {
        $parser = new Parser(["/p1/p1" => ["get" => "v"]], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/p1" => ["/p1" => ["get" => "v"]]]
                ],
                "post" => [],
                "delete" => [],
                "put" => [],
                "options" => [],
                "patch" => [],
                "head" => []
            ])
            $this->handleFailedTest();
    }

    public function testRepetitiveParameterSegments(): void
    {
        $parser = new Parser(["/:p1/:p1" => ["get" => "v"]], "");

        // assertion
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/:p1" => ["/:p1" => ["get" => "v"]]]
                ],
                "post" => [],
                "delete" => [],
                "put" => [],
                "options" => [],
                "patch" => [],
                "head" => []
            ])
            $this->handleFailedTest();
    }

    public function testExtraction(): void
    {
        $parser = new Parser([
            "/p1" => [
                "delete" => "v1",
                "/p2" => [
                    "get" => "v2",
                    "post" => "v3",
                    "put" => "v4",
                    "/:p3" => [
                        "patch" => "v5",
                        "options" => "v6",
                        "head" => "v7",
                    ]
                ]
            ],
            "get" => "v8",
            "post" => "v9",
            "delete" => "v10",
            "put" => "v11",
            "options" => "v12",
            "patch" => "v13",
            "head" => "v14"
        ], "");

        // assertion
        // spread into loopable method collections
        if ($parser->getRoutes() != [
                "get" => [
                    0 => ["/p1" => ["/p2" => ["get" => "v2"]]],
                    1 => ["get" => "v8"]
                ],
                "post" => [
                    0 => ["/p1" => ["/p2" => ["post" => "v3"]]],
                    1 => ["post" => "v9"]
                ],
                "delete" => [
                    0 => ["/p1" => ["delete" => "v1"]],
                    1 => ["delete" => "v10"]
                ],
                "put" => [
                    0 => ["/p1" => ["/p2" => ["put" => "v4"]]],
                    1 => ["put" => "v11"]
                ],
                "options" => [
                    0 => ["/p1" => ["/p2" => ["/:p3" => ["options" => "v6"]]]],
                    1 => ["options" => "v12"]
                ],
                "patch" => [
                    0 => ["/p1" => ["/p2" => ["/:p3" => ["patch" => "v5"]]]],
                    1 => ["patch" => "v13"]
                ],
                "head" => [
                    0 => ["/p1" => ["/p2" => ["/:p3" => ["head" => "v7"]]]],
                    1 => ["head" => "v14"]
                ]

            ]) $this->handleFailedTest();
    }

    public function testNonArrayPathValue(): void
    {
        try {
            new Parser(["/path" => "#"], "");
            $this->handleFailedTest();

        // assertion
        // path must point to an array
        } catch (Exception) {}
    }

    public function testRootRegexBallast(): void
    {
        try {
            new Parser(["regex" => "#"], "");
            $this->handleFailedTest();

        // assertion
        // root cant have param regex
        } catch (Exception) {}
    }

    public function testSlugRegexBallast(): void
    {
        try {
            new Parser(["/slug" => ["regex" => "#"]], "");
            $this->handleFailedTest();

        // assertion
        // slug cant have regex
        } catch (Exception) {}
    }

    public function testFileContent(): void
    {
        try {
            new Parser("", "");
            $this->handleFailedTest();

        // assertion
        // file content must be an array
        } catch (Exception) {}
    }

    public function testUnknownKey(): void
    {
        try {
            new Parser(["#" => "#"], "");
            $this->handleFailedTest();

        // assertion
        } catch (Exception) {}
    }

    public function testIntKey(): void
    {
        try {
            new Parser([5 =>""], "");
            $this->handleFailedTest();

        // assertion
        } catch (Exception) {}
    }

    public function testEmptyStringKey(): void
    {
        try {
            new Parser(["" => ""], "");
            $this->handleFailedTest();

        // assertion
        } catch (Exception) {}
    }
}
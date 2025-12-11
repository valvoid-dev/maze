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
use Valvoid\Box\Box;
use Valvoid\Maze\Compiler\Normalizer as Normalizer;
use Valvoid\Maze\Config\Raw\Raw as RawConfig;
use Valvoid\Maze\Wrappers\Dir;
use Valvoid\Maze\Wrappers\File;

/**
 * Compiler to optimize routes and configs extensions.
 */
class Compiler
{
    /** @var Box Dependency container. */
    private Box $box;

    /** @var array Merged config. */
    private array $config;

    /** @var array Merged, exploded routes. */
    private array $routes;

    /** @var Dir Directory wrapper. */
    private Dir $dirWrapper;

    /** @var File File wrapper. */
    private File $fileWrapper;

    /** @var Normalizer Common util. */
    private Normalizer $normalizer;

    /**
     *  Constructs the compiler.
     *
     * @param Box $box Dependency container.
     * @param Dir $dir
     * @param Normalizer $normalizer
     * @param File $file
     * @throws Exception Error.
     */
    public function __construct(Box $box, Dir $dir, File $file,
                                Normalizer $normalizer)
    {
        $this->box = $box;
        $root = __DIR__ . "/../..";
        $this->dirWrapper = $dir;
        $this->fileWrapper = $file;
        $this->normalizer = $normalizer;
        $extensions = $file->require("$root/state/extensions.php");

        // currently only parameters
        $this->config["parameters"] = $box->get(RawConfig::class,

            // raw config dirs
            ids: $extensions["/config"])
            ->getParameters();

        // extender IDs as path
        foreach ($extensions["/routes"] as $path)
            $this->loadRoutes($path);

        $this->normalizer->reset();
        $this->routes = $this->normalizer->getExtension();

        $this->sort($this->routes);
    }

    /**
     * @param string $dir
     * @throws Exception
     */
    private function loadRoutes(string $dir): void
    {
        // scan dir wrapper
        $filenames = $this->dirWrapper->getFilenames($dir);

        if ($filenames === false)
            throw new Exception(
                "Can't read route files from dir '$dir'"
            );

        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $file = "$dir/$filename";

                // maybe nested dirs
                if ($this->dirWrapper->is($file))
                    $this->loadRoutes($file);

                else {
                    $parser = $this->box->get(Parser::class,

                        // maybe routes
                        routes: $this->fileWrapper->require($file),
                        file: $file);

                    foreach ($parser->getRoutes() as $method => $routes)
                        foreach ($routes as $route)
                            $this->normalizer->add(

                                // drop loopable keys and
                                // overlay by method
                                [$method => $route]);
                }
            }
    }

    /**
     * Sorts the routes.
     *
     * @param array $routes Routes.
     */
    private function sort(array &$routes): void
    {
        foreach ($routes as &$value) {
            if (is_array($value)) {
                $this->sort($value);

                // push parameter after static slugs
                uksort($value, function ($a, $b) {
                    if (is_string($a) && is_string($b))
                        if ($a[0] == '/' && $b[0] == '/')
                            if ($a[1] == ':' && $b[1] != ':')
                                return 1;

                            elseif ($a[1] != ':' && $b[1] == ':')
                                return -1;

                    if ($a == $b)
                        return 0;

                    return ($a < $b) ? -1 : 1;
                });
            }
        }
    }

    /**
     * Caches routes and configs.
     *
     * @throws Exception Error.
     */
    public function cache(): void
    {
        if ($this->routes == [])
            throw new Exception(
                "No raw routes found to cache. Create some " .
                "and execute the command again."
            );

        $this->clear();

        $prefix = __DIR__ . "/../../cache";
        $dir = "$prefix/routes";

        if (!$this->dirWrapper->create($dir))
            throw new Exception(
                "Can't create routes cache directory '$dir'"
            );

        // write HTTP method files
        foreach ($this->routes as $method => $routes) {
            $this->fileWrapper->put("$dir/$method.php",
                "<?php" .
                "\nreturn " . var_export($routes, true) . ";");
        }

        $this->fileWrapper->put("$prefix/config.php",
            "<?php" .
            "\nreturn " . var_export($this->config, true) . ";");
    }

    /**
     * Deletes cached routes and configs.
     *
     * @throws Exception Internal error.
     */
    public function clear(): void
    {
        $this->delete(__DIR__ . "/../../cache/config.php");
        $this->delete(__DIR__ . "/../../cache/routes");
    }

    /**
     * Deletes file or directory.
     *
     * @param string $file Dir or file.
     * @throws Exception Internal error.
     */
    private function delete(string $file): void
    {
        if ($this->dirWrapper->is($file)) {
            foreach ($this->dirWrapper->getFilenames($file) as $filename)
                if ($filename != "." && $filename != "..")
                    $this->delete("$file/$filename");

            if (!$this->dirWrapper->delete($file))
                throw new Exception(
                    "Can't delete the directory \"$file\"."
                );

        } elseif ($this->fileWrapper->is($file))
            if (!$this->fileWrapper->unlink($file))
                throw new Exception(
                    "Can't delete the file \"$file\"."
                );
    }

    /**
     * Returns config.
     *
     * @return array Config.
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Returns routes.
     *
     * @return array Routes.
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
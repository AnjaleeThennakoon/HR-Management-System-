<?php


namespace App\Support\Modules;

use Illuminate\Support\Facades\File;

 class ModuleRouteLoader
{
    public function __construct(
        private ModuleManager $modules,
    )
    {
    }

    public function requireWebRoutes(): void
    {
        $this->requireRoutes('web.php');
    }

    public function requireApiRoutes(): void
    {
        $this->requireRoutes('api.php');
    }

    private function requireRoutes(string $filename): void
    {
        foreach ($this->discoverRouteFiles($filename) as $path) {
            require $path;
        }
    }

    /**
     * @return list<string>
     */
    private function discoverRouteFiles(string $filename): array
    {
        $paths = [];

        foreach ($this->modules->enabledManifests() as $manifest) {
            $path = $manifest['path'] . DIRECTORY_SEPARATOR . 'IO' . DIRECTORY_SEPARATOR . 'Routes' . DIRECTORY_SEPARATOR . $filename;
            if (File::isFile($path)) {
                $paths[] = $path;
            }
        }

        sort($paths);

        return $paths;
    }
}

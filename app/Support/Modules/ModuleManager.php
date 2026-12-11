<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\Facades\File;

class ModuleManager
{
    /** @var list<string>|null */
    private ?array $enabledPatterns = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $manifests = null;

    public function preset(): string
    {
        return (string) config('modules.preset', 'full');
    }

    /**
     * @return list<string>
     */
    public function enabledPatterns(): array
    {
        if ($this->enabledPatterns !== null) {
            return $this->enabledPatterns;
        }

        $explicit = config('modules.enabled', []);
        if (is_array($explicit) && count($explicit) > 0) {
            return $this->enabledPatterns = array_values($explicit);
        }

        $preset = $this->preset();
        $presets = config('modules.presets', []);

        return $this->enabledPatterns = array_values($presets[$preset] ?? $presets['full'] ?? ['hrm.*']);
    }

    public function isEnabled(string $moduleKey): bool
    {
        $moduleKey = strtolower($moduleKey);

        foreach ($this->enabledPatterns() as $pattern) {
            if ($this->matchesPattern($moduleKey, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function matchesPattern(string $moduleKey, string $pattern): bool
    {
        $pattern = strtolower($pattern);
        if ($pattern === $moduleKey) {
            return true;
        }
        if (str_ends_with($pattern, '.*')) {
            $prefix = substr($pattern, 0, -1); // hrm.* → hrm.
            if (str_starts_with($moduleKey, $prefix) || $moduleKey === rtrim($prefix, '.')) {
                return true;
            }
        }

        return false;
    }

    public function isProjectEnabled(string $project): bool
    {
        return $this->isEnabled(strtolower($project).'.*')
            || $this->isEnabled(strtolower($project));
    }

    public function clearCache(): void
    {
        $this->enabledPatterns = null;
        $this->manifests = null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function manifests(): array
    {
        if ($this->manifests !== null) {
            return $this->manifests;
        }

        $this->manifests = [];
        $projects = config('modules.projects', []);

        foreach ($projects as $project => $pathOrPaths) {
            $paths = is_array($pathOrPaths) ? $pathOrPaths : [$pathOrPaths];

            foreach ($paths as $path) {
                if (! is_string($path) || ! File::isDirectory($path)) {
                    continue;
                }

                foreach ($this->discoverModuleDirectories($path) as $moduleDir) {
                    $moduleName = basename($moduleDir);
                    $key = strtolower((string) $project).'.'.strtolower($moduleName);
                    $manifestFile = $moduleDir.DIRECTORY_SEPARATOR.'module.json';

                    $manifest = [
                        'key' => $key,
                        'project' => $project,
                        'module' => $moduleName,
                        'path' => $moduleDir,
                        'dependencies' => [],
                        'system_configurations' => [],
                    ];

                    if (File::exists($manifestFile)) {
                        $decoded = json_decode(File::get($manifestFile), true);
                        if (is_array($decoded)) {
                            $manifest = array_merge($manifest, $decoded);
                            $manifest['key'] = $key;
                            $manifest['path'] = $moduleDir;
                        }
                    }

                    $this->manifests[$key] = $manifest;
                }
            }
        }

        return $this->manifests;
    }

    /**
     * @return list<string>
     */
    private function discoverModuleDirectories(string $basePath): array
    {
        $modules = [];

        foreach (File::allFiles($basePath) as $file) {
            if ($file->getFilename() !== 'module.json') {
                continue;
            }

            $modules[] = $file->getPath();
        }

        sort($modules);

        return $modules;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function enabledManifests(): array
    {
        $out = [];
        foreach ($this->manifests() as $key => $manifest) {
            if ($this->isEnabled($key)) {
                $out[] = $manifest;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function migrationPaths(): array
    {
        $paths = [];
        foreach ($this->enabledManifests() as $manifest) {
            $migrationPath = $manifest['path'].DIRECTORY_SEPARATOR.'IO'.DIRECTORY_SEPARATOR.'Database'.DIRECTORY_SEPARATOR.'Migrations';
            if (File::isDirectory($migrationPath)) {
                $paths[] = $migrationPath;
            }
        }

        return $paths;
    }

    /**
     * @return list<string>
     */
    public function enabledSystemConfigurationNames(): array
    {
        $names = [];
        foreach ($this->enabledManifests() as $manifest) {
            $groups = $manifest['system_configurations'] ?? [];
            if (! is_array($groups)) {
                continue;
            }
            foreach ($groups as $groupNames) {
                if (is_array($groupNames)) {
                    foreach ($groupNames as $name) {
                        if (is_string($name) && $name !== '') {
                            $names[] = $name;
                        }
                    }
                }
            }
        }

        return array_values(array_unique($names));
    }
}

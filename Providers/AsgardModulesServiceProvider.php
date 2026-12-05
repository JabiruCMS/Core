<?php

namespace Modules\Core\Providers;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\ProviderRepository;
use Nwidart\Modules\LaravelModulesServiceProvider;
use Nwidart\Modules\ModuleManifest;

/**
 * Registers the AsgardCMS modules the way nwidart/laravel-modules 9 did. Two differences to nwidart 13:
 *
 * 1. Timing. nwidart 13 registers all modules - their service providers and the "files" from
 *    module.json (start.php, macros.php, composers.php, ...) - inside its register() method.
 *    AsgardCMS modules were written for nwidart 9, which did that in boot(): their providers and
 *    start files use translator, validator, Form/Html, routes, settings, ... - services Laravel only
 *    makes available after every provider is registered. So the modules are registered when this
 *    provider boots.
 *
 * 2. Module files are included with `include` (nwidart 13: `include_once`). They register per-app
 *    things (routes, view composers, macros), so they must run for every application instance -
 *    e.g. for every test, where a fresh app is created in the same PHP process. Files that declare
 *    global functions guard them with function_exists(), so including them again is safe.
 *
 * Requires nwidart's own provider to be excluded from package discovery in the project's
 * composer.json ("extra": {"laravel": {"dont-discover": ["nwidart/laravel-modules"]}}), otherwise
 * it would register the modules during register() anyway.
 */
class AsgardModulesServiceProvider extends LaravelModulesServiceProvider
{
    private bool $booting = false;

    public function boot()
    {
        parent::boot();

        $this->booting = true;
        $this->registerModules();
    }

    protected function registerModules()
    {
        if (!$this->booting) {
            return;
        }

        /** @var ModuleManifest $manifest */
        $manifest = $this->app->make(ModuleManifest::class);
        $manifest->registerAliases();

        (new ProviderRepository($this->app, new Filesystem(), $this->getCachedModulePath()))
            ->load($manifest->getProviders());

        $manifest->getModulesData()->each(function (array $module) {
            foreach ($module['files'] ?? [] as $file) {
                include $module['module_directory'] . DIRECTORY_SEPARATOR . $file;
            }
        });
    }
}

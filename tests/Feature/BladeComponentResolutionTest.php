<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BladeComponentResolutionTest extends TestCase
{
    public function test_blade_components_resolve_to_view_files(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $view) {
            if ($view->getExtension() !== 'php' || ! str_ends_with($view->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/<x-([a-zA-Z0-9_.:-]+)/', $view->getContents(), $matches);

            foreach (array_unique($matches[1]) as $component) {
                if ($component === 'slot' || str_starts_with($component, 'slot:') || $component === 'dynamic-component' || str_starts_with($component, 'event.')) {
                    continue;
                }

                $relative = str_replace('.', DIRECTORY_SEPARATOR, $component);
                $direct = resource_path('views/components/'.$relative.'.blade.php');
                $index = resource_path('views/components/'.$relative.'/index.blade.php');

                if (! File::exists($direct) && ! File::exists($index)) {
                    $missing[] = $view->getRelativePathname().' -> x-'.$component;
                }
            }
        }

        $this->assertSame([], $missing, implode(PHP_EOL, $missing));
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Finder\Finder;

/**
 * Precompiles every page template so the first person to open a screen does not wait.
 *
 * Laravel's own `view:cache` does not help on Windows: it hashes paths with backslashes
 * (...\views\components\field.blade.php) while pages are rendered with forward slashes
 * (...\views/components/field.blade.php), so the compiled files it writes are never found again.
 * This command asks the view finder for each path exactly as the renderer will.
 */
class WarmViewsCommand extends Command
{
    protected $signature = 'clinic:warm-views {--force : Recompile even if the compiled file is current}';

    protected $description = 'Precompile all page templates (use after installing or updating)';

    public function handle(): int
    {
        $finder = app('view')->getFinder();
        $compiler = app('blade.compiler');
        $root = resource_path('views');
        $compiled = 0;
        $current = 0;

        foreach (Finder::create()->in($root)->name('*.blade.php')->files() as $file) {
            $name = str_replace('/', '.', preg_replace('/\.blade\.php$/', '', str_replace('\\', '/', $file->getRelativePathname())));
            try {
                $path = $finder->find($name);
            } catch (InvalidArgumentException) {
                continue;
            }
            if ($this->option('force') || $compiler->isExpired($path)) {
                $compiler->compile($path);
                $compiled++;
            } else {
                $current++;
            }
        }

        $this->info("Page templates ready: $compiled compiled, $current already up to date.");

        return self::SUCCESS;
    }
}

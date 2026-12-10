<?php

namespace App\Console\Commands;

use App\Media\IdNamedFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RenameIdNamedFiles extends Command
{
    protected $signature = 'markedge:rename-id-files {--dry-run : List the new names without renaming anything}';

    protected $description = 'Give readable names to uploaded images that are still stored under a random ID, and update every page that uses them';

    public function handle(IdNamedFiles $files): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $results = $files->rename($dryRun);

        foreach ($results as $result) {
            $this->line(sprintf('  %s -> %s', $result['from'], $result['to'] ?? "{$result['problem']}, left as it is"));
        }

        $renamed = count(array_filter($results, fn (array $result): bool => $result['to'] !== null));
        $problems = count($results) - $renamed;

        if ($results === []) {
            $this->info('No uploaded file in use is named by an ID.');
        } else {
            $fileCount = $renamed.' '.Str::plural('file', $renamed);
            $this->info($dryRun ? "Would rename {$fileCount}. Nothing was changed." : "Renamed {$fileCount}.");
        }

        if ($problems > 0) {
            $this->warn('Skipped '.$problems.' '.Str::plural('file', $problems).' missing from storage.');
        }

        return self::SUCCESS;
    }
}

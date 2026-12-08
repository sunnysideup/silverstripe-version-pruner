<?php

declare(strict_types=1);

namespace Sunnysideup\VersionPruner\Tasks;

use SilverStripe\Control\Director;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Dev\BuildTask;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\Versioned\Versioned;
use Sunnysideup\VersionPruner\VersionedOrphanCleaner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

class CleanVersionedOrphans extends BuildTask
{
    protected string $title = 'Clean orphaned version records';

    protected static string $description = 'Find or remove orphaned subclass version rows in batches. CLI only.';

    protected static string $commandName = 'clean-versioned-orphans';

    private const DEFAULT_BATCH_SIZE = 1000;

    private static int $batch_size = self::DEFAULT_BATCH_SIZE;

    private static bool $can_run_in_browser = false;

    public function getOptions(): array
    {
        return [
            new InputOption('dry', 'd', InputOption::VALUE_NONE, 'Report orphans without deleting them'),
            new InputOption('batch-size', null, InputOption::VALUE_REQUIRED, 'Rows per batch, from 1 to 10000'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        if (!Director::is_cli()) {
            $output->writeln('This task can only be run on the command line.');
            return Command::FAILURE;
        }

        $batchSize = $input->getOption('batch-size') ?? $this->config()->get('batch_size') ?? self::DEFAULT_BATCH_SIZE;
        if (
            !is_numeric($batchSize)
            || !preg_match('/^[0-9]+$/', (string) $batchSize)
            || (int) $batchSize < 1
            || (int) $batchSize > 10000
        ) {
            $output->writeln('Batch size must be a whole number between 1 and 10000.');
            return Command::FAILURE;
        }

        $dryRun = (bool) $input->getOption('dry');
        $schema = DataObject::getSchema();
        $tables = DB::get_schema()->tableList();
        $pairs = [];
        $missing = [];

        foreach (ClassInfo::subclassesFor(DataObject::class, false) as $class) {
            if (!class_exists($class) || is_a($class, TestOnly::class, true) || !$class::has_extension(Versioned::class)) {
                continue;
            }
            $fields = $schema->databaseFields($class, false);
            unset($fields['ID']);
            if (!$fields) {
                continue;
            }
            $owner = DataObject::singleton($class);
            if ($owner->config()->get('versioned_orphans_disabled')) {
                continue;
            }
            $suffixes = [''];
            foreach ((array) $owner->config()->get('versionableExtensions') as $extension => $extensionSuffixes) {
                if ($owner->hasExtension($extension)) {
                    array_push($suffixes, ...(array) $extensionSuffixes);
                }
            }
            foreach (array_unique($suffixes) as $suffix) {
                $suffix = $suffix ? '_' . $suffix : '';
                $base = $schema->tableName($schema->baseDataClass($class)) . $suffix . '_Versions';
                $child = $schema->tableName($class) . $suffix . '_Versions';
                if (strcasecmp($base, $child) === 0 || !isset($tables[strtolower($child)])) {
                    continue;
                }
                if (!isset($tables[strtolower($base)])) {
                    $missing[$child] = $base;
                    continue;
                }
                $pairs[$tables[strtolower($child)]] = $tables[strtolower($base)];
            }
        }

        // Never guess that every child row is disposable when its base table is missing.
        if ($missing) {
            foreach ($missing as $child => $base) {
                $output->writeln("Missing base table {$base} for {$child}; no rows were deleted.");
            }
            return Command::FAILURE;
        }

        $output->writeln($dryRun ? 'Dry run: no rows will be deleted.' : 'Deleting orphaned version rows.');
        $cleaner = VersionedOrphanCleaner::create();
        $total = 0;
        foreach ($pairs as $child => $base) {
            $output->writeln("Checking {$child} against {$base}...");
            $count = $cleaner->cleanTable($child, $base, (int) $batchSize, $dryRun);
            $total += $count;
            $output->writeln("{$child}: {$count} " . ($dryRun ? 'orphaned rows found' : 'rows deleted'));
        }
        $output->writeln('Total: ' . $total);
        return Command::SUCCESS;
    }
}

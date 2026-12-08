<?php

declare(strict_types=1);

namespace Sunnysideup\VersionPruner\Tests;

use InvalidArgumentException;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\DB;
use Sunnysideup\VersionPruner\VersionedOrphanCleaner;

class VersionedOrphanCleanerTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        DB::query('CREATE TABLE "OrphanCleanerBase" ("ID" INT PRIMARY KEY, "RecordID" INT, "Version" INT)');
        DB::query('CREATE TABLE "OrphanCleanerChild" ("ID" INT PRIMARY KEY, "RecordID" INT, "Version" INT)');
        DB::query('INSERT INTO "OrphanCleanerBase" ("ID", "RecordID", "Version") VALUES (1, 10, 1), (2, 10, 2), (3, 20, 1)');
        DB::query('INSERT INTO "OrphanCleanerChild" ("ID", "RecordID", "Version") VALUES (1, 10, 1), (2, 10, 3), (3, 20, 1), (4, 30, 1), (5, 40, 1), (6, 10, 2)');
    }

    protected function tearDown(): void
    {
        DB::query('DROP TABLE IF EXISTS "OrphanCleanerChild"');
        DB::query('DROP TABLE IF EXISTS "OrphanCleanerBase"');
        parent::tearDown();
    }

    public function testDryRunAndBatchedDeletion(): void
    {
        $cleaner = VersionedOrphanCleaner::create();
        $this->assertSame(3, $cleaner->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 2, true));
        $this->assertSame(6, (int) DB::query('SELECT COUNT(*) FROM "OrphanCleanerChild"')->value());
        $this->assertSame(3, $cleaner->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 2, false));
        $ids = DB::query('SELECT "ID" FROM "OrphanCleanerChild" ORDER BY "ID"')->column();
        $this->assertSame([1, 3, 6], array_map(intval(...), $ids));
        $this->assertSame(3, (int) DB::query('SELECT COUNT(*) FROM "OrphanCleanerBase"')->value());
        $this->assertSame(0, $cleaner->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 2, false));
    }

    public function testMissingBaseIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        VersionedOrphanCleaner::create()->cleanTable('OrphanCleanerChild', 'MissingBase', 2, false);
    }

    public function testMoreThanMysqlPlaceholderLimit(): void
    {
        for ($start = 100; $start < 66100; $start += 1000) {
            $rows = [];
            for ($id = $start; $id < $start + 1000; $id++) {
                $rows[] = "({$id}, {$id}, 1)";
            }
            DB::query('INSERT INTO "OrphanCleanerChild" ("ID", "RecordID", "Version") VALUES ' . implode(', ', $rows));
        }

        $cleaner = VersionedOrphanCleaner::create();
        $this->assertSame(66003, $cleaner->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 1000, true));
        $this->assertSame(66003, $cleaner->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 1000, false));
        $this->assertSame(3, (int) DB::query('SELECT COUNT(*) FROM "OrphanCleanerChild"')->value());
    }

    public function testInvalidBatchSizeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        VersionedOrphanCleaner::create()->cleanTable('OrphanCleanerChild', 'OrphanCleanerBase', 10001, false);
    }
}

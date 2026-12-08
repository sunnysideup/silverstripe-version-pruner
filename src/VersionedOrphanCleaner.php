<?php

declare(strict_types=1);

namespace Sunnysideup\VersionPruner;

use InvalidArgumentException;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\Queries\SQLDelete;
use SilverStripe\ORM\Queries\SQLSelect;

class VersionedOrphanCleaner
{
    use Injectable;

    public function cleanTable(string $child, string $base, int $batchSize, bool $dryRun): int
    {
        $tables = DB::get_schema()->tableList();
        if ($batchSize < 1 || $batchSize > 10000 || strcasecmp($child, $base) === 0
            || !isset($tables[strtolower($child)], $tables[strtolower($base)])) {
            throw new InvalidArgumentException('Invalid version table pair or batch size.');
        }
        $child = $tables[strtolower($child)];
        $base = $tables[strtolower($base)];
        $childSql = '"' . str_replace('"', '""', $child) . '"';
        $baseSql = '"' . str_replace('"', '""', $base) . '"';
        $join = "{$childSql}.\"RecordID\" = {$baseSql}.\"RecordID\" AND {$childSql}.\"Version\" = {$baseSql}.\"Version\"";
        $lastId = null;
        $total = 0;

        do {
            $query = SQLSelect::create()
                ->setSelect("{$childSql}.\"ID\"")
                ->setFrom($childSql)
                ->addLeftJoin($base, $join)
                ->addWhere("{$baseSql}.\"ID\" IS NULL")
                ->setOrderBy("{$childSql}.\"ID\" ASC")
                ->setLimit($batchSize);
            if ($lastId !== null) {
                $query->addWhere(["{$childSql}.\"ID\" > ?" => $lastId]);
            }
            $ids = $query->execute()->column();
            if (!$ids) {
                break;
            }
            $lastId = end($ids);
            if ($dryRun) {
                $total += count($ids);
                continue;
            }

            // Recheck the base table at deletion time in case a matching version was added.
            SQLDelete::create($childSql, [
                '"ID" IN (' . DB::placeholders($ids) . ')' => $ids,
                "NOT EXISTS (SELECT 1 FROM {$baseSql} WHERE {$join})",
            ])->execute();
            $total += DB::affected_rows();
        } while (true);

        return $total;
    }
}

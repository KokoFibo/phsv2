<?php

namespace Tests\Unit;

use App\Services\Import\SqlDumpParser;
use PHPUnit\Framework\TestCase;

class SqlDumpParserTest extends TestCase
{
    public function test_it_reads_inserts_with_escapes_and_nulls(): void
    {
        $sql = <<<'SQL'
CREATE TABLE `kotas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_kota` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO `kotas` VALUES (1,'Jakarta','2025-03-04 10:00:00'),(2,'O\'Brien (test), \"x\"',NULL);
INSERT INTO `other` VALUES (9,'ignored');
INSERT INTO `kotas` (`id`,`nama_kota`) VALUES (3,'姓名 ''quoted''');
SQL;
        $file = tempnam(sys_get_temp_dir(), 'dump');
        file_put_contents($file, $sql);

        $rows = iterator_to_array((new SqlDumpParser($file))->rows(['kotas']), false);

        $this->assertCount(3, $rows);
        $this->assertSame('Jakarta', $rows[0][1]['nama_kota']);
        $this->assertSame('O\'Brien (test), "x"', $rows[1][1]['nama_kota']);
        $this->assertNull($rows[1][1]['created_at']);
        $this->assertSame("姓名 'quoted'", $rows[2][1]['nama_kota']);
        unlink($file);
    }
}

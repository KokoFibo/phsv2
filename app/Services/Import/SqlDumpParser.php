<?php

namespace App\Services\Import;

use Generator;
use RuntimeException;

/**
 * Minimal, dependency-free reader for `mysqldump` files.
 * It understands CREATE TABLE (for column order) and multi-row INSERT … VALUES statements.
 */
class SqlDumpParser
{
    /** @var array<string,list<string>> */
    private array $columns = [];

    private string $sql;

    public function __construct(string $path)
    {
        if (! is_readable($path)) {
            throw new RuntimeException("Cannot read {$path}");
        }
        $this->sql = (string) file_get_contents($path);
        if (str_starts_with($this->sql, "\xEF\xBB\xBF")) {
            $this->sql = substr($this->sql, 3);
        }
        $this->readSchemas();
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_keys($this->columns);
    }

    private function readSchemas(): void
    {
        if (! preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`([^`]+)`\s*\((.*?)\)\s*ENGINE/is', $this->sql, $m, PREG_SET_ORDER)) {
            return;
        }
        foreach ($m as $t) {
            $cols = [];
            foreach (preg_split('/\R/', $t[2]) as $line) {
                if (preg_match('/^\s*`([^`]+)`\s+/', $line, $c)) {
                    $cols[] = $c[1];
                }
            }
            $this->columns[$t[1]] = $cols;
        }
    }

    /**
     * Yield every row of the given tables as [table, assoc row].
     *
     * @param  list<string>  $only
     * @return Generator<int,array{0:string,1:array<string,mixed>}>
     */
    public function rows(array $only): Generator
    {
        $offset = 0;
        $re = '/INSERT\s+(?:IGNORE\s+)?INTO\s+`([^`]+)`\s*(?:\(([^)]*)\))?\s*VALUES\s*/i';

        while (preg_match($re, $this->sql, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $table = $m[1][0];
            $pos = $m[0][1] + strlen($m[0][0]);
            $cols = isset($m[2][0]) && $m[2][0] !== ''
                ? array_map(fn ($c) => trim($c, " `\t\n"), explode(',', $m[2][0]))
                : ($this->columns[$table] ?? []);

            $wanted = in_array($table, $only, true);
            foreach ($this->tuples($pos) as $values) {
                if (! $wanted) {
                    continue; // still consume to move $pos forward
                }
                if ($cols === [] || count($cols) !== count($values)) {
                    throw new RuntimeException("Column mismatch in INSERT INTO `{$table}` (".count($values).' values).');
                }
                yield [$table, array_combine($cols, $values)];
            }
            $offset = $pos;
        }
    }

    /**
     * Parse "(…),(…);" starting at $pos; leaves $pos after the terminating semicolon.
     *
     * @return Generator<int,list<mixed>>
     */
    private function tuples(int &$pos): Generator
    {
        $s = $this->sql;
        $len = strlen($s);

        while ($pos < $len) {
            // skip separators
            while ($pos < $len && ($s[$pos] === ',' || ctype_space($s[$pos]))) {
                $pos++;
            }
            if ($pos >= $len || $s[$pos] === ';') {
                $pos++;

                return;
            }
            if ($s[$pos] !== '(') {
                throw new RuntimeException('Unexpected token in INSERT near byte '.$pos);
            }
            $pos++;
            $row = [];

            while (true) {
                while ($pos < $len && ctype_space($s[$pos])) {
                    $pos++;
                }
                $c = $s[$pos] ?? '';

                if ($c === "'") {
                    $row[] = $this->readString($pos);
                } elseif ($c === '_' ) { // _binary 'xxx' / _utf8mb4 'xxx'
                    $space = strpos($s, ' ', $pos);
                    $pos = $space === false ? $len : $space + 1;
                    continue;
                } else {
                    $end = $pos;
                    while ($end < $len && $s[$end] !== ',' && $s[$end] !== ')') {
                        $end++;
                    }
                    $raw = trim(substr($s, $pos, $end - $pos));
                    $row[] = strcasecmp($raw, 'NULL') === 0 ? null : $raw;
                    $pos = $end;
                }

                while ($pos < $len && ctype_space($s[$pos])) {
                    $pos++;
                }
                if (($s[$pos] ?? '') === ',') {
                    $pos++;
                    continue;
                }
                if (($s[$pos] ?? '') === ')') {
                    $pos++;
                    break;
                }
                throw new RuntimeException('Malformed row near byte '.$pos);
            }

            yield $row;
        }
    }

    private function readString(int &$pos): string
    {
        $s = $this->sql;
        $pos++; // opening quote
        $out = '';

        while (true) {
            $run = strcspn($s, "'\\", $pos);
            $out .= substr($s, $pos, $run);
            $pos += $run;
            $c = $s[$pos] ?? null;

            if ($c === null) {
                throw new RuntimeException('Unterminated string in dump');
            }
            if ($c === "'") {
                if (($s[$pos + 1] ?? '') === "'") { // doubled quote
                    $out .= "'";
                    $pos += 2;
                    continue;
                }
                $pos++;

                return $out;
            }
            // backslash escape
            $n = $s[$pos + 1] ?? '';
            $out .= match ($n) {
                'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", 'b' => "\x08",
                default => $n, // \\ \' \" \% \_ and anything else
            };
            $pos += 2;
        }
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * Read-only fingerprint of the clinical tables: COUNT(*) and CHECKSUM TABLE.
 *
 * Used to prove that a deploy / migration did not touch clinical data:
 *   php artisan sx:checksum --save=storage/app/sx-before.json
 *   php artisan migrate
 *   php artisan sx:checksum --compare=storage/app/sx-before.json   (exit 1 if anything changed)
 *
 * It only runs SELECT COUNT(*), SHOW TABLES and CHECKSUM TABLE. No row data
 * is printed or logged. CHECKSUM TABLE reads the whole table: run it off-hours
 * on large databases, and compare snapshots taken on the same server version.
 */
class SxChecksumCommand extends Command
{
    protected $signature = 'sx:checksum
        {--json : Print the snapshot as JSON}
        {--save= : Write the snapshot (JSON) to this path}
        {--compare= : Compare against a snapshot saved with --save; exit code 1 on any difference}';

    protected $description = 'Imprime COUNT(*) y CHECKSUM TABLE de las tablas clínicas (solo lectura) para probar inmutabilidad';

    public function handle(): int
    {
        $connection = DB::connection();

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('sx:checksum requiere MySQL/MariaDB (CHECKSUM TABLE). Driver actual: '.$connection->getDriverName());

            return self::FAILURE;
        }

        $snapshot = [
            'database' => $connection->getDatabaseName(),
            'server_version' => $this->serverVersion($connection),
            'generated_at' => now()->toIso8601String(),
            'tables' => $this->fingerprintTables($connection),
        ];

        if ($this->option('json')) {
            $this->line(json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->renderTable($snapshot);
        }

        if ($path = $this->option('save')) {
            file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL);
            $this->info("Snapshot guardado en {$path}");
        }

        if ($path = $this->option('compare')) {
            return $this->compareWith($path, $snapshot);
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    public function clinicalTables(Connection $connection): array
    {
        $tables = (array) config('expert_system.clinical_tables', []);

        foreach ((array) config('expert_system.clinical_table_prefixes', []) as $prefix) {
            $discovered = $connection->table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', $connection->getDatabaseName())
                ->where('TABLE_TYPE', 'BASE TABLE')
                ->where('TABLE_NAME', 'like', $prefix.'%')
                ->pluck('TABLE_NAME');

            foreach ($discovered as $table) {
                $tables[] = (string) $table;
            }
        }

        $tables = array_values(array_unique(array_filter(
            $tables,
            fn (string $table): bool => preg_match('/^[A-Za-z0-9_]+$/', $table) === 1,
        )));
        sort($tables);

        return $tables;
    }

    /**
     * @return array<string, array{exists: bool, rows: int|null, checksum: string|null}>
     */
    private function fingerprintTables(Connection $connection): array
    {
        $result = [];

        foreach ($this->clinicalTables($connection) as $table) {
            if (! $connection->getSchemaBuilder()->hasTable($table)) {
                $result[$table] = ['exists' => false, 'rows' => null, 'checksum' => null];

                continue;
            }

            $checksumRow = $connection->selectOne("CHECKSUM TABLE `{$table}`");

            $result[$table] = [
                'exists' => true,
                'rows' => $connection->table($table)->count(),
                'checksum' => isset($checksumRow->Checksum) ? (string) $checksumRow->Checksum : null,
            ];
        }

        return $result;
    }

    /**
     * @param  array{database: string, tables: array<string, array{exists: bool, rows: int|null, checksum: string|null}>}  $snapshot
     */
    private function renderTable(array $snapshot): void
    {
        $this->info("BD: {$snapshot['database']}");
        $this->table(
            ['tabla', 'filas (COUNT(*))', 'CHECKSUM TABLE'],
            collect($snapshot['tables'])->map(fn (array $data, string $table): array => [
                $table,
                $data['exists'] ? $data['rows'] : '(no existe)',
                $data['exists'] ? ($data['checksum'] ?? 'NULL') : '-',
            ])->values()->all(),
        );
    }

    /**
     * @param  array{tables: array<string, array{exists: bool, rows: int|null, checksum: string|null}>}  $current
     */
    private function compareWith(string $path, array $current): int
    {
        if (! is_file($path)) {
            $this->error("No existe el snapshot {$path}");

            return self::FAILURE;
        }

        try {
            $previous = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->error("El snapshot {$path} no es JSON válido");

            return self::FAILURE;
        }

        $differences = [];
        $tables = array_unique(array_merge(array_keys($previous['tables'] ?? []), array_keys($current['tables'])));
        sort($tables);

        foreach ($tables as $table) {
            $before = $previous['tables'][$table] ?? null;
            $after = $current['tables'][$table] ?? null;

            if ($before === null || $after === null) {
                $differences[] = [$table, $before === null ? 'nueva en el snapshot actual' : 'ya no se audita', '', ''];

                continue;
            }

            if ($before['rows'] !== $after['rows'] || $before['checksum'] !== $after['checksum'] || $before['exists'] !== $after['exists']) {
                $differences[] = [
                    $table,
                    'CAMBIÓ',
                    ($before['rows'] ?? '-').' → '.($after['rows'] ?? '-'),
                    ($before['checksum'] ?? '-').' → '.($after['checksum'] ?? '-'),
                ];
            }
        }

        if ($differences === []) {
            $this->info('Sin cambios: las tablas clínicas son idénticas al snapshot '.$path);

            return self::SUCCESS;
        }

        $this->error('Las tablas clínicas difieren del snapshot '.$path);
        $this->table(['tabla', 'estado', 'filas', 'checksum'], $differences);

        return self::FAILURE;
    }

    private function serverVersion(Connection $connection): string
    {
        return (string) ($connection->selectOne('SELECT VERSION() AS version')->version ?? 'desconocida');
    }
}

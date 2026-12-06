<?php

namespace Tests\Feature;

use App\Models\History;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SxChecksumCommandTest extends TestCase
{
    use DatabaseTransactions;

    private string $snapshotPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->snapshotPath = tempnam(sys_get_temp_dir(), 'sx-checksum-');
    }

    protected function tearDown(): void
    {
        @unlink($this->snapshotPath);
        parent::tearDown();
    }

    public function test_prints_count_and_checksum_for_every_clinical_table(): void
    {
        $this->artisan('sx:checksum')
            ->expectsOutputToContain('historias')
            ->expectsOutputToContain('control_medicacion')
            ->expectsOutputToContain('examen_diagnostico')
            ->expectsOutputToContain('radiografias')
            ->assertSuccessful();
    }

    public function test_json_snapshot_has_rows_and_checksum_per_table(): void
    {
        $this->artisan('sx:checksum', ['--save' => $this->snapshotPath])->assertSuccessful();

        $snapshot = json_decode((string) file_get_contents($this->snapshotPath), true);

        $this->assertSame(config('database.connections.mysql.database'), $snapshot['database']);
        foreach (config('expert_system.clinical_tables') as $table) {
            $this->assertArrayHasKey($table, $snapshot['tables']);
            $this->assertTrue($snapshot['tables'][$table]['exists']);
            $this->assertIsInt($snapshot['tables'][$table]['rows']);
            $this->assertNotNull($snapshot['tables'][$table]['checksum']);
        }
        $this->assertSame(History::query()->withTrashed()->count(), $snapshot['tables']['historias']['rows']);
    }

    public function test_compare_succeeds_when_nothing_changed(): void
    {
        $this->artisan('sx:checksum', ['--save' => $this->snapshotPath])->assertSuccessful();

        $this->artisan('sx:checksum', ['--compare' => $this->snapshotPath])
            ->expectsOutputToContain('Sin cambios')
            ->assertSuccessful();
    }

    public function test_compare_fails_when_a_clinical_table_changes(): void
    {
        $this->artisan('sx:checksum', ['--save' => $this->snapshotPath])->assertSuccessful();

        History::factory()->create();

        $this->artisan('sx:checksum', ['--compare' => $this->snapshotPath])
            ->expectsOutputToContain('difieren')
            ->assertFailed();
    }

    public function test_command_does_not_modify_clinical_tables(): void
    {
        $before = History::query()->withTrashed()->count();

        $this->artisan('sx:checksum')->assertSuccessful();
        $this->artisan('sx:checksum', ['--json' => true])->assertSuccessful();

        $this->assertSame($before, History::query()->withTrashed()->count());
    }

    public function test_missing_tables_are_reported_and_unsafe_names_ignored(): void
    {
        config([
            'expert_system.clinical_tables' => ['tabla_sx_inexistente', 'historias`; DROP TABLE historias; --'],
            'expert_system.clinical_table_prefixes' => [],
        ]);

        $this->artisan('sx:checksum', ['--save' => $this->snapshotPath])
            ->expectsOutputToContain('(no existe)')
            ->assertSuccessful();

        $snapshot = json_decode((string) file_get_contents($this->snapshotPath), true);
        $this->assertSame(['tabla_sx_inexistente'], array_keys($snapshot['tables']));
        $this->assertFalse($snapshot['tables']['tabla_sx_inexistente']['exists']);
    }

    public function test_compare_with_missing_or_invalid_snapshot_fails(): void
    {
        $this->artisan('sx:checksum', ['--compare' => $this->snapshotPath.'.no-existe'])->assertFailed();

        file_put_contents($this->snapshotPath, 'no es json');
        $this->artisan('sx:checksum', ['--compare' => $this->snapshotPath])->assertFailed();
    }
}

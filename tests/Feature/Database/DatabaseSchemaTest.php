<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlDatabaseTestCase;

class DatabaseSchemaTest extends MySqlDatabaseTestCase
{
    public function test_only_approved_business_tables_exist(): void
    {
        $tables = DB::select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME'
        );

        $tableNames = array_map(fn (object $row) => $row->TABLE_NAME, $tables);

        $this->assertSame(['migrations', 'projects', 'tasks'], $tableNames);
    }

    public function test_tables_use_innodb_and_utf8mb4_unicode_ci(): void
    {
        $tables = DB::select(
            "SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN ('projects', 'tasks')
             ORDER BY TABLE_NAME"
        );

        $this->assertCount(2, $tables);

        foreach ($tables as $table) {
            $this->assertSame('InnoDB', $table->ENGINE);
            $this->assertSame('utf8mb4_unicode_ci', $table->TABLE_COLLATION);
        }
    }

    public function test_projects_and_tasks_columns_and_defaults_match_specification(): void
    {
        $projectColumns = $this->columnsFor('projects');

        $this->assertSame('bigint unsigned', $projectColumns['id']->COLUMN_TYPE);
        $this->assertSame('NO', $projectColumns['id']->IS_NULLABLE);
        $this->assertSame('varchar(255)', $projectColumns['name']->COLUMN_TYPE);
        $this->assertSame('NO', $projectColumns['name']->IS_NULLABLE);
        $this->assertSame('int unsigned', $projectColumns['order_version']->COLUMN_TYPE);
        $this->assertSame('NO', $projectColumns['order_version']->IS_NULLABLE);
        $this->assertSame('0', (string) $projectColumns['order_version']->COLUMN_DEFAULT);
        $this->assertSame('timestamp', $projectColumns['created_at']->DATA_TYPE);
        $this->assertSame('timestamp', $projectColumns['updated_at']->DATA_TYPE);

        $taskColumns = $this->columnsFor('tasks');

        $this->assertSame('bigint unsigned', $taskColumns['id']->COLUMN_TYPE);
        $this->assertSame('NO', $taskColumns['id']->IS_NULLABLE);
        $this->assertSame('bigint unsigned', $taskColumns['project_id']->COLUMN_TYPE);
        $this->assertSame('NO', $taskColumns['project_id']->IS_NULLABLE);
        $this->assertSame('varchar(255)', $taskColumns['name']->COLUMN_TYPE);
        $this->assertSame('NO', $taskColumns['name']->IS_NULLABLE);
        $this->assertSame('int unsigned', $taskColumns['priority']->COLUMN_TYPE);
        $this->assertSame('NO', $taskColumns['priority']->IS_NULLABLE);
        $this->assertSame('timestamp', $taskColumns['created_at']->DATA_TYPE);
        $this->assertSame('timestamp', $taskColumns['updated_at']->DATA_TYPE);
    }

    public function test_expected_indexes_exist_without_redundant_project_id_index(): void
    {
        $projectIndexes = collect(DB::select('SHOW INDEX FROM projects'))
            ->groupBy('Key_name')
            ->map(fn ($rows) => [
                'unique' => ((int) $rows->first()->Non_unique) === 0,
                'columns' => $rows->sortBy('Seq_in_index')->pluck('Column_name')->all(),
            ])
            ->all();

        $this->assertSame(['PRIMARY', 'projects_name_unique'], $this->sortedKeys($projectIndexes));
        $this->assertTrue($projectIndexes['projects_name_unique']['unique']);
        $this->assertSame(['name'], $projectIndexes['projects_name_unique']['columns']);

        $taskIndexes = collect(DB::select('SHOW INDEX FROM tasks'))
            ->groupBy('Key_name')
            ->map(fn ($rows) => [
                'unique' => ((int) $rows->first()->Non_unique) === 0,
                'columns' => $rows->sortBy('Seq_in_index')->pluck('Column_name')->all(),
            ])
            ->all();

        $this->assertSame(['PRIMARY', 'tasks_project_id_priority_unique'], $this->sortedKeys($taskIndexes));
        $this->assertTrue($taskIndexes['tasks_project_id_priority_unique']['unique']);
        $this->assertSame(['project_id', 'priority'], $taskIndexes['tasks_project_id_priority_unique']['columns']);
    }

    public function test_foreign_key_uses_restrict_delete_rule(): void
    {
        $fk = DB::selectOne(
            "SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME
             FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
             INNER JOIN INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu
                ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
               AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
               AND rc.TABLE_NAME = kcu.TABLE_NAME
             WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
               AND rc.TABLE_NAME = 'tasks'
               AND kcu.COLUMN_NAME = 'project_id'"
        );

        $this->assertNotNull($fk);
        $this->assertSame('tasks_project_id_foreign', $fk->CONSTRAINT_NAME);
        $this->assertSame('RESTRICT', $fk->DELETE_RULE);
        $this->assertSame('projects', $fk->REFERENCED_TABLE_NAME);
        $this->assertSame('id', $fk->REFERENCED_COLUMN_NAME);
    }

    /**
     * @return array<string, object>
     */
    private function columnsFor(string $table): array
    {
        $rows = DB::select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?',
            [$table]
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->COLUMN_NAME] = $row;
        }

        return $indexed;
    }

    /**
     * @param  array<string, mixed>  $map
     * @return array<int, string>
     */
    private function sortedKeys(array $map): array
    {
        $keys = array_keys($map);
        sort($keys);

        return $keys;
    }
}

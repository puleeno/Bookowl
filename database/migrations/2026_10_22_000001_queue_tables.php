<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * Queue transport tables used by Witals\Framework\Queue\DatabaseQueue and
 * DatabaseFailedJobProvider. Table names are unprefixed by the queue driver,
 * so they must include the application prefix explicitly.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->jobs($db, $prefix);
        $this->failedJobs($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['failed_jobs', 'jobs'] as $name) {
            $table = $prefix . $name;
            if (!$db->hasTable($table)) {
                continue;
            }

            $instance = $db->table($table);
            if ($instance instanceof Table) {
                $schema = $instance->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function jobs(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'jobs';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('queue')->string(255)->nullable(false)->defaultValue('default');
        $schema->column('payload')->type('longtext')->nullable(false);
        $schema->column('attempts')->integer()->nullable(false)->defaultValue(0);
        $schema->column('reserved_at')->integer()->nullable();
        $schema->column('available_at')->integer()->nullable(false)->defaultValue(0);
        $schema->column('created_at')->integer()->nullable(false)->defaultValue(0);
        $schema->index(['queue', 'reserved_at', 'available_at']);
        $schema->save();
    }

    private function failedJobs(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'failed_jobs';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('connection')->string(255)->nullable(false)->defaultValue('default');
        $schema->column('queue')->string(255)->nullable(false)->defaultValue('default');
        $schema->column('payload')->type('longtext')->nullable(false);
        $schema->column('exception')->type('longtext')->nullable(false);
        $schema->column('failed_at')->type('datetime')->nullable(false);
        $schema->index(['queue']);
        $schema->save();
    }
};

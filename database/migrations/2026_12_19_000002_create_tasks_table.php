<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->string('name', 255);
            $table->unsignedInteger('priority');
            $table->timestamps();

            // Declared before the FK so InnoDB reuses its leading project_id prefix with no redundant index.
            $table->unique(
                ['project_id', 'priority'],
                'tasks_project_id_priority_unique'
            );

            $table->foreign(
                'project_id',
                'tasks_project_id_foreign'
            )
                ->references('id')
                ->on('projects')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};

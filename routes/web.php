<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProjectController::class, 'workspace'])->name('workspace');

Route::controller(ProjectController::class)->group(function (): void {
    Route::get('/projects', 'index')->name('projects.index');
    Route::get('/projects/create', 'create')->name('projects.create');
    Route::post('/projects', 'store')->name('projects.store');
    Route::get('/projects/{project}/tasks', 'workspace')->name('projects.tasks.workspace');
    Route::get('/projects/{project}/edit', 'edit')->name('projects.edit');
    Route::match(['put', 'patch'], '/projects/{project}', 'update')->name('projects.update');
    Route::delete('/projects/{project}', 'destroy')->name('projects.destroy');
});

Route::controller(TaskController::class)->group(function (): void {
    Route::get('/tasks', 'index')->name('tasks.index');
    Route::get('/tasks/search', 'search')->name('tasks.search');
    Route::post('/tasks', 'store')->name('tasks.store');
    Route::post('/projects/{project}/tasks', 'storeForProject')->name('projects.tasks.store');
    Route::get('/tasks/{task}/edit', 'edit')->name('tasks.edit');
    Route::match(['put', 'patch'], '/tasks/{task}', 'update')->name('tasks.update');
    Route::delete('/tasks/{task}', 'destroy')->name('tasks.destroy');
    Route::patch('/projects/{project}/tasks/kanban', 'moveKanban')->name('projects.tasks.kanban.move');
    Route::patch('/projects/{project}/tasks/reorder', 'reorder')->name('projects.tasks.reorder');
});

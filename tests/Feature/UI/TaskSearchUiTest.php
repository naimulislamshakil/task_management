<?php

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TaskSearchUiTest extends TestCase
{
    public function test_topbar_exposes_an_accessible_search_combobox_and_result_panel(): void
    {
        $markup = Blade::render('<x-topbar />');

        $this->assertStringContainsString('data-task-search', $markup);
        $this->assertStringContainsString('data-task-search-input', $markup);
        $this->assertStringContainsString('data-search-url="'.route('tasks.search').'"', $markup);
        $this->assertStringContainsString('role="combobox"', $markup);
        $this->assertStringContainsString('aria-autocomplete="list"', $markup);
        $this->assertStringContainsString('aria-controls="task-search-results"', $markup);
        $this->assertStringContainsString('data-task-search-results', $markup);
        $this->assertStringContainsString('role="listbox"', $markup);
        $this->assertStringContainsString('data-task-search-status', $markup);
    }

    public function test_search_script_uses_safe_rendering_accessible_navigation_and_stale_request_guards(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($script);
        $this->assertStringContainsString('AbortController', $script);
        $this->assertStringContainsString('requestSequence', $script);
        $this->assertStringContainsString('document.createElement', $script);
        $this->assertStringContainsString('textContent', $script);
        $this->assertStringContainsString("event.key === 'ArrowDown'", $script);
        $this->assertStringContainsString("event.key === 'Escape'", $script);
        $this->assertStringContainsString("link.setAttribute('role', 'option')", $script);
        $this->assertStringContainsString("link.setAttribute('tabindex', '-1')", $script);
        $this->assertStringContainsString("url.searchParams.set('project', String(numericProjectId))", $script);
        $this->assertStringContainsString("url.searchParams.set('view', 'board')", $script);
        $this->assertStringNotContainsString('innerHTML', $script);
    }
}

<?php

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class BaseLayoutTest extends TestCase
{
    public function test_homepage_uses_the_accessible_application_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('meta name="csrf-token"', false);
        $response->assertSee('Manage Projects');
        $response->assertSee('Organize projects and tasks in one focused workspace.');
        $response->assertSee('id="main-content"', false);
        $response->assertSee('id="app-confirm-dialog"', false);
        $response->assertSee('No projects yet');
    }

    public function test_success_flash_message_uses_the_status_alert(): void
    {
        $response = $this->withSession(['success' => 'Project saved.'])->get('/');

        $response->assertOk();
        $response->assertSee('Project saved.');
        $response->assertSee('role="status"', false);
        $response->assertSee('data-dismiss-alert', false);
    }

    public function test_alert_component_assigns_alert_role_to_errors(): void
    {
        $markup = Blade::render('<x-alert type="error" message="Unable to save." />');

        $this->assertStringContainsString('role="alert"', $markup);
        $this->assertStringContainsString('aria-live="assertive"', $markup);
        $this->assertStringContainsString('Unable to save.', $markup);
    }

    public function test_empty_state_component_exposes_a_status_and_action_slot(): void
    {
        $markup = Blade::render(
            '<x-empty-state title="No projects" message="Create your first project."><x-slot:action><a href="/projects/create">Create project</a></x-slot:action></x-empty-state>'
        );

        $this->assertStringContainsString('role="status"', $markup);
        $this->assertStringContainsString('No projects', $markup);
        $this->assertStringContainsString('Create project', $markup);
    }

    public function test_confirm_dialog_uses_native_dialog_markup_and_confirm_hook(): void
    {
        $markup = Blade::render('<x-confirm-dialog id="delete-dialog" title="Delete project" />');

        $this->assertStringContainsString('<dialog', $markup);
        $this->assertStringContainsString('data-confirm-dialog', $markup);
        $this->assertStringContainsString('data-confirm-dialog-confirm', $markup);
        $this->assertStringContainsString('delete-dialog-message', $markup);
    }

    public function test_form_error_renders_an_addressable_alert_message(): void
    {
        $errors = (new ViewErrorBag)->put(
            'default',
            new MessageBag(['name' => ['The name field is required.']])
        );
        View::share('errors', $errors);
        $markup = Blade::render('<x-form-error field="name" />', ['errors' => $errors]);

        $this->assertStringContainsString('id="name-error"', $markup);
        $this->assertStringContainsString('role="alert"', $markup);
        $this->assertStringContainsString('The name field is required.', $markup);
    }
}

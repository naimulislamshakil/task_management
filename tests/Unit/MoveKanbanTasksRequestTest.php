<?php

namespace Tests\Unit;

use App\Http\Requests\MoveKanbanTasksRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class MoveKanbanTasksRequestTest extends TestCase
{
    public function test_a_complete_board_with_empty_columns_is_valid(): void
    {
        $this->assertPayloadIsValid([
            'order_version' => 0,
            'columns' => $this->columns([
                'incomplete' => [1, 2],
                'assigned' => [],
                'paused' => [3],
                'completed' => [],
            ]),
        ]);
    }

    public function test_negative_versions_missing_columns_and_unknown_keys_are_rejected(): void
    {
        $this->assertPayloadIsInvalid([
            'order_version' => -1,
            'columns' => [
                'incomplete' => [],
                'assigned' => [],
                'paused' => [],
                'blocked' => [],
            ],
        ]);
        $this->assertPayloadIsInvalid([
            'order_version' => 0,
            'columns' => [
                'incomplete' => [],
                'assigned' => [],
                'paused' => [],
            ],
        ]);
    }

    public function test_malformed_task_ids_and_duplicates_across_columns_are_rejected(): void
    {
        $this->assertPayloadIsInvalid([
            'order_version' => 0,
            'columns' => $this->columns([
                'incomplete' => [1, 1],
                'assigned' => ['not-an-id'],
                'paused' => [0],
                'completed' => [],
            ]),
        ]);
        $this->assertPayloadIsInvalid([
            'order_version' => 0,
            'columns' => $this->columns([
                'incomplete' => [1],
                'assigned' => [1],
                'paused' => [],
                'completed' => [],
            ]),
        ]);
    }

    private function assertPayloadIsValid(array $payload): void
    {
        $validator = $this->makeValidator($payload);

        $this->assertFalse($validator->fails(), implode('; ', $validator->errors()->all()));
    }

    private function assertPayloadIsInvalid(array $payload): void
    {
        $validator = $this->makeValidator($payload);

        $this->assertTrue($validator->fails(), implode('; ', $validator->errors()->all()));
    }

    private function makeValidator(array $payload): \Illuminate\Contracts\Validation\Validator
    {
        $request = new MoveKanbanTasksRequest;
        $request->replace($payload);
        $validator = Validator::make($payload, $request->rules());
        $request->withValidator($validator);

        return $validator;
    }

    private function columns(array $overrides = []): array
    {
        return array_replace([
            'incomplete' => [],
            'assigned' => [],
            'paused' => [],
            'completed' => [],
        ], $overrides);
    }
}

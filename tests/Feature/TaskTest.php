<?php

use App\Models\User;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest is redirected to login', function () {

    $response = $this->get('/tasks');

    $response->assertRedirect('/login');
});

test('user only sees own tasks', function () {

    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $myTask = Task::factory()
        ->for($user)
        ->create([
            'title' => 'My Task'
        ]);

    $otherTask = Task::factory()
        ->for($otherUser)
        ->create([
            'title' => 'Other Task'
        ]);

    $response = $this
        ->actingAs($user)
        ->get('/tasks');

    $response->assertSee('My Task');

    $response->assertDontSee('Other Task');
});

test('task can be created', function () {

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post('/tasks', [
            'title' => 'Laravel Project',
            'description' => 'Task description',
            'status' => 'pending',
            'priority' => 'high',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('tasks', [
        'title' => 'Laravel Project',
        'user_id' => $user->id,
    ]);
});

dataset('invalid_task_data', [

    'empty title' => [
        ['title' => ''],
        'title'
    ],

    'invalid status' => [
        ['status' => 'wrong-status'],
        'status'
    ],

    'past due date' => [
        ['due_date' => now()->subDay()->format('Y-m-d')],
        'due_date'
    ],

]);

test('task validation fails', function ($invalidData, $field) {

    $user = User::factory()->create();

    $validData = [
        'title' => 'My Task',
        'description' => 'Description',
        'status' => 'pending',
        'priority' => 'high',
        'due_date' => now()->addDay()->format('Y-m-d'),
    ];

    $response = $this
        ->actingAs($user)
        ->post(
            route('tasks.store'),
            array_merge($validData, $invalidData)
        );

    $response->assertSessionHasErrors($field);

})->with('invalid_task_data');

test('user id from request is ignored', function () {

    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $this
        ->actingAs($user)
        ->post('/tasks', [

            'title' => 'Secure Task',

            'user_id' => $otherUser->id,

            'status' => 'pending',

            'priority' => 'low',
        ]);

    $this->assertDatabaseHas('tasks', [
        'title' => 'Secure Task',
        'user_id' => $user->id,
    ]);


    $this->assertDatabaseMissing('tasks', [
        'title' => 'Secure Task',
        'user_id' => $otherUser->id,
    ]);

});

test('user cannot update another users task', function () {

    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $task = Task::factory()
        ->for($otherUser)
        ->create([
            'title' => 'Original Title',
        ]);

    $response = $this
        ->actingAs($user)
        ->put(route('tasks.update', $task), [
            'title' => 'Hacked Title',
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'due_date' => optional($task->due_date)?->format('Y-m-d'),
        ]);

    $response->assertForbidden();

    expect($task->fresh()->title)
        ->toBe('Original Title');
});

test('user cannot delete task of another user', function () {

    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $task = Task::factory()
        ->for($otherUser)
        ->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('tasks.destroy', $task));

    $response->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
    ]);
    
});

test('old due date can remain unchanged during update', function () {

    $user = User::factory()->create();

    $task = Task::factory()
        ->for($user)
        ->create([
            'due_date' => now()->subDays(5),
        ]);

    $response = $this
        ->actingAs($user)
        ->put(route('tasks.update', $task), [
            'title' => 'Updated Title',
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'due_date' => $task->due_date->format('Y-m-d'),
        ]);

    $response->assertRedirect();

    expect($task->fresh()->title)
        ->toBe('Updated Title');
});

test('overdue filter shows only overdue tasks of the current user', function () {

    $user = User::factory()->create();
    $other = User::factory()->create();

    Task::factory()->for($user)->overdue()
        ->create(['title' => 'Alpha Overdue']);

    Task::factory()->for($user)->completed()
        ->create(['title' => 'Bravo Completed', 'due_date' => now()->subDays(5)]);

    Task::factory()->for($user)
        ->create(['title' => 'Charlie Future', 'status' => 'pending', 'due_date' => now()->addDays(5)]);

    Task::factory()->for($user)
        ->create(['title' => 'Delta NoDate', 'status' => 'pending', 'due_date' => null]);

    Task::factory()->for($other)->overdue()
        ->create(['title' => 'Echo OtherUser']);

    $this->actingAs($user)
        ->get('/tasks?overdue=1')
        ->assertSee('Alpha Overdue')
        ->assertDontSee('Bravo Completed')
        ->assertDontSee('Charlie Future')
        ->assertDontSee('Delta NoDate')
        ->assertDontSee('Echo OtherUser');
});

test('task is soft deleted', function () {

    $user = User::factory()->create();

    $task = Task::factory()
        ->for($user)
        ->create();

    $this
        ->actingAs($user)
        ->delete("/tasks/{$task->id}");

    $this->assertSoftDeleted('tasks', [
        'id' => $task->id,
    ]);
});

test('guest cannot create a task', function () {

    $this->post('/tasks', [
        'title' => 'Guest Task',
        'status' => 'pending',
        'priority' => 'low',
    ])->assertRedirect('/login');

    $this->assertDatabaseCount('tasks', 0);
});

test('user cannot open edit page of another users task', function () {

    $user = User::factory()->create();
    $task = Task::factory()->for(User::factory())->create();

    $this->actingAs($user)
        ->get(route('tasks.edit', $task))
        ->assertForbidden();
});

test('owner can update own task', function () {

    $user = User::factory()->create();

    $task = Task::factory()->for($user)->create([
        'title' => 'Old Title',
        'status' => 'pending',
        'priority' => 'low',
        'due_date' => null,
    ]);

    $this->actingAs($user)
        ->put(route('tasks.update', $task), [
            'title' => 'New Title',
            'description' => 'New description',
            'status' => 'completed',
            'priority' => 'high',
            'due_date' => now()->addDays(3)->format('Y-m-d'),
        ])
        ->assertRedirect(route('tasks.index'));

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'New Title',
        'status' => 'completed',
        'priority' => 'high',
    ]);
});

test('updating due date to a past date is rejected', function () {

    $user = User::factory()->create();
    $original = now()->addDays(5)->format('Y-m-d');

    $task = Task::factory()->for($user)->create([
        'due_date' => $original,
    ]);

    $this->actingAs($user)
        ->put(route('tasks.update', $task), [
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'due_date' => now()->subDay()->format('Y-m-d'),
        ])
        ->assertSessionHasErrors('due_date');

    expect($task->fresh()->due_date->format('Y-m-d'))->toBe($original);
});

test('task can be created with today as due date', function () {

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/tasks', [
            'title' => 'Due Today',
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => now()->format('Y-m-d'),
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tasks', ['title' => 'Due Today']);
});

test('can filter tasks by status', function () {

    $user = User::factory()->create();

    Task::factory()->for($user)->create(['title' => 'Alpha Pending', 'status' => 'pending']);
    Task::factory()->for($user)->create(['title' => 'Bravo Done', 'status' => 'completed']);

    $this->actingAs($user)
        ->get('/tasks?status=completed')
        ->assertSee('Bravo Done')
        ->assertDontSee('Alpha Pending');
});

test('can filter tasks by priority', function () {

    $user = User::factory()->create();

    Task::factory()->for($user)->create(['title' => 'Alpha High', 'priority' => 'high']);
    Task::factory()->for($user)->create(['title' => 'Bravo Low', 'priority' => 'low']);

    $this->actingAs($user)
        ->get('/tasks?priority=high')
        ->assertSee('Alpha High')
        ->assertDontSee('Bravo Low');
});

test('can search tasks by title', function () {

    $user = User::factory()->create();

    Task::factory()->for($user)->create(['title' => 'Buy groceries']);
    Task::factory()->for($user)->create(['title' => 'Write report']);

    $this->actingAs($user)
        ->get('/tasks?search=groceries')
        ->assertSee('Buy groceries')
        ->assertDontSee('Write report');
});

test('filters do not leak other users tasks', function () {

    $user = User::factory()->create();

    Task::factory()->for(User::factory())->create(['title' => 'Secret Task']);

    $this->actingAs($user)
        ->get('/tasks?search=Secret')
        ->assertDontSee('Secret Task');
});

test('owner can mark own task as completed', function () {

    $user = User::factory()->create();

    $task = Task::factory()->for($user)->create([
        'status' => 'pending',
    ]);

    $this->actingAs($user)
        ->from(route('tasks.index'))
        ->patch(route('tasks.change-status', $task))
        ->assertRedirect(route('tasks.index'));

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'status' => 'completed',
    ]);
});

test('user cannot change status of another users task', function () {

    $user = User::factory()->create();

    $otherUser = User::factory()->create();

    $task = Task::factory()->for($otherUser)->create([
        'status' => 'pending',
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.change-status', $task))
        ->assertForbidden();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'status' => 'pending',
    ]);
});
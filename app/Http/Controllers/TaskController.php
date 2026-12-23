<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use Illuminate\Http\RedirectResponse;
use App\Models\Task;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
  public function index(Request $request) 
  {
     $validated = $request->validate([
        'search' => ['nullable', 'string'],
        'status' => ['nullable', 'in:pending,completed,in_progress'],
        'priority' => ['nullable', 'in:low,medium,high'],
        'overdue'  => ['nullable', 'boolean']
    ]);
    $tasks = auth()->user()->tasks()
    ->when($validated['search'] ?? null, function ($query, $search) {
      $query->where('title', 'like', "%{$search}%");
    })
    ->when($validated['status'] ?? null, function ($query, $status) {
      $query->where('status', $status);
    })
    ->when($validated['priority'] ?? null, function ($query, $priority) {
      $query->where('priority', $priority);
    })
    ->when($request->boolean('overdue'), function ($query) {
            $query->overdue();
    })
    ->latest()
    ->paginate(5)
    ->withQueryString();
    return view('tasks.index', compact('tasks'));
  }

  public function create() 
  {
    return view('tasks.create');
  }

  public function store(StoreTaskRequest $request) :RedirectResponse
  {
    $request->user()->tasks()->create($request->validated());
    return redirect()->route('tasks.index')->with('success', 'tasks added succesfuly');
  }

  public function show(Task $task)
  {}

  public function edit(Task $task) 
  {
    Gate::authorize('update', $task);
    return view('tasks.edit', ['task' => $task]);
  }

  public function update(UpdateTaskRequest $request, Task $task) 
  {
    Gate::authorize('update', $task);
    $task->update($request->validated());
    return redirect()->route('tasks.index')->with('success', 'Task updated succesfuly');
  }

  public function destroy(Task $task)
  {
    Gate::authorize('delete', $task);
    $task->delete();
    return redirect()->route('tasks.index')->with('success', 'Task deleted succesfuly');
  }

  public function changeStatus(Task $task) 
  {
    Gate::authorize('update', $task);
    $task->update(['status' => 'completed']);
    return redirect()->back()->with('success', 'Task marked as completed');
  }
}

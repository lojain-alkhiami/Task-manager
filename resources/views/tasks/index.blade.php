<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tasks') }}
        </h2>
    </x-slot>

    <div class="py-12">
       <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                  @if (session('success'))
                   <div>
                     {{ session('success') }}
                   </div>
                  @endif

                  <form action="{{ route('tasks.index') }}" method="GET">      
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" value="{{ request('search') }}"> 

                    <label for="status">Status:</label>
                    <select name="status" id="status">
                      <option value="">-- All Status --</option>
                      <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>
                        pending
                      </option>
                      <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>
                        in_progress
                      </option>
                      <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>
                        completed
                      </option>
                    </select> 

                    <label for="priority">priority:</label>
                    <select name="priority" id="priority">
                      <option value="">-- All priority --</option>
                      <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>
                        high
                      </option>
                      <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>
                        medium
                      </option>
                      <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>
                        low
                      </option>
                    </select>

                    <div class="form-check">
                      <input type="checkbox" class="form-check-input" 
                      name="overdue" value="1" id="overdue"  
                      {{ request('overdue') ? 'checked' : '' }}
                      >
                      <label class="form-check-label" for="overdue">
                         only late tasks
                      </label>
                    </div>
                    <button type="submit">search</button>

                    <a href="{{ route('tasks.index') }}">clear</a>
                  </form>

                  <a href="{{ route('tasks.create') }}">New Task</a>

                     <table>
                        <tr>
                          <th>title</th>
                          <th>description</th>
                          <th>status</th>
                          <th>priority</th>
                          <th>due_date</th>
                          <th> action </th>
                        </tr>
                     
                        @forelse ($tasks as $task)
                        <tr class="{{ $task->is_overdue ? 'table-danger' : ''}}">
                          <td> 
                            {{ $task->title }} 
                            @if($task->is_overdue) 
                            <span style="color:red">late</span>
                            @endif
                          </td>
                          <td> {{ Str::limit($task->description, 20) }} </td>
                          <td> {{ $task->status }} </td>
                          <td> {{ $task->priority }} </td>
                          <td> {{ $task->due_date?->format('Y-m-d') ?? '-' }} </td>
                          <td>
                            <a href="{{ route('tasks.edit', $task->id) }}">Edit Task</a>
                            @if ($task->status !== 'completed')
                            <form action="{{ route('tasks.change-status', $task->id) }}" method="POST">
                              @csrf 
                              @method('patch')
                              <input type="submit" value="Mark as completed">
                            </form>
                            @endif
                            <form action="{{ route('tasks.destroy', $task->id) }}" method="POST" onsubmit="return confirm('are you sure you want to delete this task');">
                              @csrf
                              @method('delete')
                              <input type="submit" value="delete">
                            </form>
                          </td>
                        </tr>
                        @empty
                        <tr>
                          <td colspan="6" class="text-center py-4 text-gray-500">
                            there is no tasks right now
                          </td>
                        </tr>
                        @endforelse
                       </table>

                       <div class="mt-4">
                        {{ $tasks->links() }}
                       </div>

                       
                </div>
            </div>
        </div>
    </div>
</x-app-layout>



      

    

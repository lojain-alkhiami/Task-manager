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
                     <form action="{{ route('tasks.update', $task->id) }}" method="POST">
                      @csrf
                      @method('PUT')

                      <label for="title"> Title: </label> <br>
                      <input type="text" id="title" name="title" value="{{ old('title', $task->title) }}"> <br>
                      @error('title')
                      <p style="color:red"> {{ $message }} </p>
                      @enderror

                      <label for="description"> Description: </label> <br>
                      <textarea id="description" name="description">{{ old('description', $task->description) }}</textarea> <br>
                      @error('description')
                      <p style="color:red"> {{ $message }} </p>
                      @enderror

                      <label for="status">Status:</label> <br>
                      <select id="status" name="status">
                          <option value="">-- Select Status --</option>
                         <option value="pending" {{ old('status', $task->status) == 'pending' ? 'selected' : '' }}>
                           Pending
                         </option>
                         <option value="in_progress" {{ old('status', $task->status) == 'in_progress' ? 'selected' : '' }}>
                          In Progress
                         </option>
                         <option value="completed" {{ old('status', $task->status) == 'completed' ? 'selected' : '' }}>
                           Completed
                        </option>
                      </select> <br>
                       @error('status')
                         <p style="color:red">{{ $message }}</p>
                       @enderror

                       <label for="priority">priority:</label> <br>
                      <select id="priority" name="priority">
                          <option value="">-- Select priority --</option>
                         <option value="high" {{ old('priority', $task->priority) == 'high' ? 'selected' : '' }}>
                           high
                         </option>
                         <option value="medium" {{ old('priority', $task->priority) == 'medium' ? 'selected' : '' }}>
                          Medium
                         </option>
                         <option value="low" {{ old('priority', $task->priority) == 'low' ? 'selected' : '' }}>
                           low
                        </option>
                      </select> <br>

                      @error('priority')
                         <p style="color:red">{{ $message }}</p>
                       @enderror

                      <label for="due_date"> due_date: </label> <br>
                      <input type="date" id="due_date" name="due_date" 
                      value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"> <br>
                      @error('due_date')
                      <p style="color:red"> {{ $message }} </p>
                      @enderror
                      <br>

                      <input type="submit" value="update">
                     </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Task;


class TaskController extends Controller
{
    public function index(): JsonResponse
    {
        $tasks = Task::with('page')->get();

        return response()->json([
            'success' => true,
            'message' => 'Lista de tareas obtenida correctamente',
            'data' => $tasks
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'note' => ['required', 'string'],
            'date' => ['nullable', 'date'],
            'page_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        $task = Task::create([
            'title'        => $request->title,
            'note'         => $request->note,
            'date'         => $request->input('date'),
            'page_id'      => $request->input('page_id'),
            'is_my_day'    => $request->boolean('is_my_day'),
            'is_important' => $request->boolean('is_important'),
            'is_scheduled' => $request->filled('date'),
            'user_id'      => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tarea creada correctamente',
            'data' => $task
        ], 201); // 201 = Created
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'           => ['required', 'integer', 'exists:tasks,id'],
            'title'        => ['required', 'string', 'max:255'],
            'note'         => ['required', 'string'],
            'date'         => ['nullable', 'date'],
            'page_id'      => ['nullable', 'integer'],
            'is_my_day'    => ['boolean'],
            'is_important' => ['boolean'],
            'is_scheduled' => ['boolean'],
        ]);

        $task = $this->authorizeTask($validated['id'], $request->user());

        $task->update($request->only([
            'title',
            'note',
            'date',
            'page_id',
            'is_my_day',
            'is_important',
            'is_scheduled',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Tarea actualizada correctamente',
            'data'    => $task->fresh()
        ], 200);
    }

    public function delete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:tasks,id'],
        ]);

        $task = $this->authorizeTask($validated['id'], $request->user());

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tarea eliminada correctamente',
        ], 200);
    }


    protected function authorizeTask(int $taskId, $user): Task
    {
        return Task::where('id', $taskId)
            ->where('user_id', $user->id)
            ->firstOrFail();
    }
}

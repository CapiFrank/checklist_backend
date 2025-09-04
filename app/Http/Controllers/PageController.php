<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Page;

class PageController extends Controller
{
    public function index(): JsonResponse
    {
        $pages = Page::whereNull('parent_id')->with('children')->get();

        return response()->json([
            'success' => true,
            'message' => 'Lista de paginas obtenida correctamente',
            'data' => $pages,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'     => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:pages,id'],
        ]);

        // Validación extra: solo permitir que parent_id apunte a páginas raíz
        if (!empty($validated['parent_id'])) {
            $parent = Page::findOrFail($validated['parent_id']);
            if (!is_null($parent->parent_id)) {
                return response()->json([
                    'message' => 'No se puede asignar un hijo como padre',
                ], 422);
            }
        }

        $page = Page::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Página creada correctamente',
            'data'    => $page,
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'        => ['required', 'integer', 'exists:pages,id'],
            'title'     => ['required', 'string', 'max:255'],
        ]);
        $page = Page::findOrFail($request->id);

        if (!empty($validated['parent_id'])) {
            if ($validated['parent_id'] == $page->id) {
                return response()->json([
                    'message' => 'Una página no puede ser su propio padre',
                ], 422);
            }

            $parent = Page::findOrFail($validated['parent_id']);
            if (!is_null($parent->parent_id)) {
                return response()->json([
                    'message' => 'No se puede asignar un hijo como padre',
                ], 422);
            }
        }

        $page->update($request->only([
            'title',
            'parent_id',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Página actualizada correctamente',
            'data'    => $page->fresh(),
        ]);
    }

    public function delete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:pages,id'],
        ]);
        $page = Page::findOrFail($request->id);
        $page->delete();

        return response()->json([
            'success' => true,
            'message' => 'Página eliminada correctamente',
        ]);
    }
}

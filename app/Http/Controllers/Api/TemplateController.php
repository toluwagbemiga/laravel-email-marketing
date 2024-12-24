<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TemplateController extends Controller
{
    /**
     * Display a listing of templates.
     */
    public function index(Request $request): JsonResponse
    {
        $templates = Template::availableFor($request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $templates->items(),
            'pagination' => [
                'current_page' => $templates->currentPage(),
                'last_page' => $templates->lastPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
            ]
        ]);
    }

    /**
     * Store a newly created template.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'thumbnail' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        $template = $request->user()->templates()->create([
            'name' => $request->name,
            'content' => $request->content,
            'thumbnail' => $request->thumbnail,
            'is_public' => $request->boolean('is_public', false),
        ]);

        return response()->json([
            'success' => true,
            'data' => $template,
            'message' => 'Template created successfully'
        ], 201);
    }

    /**
     * Display the specified template.
     */
    public function show(Request $request, Template $template): JsonResponse
    {
        // Check if user can access this template (owns it or it's public)
        if ($template->user_id !== $request->user()->id && !$template->is_public) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $template
        ]);
    }

    /**
     * Update the specified template.
     */
    public function update(Request $request, Template $template): JsonResponse
    {
        // Only owner can update
        if ($template->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'thumbnail' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        $template->update($request->only([
            'name', 'content', 'thumbnail', 'is_public'
        ]));

        return response()->json([
            'success' => true,
            'data' => $template,
            'message' => 'Template updated successfully'
        ]);
    }

    /**
     * Remove the specified template.
     */
    public function destroy(Request $request, Template $template): JsonResponse
    {
        // Only owner can delete
        if ($template->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Check if template is being used by campaigns
        if ($template->campaigns()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete template that is being used by campaigns'
            ], 422);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template deleted successfully'
        ]);
    }

    /**
     * Get public templates.
     */
    public function public(): JsonResponse
    {
        $templates = Template::public()
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $templates->items(),
            'pagination' => [
                'current_page' => $templates->currentPage(),
                'last_page' => $templates->lastPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
            ]
        ]);
    }
}

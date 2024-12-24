<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class SubscriberController extends Controller
{
    /**
     * Display a listing of subscribers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->subscribers();

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by email or name
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $subscribers = $query->with('mailingLists')->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $subscribers->items(),
            'pagination' => [
                'current_page' => $subscribers->currentPage(),
                'last_page' => $subscribers->lastPage(),
                'per_page' => $subscribers->perPage(),
                'total' => $subscribers->total(),
            ]
        ]);
    }

    /**
     * Store a newly created subscriber.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|unique:subscribers,email,NULL,id,user_id,' . $request->user()->id,
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        $subscriber = $request->user()->subscribers()->create([
            'email' => $request->email,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'status' => 'active',
            'subscribed_at' => now(),
            'tags' => $request->tags,
            'custom_fields' => $request->custom_fields,
        ]);

        return response()->json([
            'success' => true,
            'data' => $subscriber,
            'message' => 'Subscriber created successfully'
        ], 201);
    }

    /**
     * Display the specified subscriber.
     */
    public function show(Request $request, Subscriber $subscriber): JsonResponse
    {
        if ($subscriber->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $subscriber->load(['mailingLists', 'campaignSends'])
        ]);
    }

    /**
     * Update the specified subscriber.
     */
    public function update(Request $request, Subscriber $subscriber): JsonResponse
    {
        if ($subscriber->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'email' => 'sometimes|required|email|unique:subscribers,email,' . $subscriber->id . ',id,user_id,' . $request->user()->id,
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'status' => 'sometimes|in:active,unsubscribed,bounced',
            'tags' => 'nullable|array',
            'custom_fields' => 'nullable|array',
        ]);

        $subscriber->update($request->only([
            'email', 'first_name', 'last_name', 'status', 'tags', 'custom_fields'
        ]));

        return response()->json([
            'success' => true,
            'data' => $subscriber,
            'message' => 'Subscriber updated successfully'
        ]);
    }

    /**
     * Remove the specified subscriber.
     */
    public function destroy(Request $request, Subscriber $subscriber): JsonResponse
    {
        if ($subscriber->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $subscriber->delete();

        return response()->json([
            'success' => true,
            'message' => 'Subscriber deleted successfully'
        ]);
    }

    /**
     * Import subscribers from CSV.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
            'mapping' => 'required|array',
        ]);

        // This is a simplified version - in production, use a queue job
        $file = $request->file('file');
        $mapping = $request->mapping;
        
        $csv = array_map('str_getcsv', file($file->path()));
        $header = array_shift($csv);
        
        $imported = 0;
        $errors = [];

        foreach ($csv as $index => $row) {
            $data = array_combine($header, $row);
            
            $subscriberData = [
                'user_id' => $request->user()->id,
                'email' => $data[$mapping['email']] ?? null,
                'first_name' => $data[$mapping['first_name']] ?? null,
                'last_name' => $data[$mapping['last_name']] ?? null,
                'status' => 'active',
                'subscribed_at' => now(),
            ];

            $validator = Validator::make($subscriberData, [
                'email' => 'required|email|unique:subscribers,email,NULL,id,user_id,' . $request->user()->id,
            ]);

            if ($validator->fails()) {
                $errors[] = "Row " . ($index + 2) . ": " . implode(', ', $validator->errors()->all());
                continue;
            }

            Subscriber::create($subscriberData);
            $imported++;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'imported' => $imported,
                'errors' => $errors,
            ],
            'message' => "Successfully imported {$imported} subscribers"
        ]);
    }

    /**
     * Unsubscribe a subscriber.
     */
    public function unsubscribe(Request $request, Subscriber $subscriber): JsonResponse
    {
        if ($subscriber->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $subscriber->unsubscribe();

        return response()->json([
            'success' => true,
            'message' => 'Subscriber unsubscribed successfully'
        ]);
    }
}

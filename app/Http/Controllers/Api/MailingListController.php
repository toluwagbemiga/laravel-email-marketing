<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MailingList;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MailingListController extends Controller
{
    /**
     * Display a listing of mailing lists.
     */
    public function index(Request $request): JsonResponse
    {
        $lists = $request->user()
            ->mailingLists()
            ->withCount('subscribers')
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $lists->items(),
            'pagination' => [
                'current_page' => $lists->currentPage(),
                'last_page' => $lists->lastPage(),
                'per_page' => $lists->perPage(),
                'total' => $lists->total(),
            ]
        ]);
    }

    /**
     * Store a newly created mailing list.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $mailingList = $request->user()->mailingLists()->create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json([
            'success' => true,
            'data' => $mailingList,
            'message' => 'Mailing list created successfully'
        ], 201);
    }

    /**
     * Display the specified mailing list.
     */
    public function show(Request $request, MailingList $mailingList): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $mailingList->load('subscribers')
        ]);
    }

    /**
     * Update the specified mailing list.
     */
    public function update(Request $request, MailingList $mailingList): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $mailingList->update($request->only(['name', 'description']));

        return response()->json([
            'success' => true,
            'data' => $mailingList,
            'message' => 'Mailing list updated successfully'
        ]);
    }

    /**
     * Remove the specified mailing list.
     */
    public function destroy(Request $request, MailingList $mailingList): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $mailingList->delete();

        return response()->json([
            'success' => true,
            'message' => 'Mailing list deleted successfully'
        ]);
    }

    /**
     * Add subscribers to mailing list.
     */
    public function addSubscribers(Request $request, MailingList $mailingList): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'subscriber_ids' => 'required|array',
            'subscriber_ids.*' => 'exists:subscribers,id',
        ]);

        $added = 0;
        foreach ($request->subscriber_ids as $subscriberId) {
            $subscriber = Subscriber::find($subscriberId);
            
            // Verify subscriber belongs to user
            if ($subscriber && $subscriber->user_id === $request->user()->id) {
                $mailingList->addSubscriber($subscriber);
                $added++;
            }
        }

        return response()->json([
            'success' => true,
            'data' => ['added' => $added],
            'message' => "Added {$added} subscribers to mailing list"
        ]);
    }

    /**
     * Remove subscriber from mailing list.
     */
    public function removeSubscriber(Request $request, MailingList $mailingList, Subscriber $subscriber): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id || $subscriber->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $mailingList->removeSubscriber($subscriber);

        return response()->json([
            'success' => true,
            'message' => 'Subscriber removed from mailing list'
        ]);
    }

    /**
     * Get mailing list subscribers.
     */
    public function subscribers(Request $request, MailingList $mailingList): JsonResponse
    {
        if ($mailingList->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $subscribers = $mailingList->subscribers()
            ->active()
            ->paginate(15);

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
}

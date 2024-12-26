<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CampaignController extends Controller
{
    /**
     * Display a listing of campaigns.
     */
    public function index(Request $request): JsonResponse
    {
        $campaigns = $request->user()
            ->campaigns()
            ->with('template')
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $campaigns->items(),
            'pagination' => [
                'current_page' => $campaigns->currentPage(),
                'last_page' => $campaigns->lastPage(),
                'per_page' => $campaigns->perPage(),
                'total' => $campaigns->total(),
            ]
        ]);
    }

    /**
     * Store a newly created campaign.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'template_id' => 'nullable|exists:templates,id',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        $campaign = $request->user()->campaigns()->create([
            'name' => $request->name,
            'subject' => $request->subject,
            'content' => $request->content,
            'template_id' => $request->template_id,
            'status' => $request->scheduled_at ? 'scheduled' : 'draft',
            'scheduled_at' => $request->scheduled_at,
        ]);

        return response()->json([
            'success' => true,
            'data' => $campaign->load('template'),
            'message' => 'Campaign created successfully'
        ], 201);
    }

    /**
     * Display the specified campaign.
     */
    public function show(Request $request, Campaign $campaign): JsonResponse
    {
        // Check if user owns the campaign
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $campaign->load(['template', 'campaignSends'])
        ]);
    }

    /**
     * Update the specified campaign.
     */
    public function update(Request $request, Campaign $campaign): JsonResponse
    {
        // Check if user owns the campaign
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'subject' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'template_id' => 'nullable|exists:templates,id',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        // Only allow updates if campaign is not sent
        if ($campaign->status === 'sent') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update a sent campaign'
            ], 422);
        }

        $campaign->update($request->only([
            'name', 'subject', 'content', 'template_id', 'scheduled_at'
        ]));

        return response()->json([
            'success' => true,
            'data' => $campaign->load('template'),
            'message' => 'Campaign updated successfully'
        ]);
    }

    /**
     * Remove the specified campaign.
     */
    public function destroy(Request $request, Campaign $campaign): JsonResponse
    {
        // Check if user owns the campaign
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Only allow deletion if campaign is not sent
        if ($campaign->status === 'sent') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a sent campaign'
            ], 422);
        }

        $campaign->delete();

        return response()->json([
            'success' => true,
            'message' => 'Campaign deleted successfully'
        ]);
    }

    /**
     * Get campaign statistics.
     */
    public function stats(Request $request, Campaign $campaign): JsonResponse
    {
        // Check if user owns the campaign
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'status' => $campaign->status,
                'total_recipients' => $campaign->total_recipients,
                'total_sent' => $campaign->total_sent,
                'total_delivered' => $campaign->total_delivered,
                'total_opened' => $campaign->total_opened,
                'total_clicked' => $campaign->total_clicked,
                'total_bounced' => $campaign->total_bounced,
                'total_unsubscribed' => $campaign->total_unsubscribed,
                'open_rate' => $campaign->open_rate,
                'click_rate' => $campaign->click_rate,
                'bounce_rate' => $campaign->bounce_rate,
                'sent_at' => $campaign->sent_at,
                'created_at' => $campaign->created_at,
            ]
        ]);
    }

    /**
     * Send the specified campaign.
     */
    public function send(Request $request, Campaign $campaign): JsonResponse
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($campaign->status !== 'draft') {
            return response()->json([
                'success' => false, 
                'message' => 'Only draft campaigns can be sent'
            ], 400);
        }

        // Validate campaign has content
        if (empty($campaign->subject) || empty($campaign->content)) {
            return response()->json([
                'success' => false, 
                'message' => 'Campaign must have subject and content'
            ], 400);
        }

        // Check if user has active subscribers
        $subscriberCount = $request->user()->subscribers()->where('status', 'active')->count();
        if ($subscriberCount === 0) {
            return response()->json([
                'success' => false, 
                'message' => 'No active subscribers found'
            ], 400);
        }

        // Dispatch the send campaign job
        \App\Jobs\SendCampaignJob::dispatch($campaign);

        // Update campaign status to scheduled
        $campaign->update([
            'status' => 'scheduled',
            'scheduled_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $campaign->fresh(),
            'message' => 'Campaign queued for sending'
        ]);
    }
}

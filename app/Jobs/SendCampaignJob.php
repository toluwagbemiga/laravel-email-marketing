<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignSend;
use App\Services\EmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendCampaignJob implements ShouldQueue
{
    use Queueable;

    public $campaign;
    public $tries = 3;
    public $timeout = 300; // 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct(Campaign $campaign)
    {
        $this->campaign = $campaign;
    }

    /**
     * Execute the job.
     */
    public function handle(EmailService $emailService): void
    {
        Log::info('Starting campaign send', ['campaign_id' => $this->campaign->id]);

        try {
            // Update campaign status
            $this->campaign->update([
                'status' => 'sending',
                'sent_at' => now(),
            ]);

            // Get all active subscribers for this user
            $subscribers = $this->campaign->user->subscribers()
                ->where('status', 'active')
                ->get();

            $totalSent = 0;
            $totalFailed = 0;

            foreach ($subscribers as $subscriber) {
                try {
                    // Check if already sent to this subscriber
                    $existingSend = CampaignSend::where('campaign_id', $this->campaign->id)
                        ->where('subscriber_id', $subscriber->id)
                        ->first();

                    if ($existingSend) {
                        continue; // Skip if already sent
                    }

                    // Prepare recipient data
                    $recipientData = [
                        'email' => $subscriber->email,
                        'first_name' => $subscriber->first_name,
                        'last_name' => $subscriber->last_name,
                        'custom_fields' => $subscriber->custom_fields ?? [],
                    ];

                    // Send email
                    $success = $emailService->sendEmail(
                        $subscriber->email,
                        $subscriber->first_name . ' ' . $subscriber->last_name,
                        $this->campaign->subject,
                        $this->campaign->content
                    );

                    // Record the send attempt
                    CampaignSend::create([
                        'campaign_id' => $this->campaign->id,
                        'subscriber_id' => $subscriber->id,
                        'status' => $success ? 'sent' : 'failed',
                        'sent_at' => $success ? now() : null,
                        'error_message' => $success ? null : 'Failed to send email',
                    ]);

                    if ($success) {
                        $totalSent++;
                    } else {
                        $totalFailed++;
                    }

                    // Add small delay to avoid overwhelming the email service
                    usleep(100000); // 0.1 second

                } catch (\Exception $e) {
                    Log::error('Failed to send email to subscriber', [
                        'campaign_id' => $this->campaign->id,
                        'subscriber_id' => $subscriber->id,
                        'error' => $e->getMessage()
                    ]);

                    // Record failed send
                    CampaignSend::create([
                        'campaign_id' => $this->campaign->id,
                        'subscriber_id' => $subscriber->id,
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                    ]);

                    $totalFailed++;
                }
            }

            // Update campaign with final status
            $this->campaign->update([
                'status' => 'sent',
                'recipient_count' => $totalSent + $totalFailed,
            ]);

            Log::info('Campaign send completed', [
                'campaign_id' => $this->campaign->id,
                'total_sent' => $totalSent,
                'total_failed' => $totalFailed
            ]);

        } catch (\Exception $e) {
            Log::error('Campaign send job failed', [
                'campaign_id' => $this->campaign->id,
                'error' => $e->getMessage()
            ]);

            // Update campaign status to failed
            $this->campaign->update([
                'status' => 'failed',
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Campaign send job failed permanently', [
            'campaign_id' => $this->campaign->id,
            'error' => $exception->getMessage()
        ]);

        // Update campaign status to failed
        $this->campaign->update([
            'status' => 'failed',
        ]);
    }
}
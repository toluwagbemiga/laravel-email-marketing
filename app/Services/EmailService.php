<?php

namespace App\Services;

use SendGrid;
use SendGrid\Mail\Mail;
use Illuminate\Support\Facades\Log;

class EmailService
{
    private $sendgrid;

    public function __construct()
    {
        $this->sendgrid = new SendGrid(config('services.sendgrid.api_key'));
    }

    /**
     * Send email using SendGrid
     */
    public function sendEmail(string $to, string $toName, string $subject, string $content, string $fromEmail = null, string $fromName = null): bool
    {
        try {
            $email = new Mail();
            
            // Set from address
            $email->setFrom(
                $fromEmail ?? config('mail.from.address'),
                $fromName ?? config('mail.from.name')
            );
            
            // Set to address
            $email->addTo($to, $toName);
            
            // Set subject and content
            $email->setSubject($subject);
            $email->addContent("text/html", $content);

            // Send email
            $response = $this->sendgrid->send($email);
            
            if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
                Log::info('Email sent successfully', [
                    'to' => $to,
                    'subject' => $subject,
                    'status_code' => $response->statusCode()
                ]);
                return true;
            } else {
                Log::error('Failed to send email', [
                    'to' => $to,
                    'subject' => $subject,
                    'status_code' => $response->statusCode(),
                    'body' => $response->body()
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Email sending exception', [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send bulk emails
     */
    public function sendBulkEmails(array $recipients, string $subject, string $content, string $fromEmail = null, string $fromName = null): array
    {
        $results = [];
        
        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $name = $recipient['name'] ?? '';
            
            // Replace placeholders in content
            $personalizedContent = $this->personalizeContent($content, $recipient);
            
            $success = $this->sendEmail($email, $name, $subject, $personalizedContent, $fromEmail, $fromName);
            
            $results[] = [
                'email' => $email,
                'success' => $success
            ];
            
            // Add small delay to avoid rate limiting
            usleep(100000); // 0.1 second
        }
        
        return $results;
    }

    /**
     * Personalize email content with recipient data
     */
    private function personalizeContent(string $content, array $recipient): string
    {
        $placeholders = [
            '{{first_name}}' => $recipient['first_name'] ?? '',
            '{{last_name}}' => $recipient['last_name'] ?? '',
            '{{email}}' => $recipient['email'] ?? '',
            '{{full_name}}' => trim(($recipient['first_name'] ?? '') . ' ' . ($recipient['last_name'] ?? '')),
        ];

        // Add custom fields
        if (isset($recipient['custom_fields']) && is_array($recipient['custom_fields'])) {
            foreach ($recipient['custom_fields'] as $key => $value) {
                $placeholders["{{custom_{$key}}}"] = $value;
            }
        }

        return str_replace(array_keys($placeholders), array_values($placeholders), $content);
    }

    /**
     * Validate email template
     */
    public function validateTemplate(string $content): array
    {
        $errors = [];
        
        // Check for required HTML structure
        if (!str_contains($content, '<html>') && !str_contains($content, '<body>')) {
            $errors[] = 'Template should contain proper HTML structure';
        }
        
        // Check for unsubscribe link
        if (!str_contains($content, 'unsubscribe')) {
            $errors[] = 'Template should contain an unsubscribe link';
        }
        
        return $errors;
    }

    /**
     * Get email delivery statistics
     */
    public function getDeliveryStats(string $campaignId): array
    {
        // This would typically integrate with SendGrid's Event Webhook
        // For now, return mock data
        return [
            'delivered' => 0,
            'opened' => 0,
            'clicked' => 0,
            'bounced' => 0,
            'spam_reports' => 0,
            'unsubscribes' => 0,
        ];
    }
}
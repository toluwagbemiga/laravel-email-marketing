<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'subject',
        'content',
        'template_id',
        'status',
        'scheduled_at',
        'sent_at',
        'total_recipients',
        'total_sent',
        'total_delivered',
        'total_opened',
        'total_clicked',
        'total_bounced',
        'total_unsubscribed',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    /**
     * Get the user that owns the campaign.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the template for the campaign.
     */
    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    /**
     * Get the campaign sends for the campaign.
     */
    public function campaignSends()
    {
        return $this->hasMany(CampaignSend::class);
    }

    /**
     * Calculate open rate percentage.
     */
    public function getOpenRateAttribute()
    {
        if ($this->total_delivered == 0) return 0;
        return round(($this->total_opened / $this->total_delivered) * 100, 2);
    }

    /**
     * Calculate click rate percentage.
     */
    public function getClickRateAttribute()
    {
        if ($this->total_delivered == 0) return 0;
        return round(($this->total_clicked / $this->total_delivered) * 100, 2);
    }

    /**
     * Calculate bounce rate percentage.
     */
    public function getBounceRateAttribute()
    {
        if ($this->total_sent == 0) return 0;
        return round(($this->total_bounced / $this->total_sent) * 100, 2);
    }

    /**
     * Check if campaign can be sent.
     */
    public function canBeSent()
    {
        return in_array($this->status, ['draft', 'scheduled']);
    }

    /**
     * Check if campaign is completed.
     */
    public function isCompleted()
    {
        return $this->status === 'sent';
    }
}

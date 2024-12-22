<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'first_name',
        'last_name',
        'status',
        'subscribed_at',
        'unsubscribed_at',
        'tags',
        'custom_fields',
    ];

    protected $casts = [
        'subscribed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
        'tags' => 'array',
        'custom_fields' => 'array',
    ];

    /**
     * Get the user that owns the subscriber.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the mailing lists that the subscriber belongs to.
     */
    public function mailingLists()
    {
        return $this->belongsToMany(MailingList::class, 'mailing_list_subscriber')
                    ->withPivot('added_at');
    }

    /**
     * Get the campaign sends for the subscriber.
     */
    public function campaignSends()
    {
        return $this->hasMany(CampaignSend::class);
    }

    /**
     * Get the subscriber's full name.
     */
    public function getFullNameAttribute()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Check if subscriber is active.
     */
    public function isActive()
    {
        return $this->status === 'active';
    }

    /**
     * Check if subscriber is unsubscribed.
     */
    public function isUnsubscribed()
    {
        return $this->status === 'unsubscribed';
    }

    /**
     * Unsubscribe the subscriber.
     */
    public function unsubscribe()
    {
        $this->update([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
        ]);
    }

    /**
     * Scope to get only active subscribers.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}

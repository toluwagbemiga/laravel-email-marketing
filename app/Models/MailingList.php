<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailingList extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'subscriber_count',
    ];

    /**
     * Get the user that owns the mailing list.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscribers in the mailing list.
     */
    public function subscribers()
    {
        return $this->belongsToMany(Subscriber::class, 'mailing_list_subscriber')
                    ->withPivot('added_at');
    }

    /**
     * Add a subscriber to the mailing list.
     */
    public function addSubscriber(Subscriber $subscriber)
    {
        if (!$this->subscribers()->where('subscriber_id', $subscriber->id)->exists()) {
            $this->subscribers()->attach($subscriber->id, ['added_at' => now()]);
            $this->increment('subscriber_count');
        }
    }

    /**
     * Remove a subscriber from the mailing list.
     */
    public function removeSubscriber(Subscriber $subscriber)
    {
        if ($this->subscribers()->where('subscriber_id', $subscriber->id)->exists()) {
            $this->subscribers()->detach($subscriber->id);
            $this->decrement('subscriber_count');
        }
    }

    /**
     * Update subscriber count.
     */
    public function updateSubscriberCount()
    {
        $this->update([
            'subscriber_count' => $this->subscribers()->count()
        ]);
    }
}

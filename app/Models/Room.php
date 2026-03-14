<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

class Room extends Model
{
    use HasFactory, RefreshDatabase;

    protected $table = 'rooms';
    protected $guarded = [];

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('role', 'last_read_message_id')->withTimestamps();
    }

    public function owner()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->wherePivot('role', 'owner');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function unreadMessagesCount(): int
    {
        $lastReadId = $this->users()
            ->where('user_id', auth()->id())
            ->first()
            ?->pivot->last_read_message_id ?? 0;
    
        return $this->messages()
            ->where('id', '>', $lastReadId)
            ->count();
    }

    public function lastMessage() 
    {
        return $this->hasOne(Message::class)->latest();
    }
}
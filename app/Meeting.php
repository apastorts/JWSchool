<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory;

    protected $table = 'meetings';

    protected $with = ['talks'];

    public function openPray(){
        return $this->belongsTo(User::class, 'open');
    }

    public function closePray(){
        return $this->belongsTo(User::class, 'close');
    }

    public function talks()
    {
      return $this->hasMany(Talk::class)->orderBy('id');
    }

    public function createdBy()
    {
      return $this->belongsTo(User::class);
    }

    /**
     * Keeps the meetings that match: person (id), state (missing or complete),
     * and from / to, two dates. The week of each date is included whole.
     */
    public function scopeFilter($query, array $filters)
    {
        if ($person = $filters['person'] ?? null) {
            $query->where(function ($query) use ($person) {
                $query->where('open', $person)->orWhere('close', $person)
                    ->orWhereHas('talks', function ($query) use ($person) {
                        $query->where(function ($query) use ($person) {
                            $query->where('user_id', $person)->orWhere('partner_id', $person);
                        });
                    });
            });
        }

        if ($state = $filters['state'] ?? null) {
            $missing = function ($query) {
                $query->whereNull('open')->orWhereNull('close')
                    ->orWhereHas('talks', function ($query) {
                        $query->whereNull('user_id');
                    });
            };
            $state === 'missing' ? $query->where($missing) : $query->whereNot($missing);
        }

        if ($from = $filters['from'] ?? null) {
            $query->whereDate('date', '>=', MeetingService::monday($from));
        }

        if ($to = $filters['to'] ?? null) {
            $query->whereDate('date', '<=', $to);
        }
    }
}

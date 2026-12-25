<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Talk extends Model
{
    use HasFactory;

    protected $table = 'talks';

    public function user(){
      return $this->belongsTo('App\User');
    }

    public function meeting(){
      return $this->belongsTo('App\Meeting');
    }

    public function partner(){
      return $this->belongsTo('App\User', 'partner_id');
    }
}

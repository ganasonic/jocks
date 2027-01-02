<?php

namespace App;

use App\Concerns\OrdersByMemberType;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use OrdersByMemberType;

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

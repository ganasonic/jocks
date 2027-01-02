<?php

namespace App\Concerns;

use App\User;
use Illuminate\Database\Eloquent\Builder;

trait OrdersByMemberType
{
    public function scopeOrderByMemberType(Builder $query): Builder
    {
        return $query->orderByRaw(
            'CASE users.member_type WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END',
            [User::MEMBER_STAFF, User::MEMBER_TEMP, User::MEMBER_PLAYER, User::MEMBER_GUARDIAN]
        );
    }
}

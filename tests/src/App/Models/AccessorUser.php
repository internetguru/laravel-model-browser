<?php

namespace App\Models;

/** A user with an accessor named like a formatted value, which the table must not take for one. */
class AccessorUser extends User
{
    protected $table = 'users';

    public function getNameFormattedAttribute(): string
    {
        return '<b>' . $this->name . '</b>';
    }
}

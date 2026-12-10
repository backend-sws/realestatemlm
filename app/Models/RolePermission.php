<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'role',
    'permission_key',
    'allowed',
    'updated_by',
])]
class RolePermission extends Model
{
    protected function casts(): array
    {
        return [
            'allowed' => 'boolean',
        ];
    }
}

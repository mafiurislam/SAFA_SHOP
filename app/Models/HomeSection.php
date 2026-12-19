<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    protected $fillable = [
        'key',
        'title',
        'subtitle',
        'section_type',
        'category_ids',
        'show_all_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

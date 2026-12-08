<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotRule extends Model
{
    protected $fillable = ['name', 'keywords', 'template', 'priority'];

    protected function casts(): array
    {
        return ['keywords' => 'array'];
    }
}

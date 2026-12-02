<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'location', 'danger_level', 'credibility_score'])]
class Cryptid extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'danger_level' => 'integer',
            'credibility_score' => 'integer',
        ];
    }
}

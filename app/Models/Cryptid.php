<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'location', 'image_path', 'danger_level', 'credibility_score'])]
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

    public function imageUrl(): ?string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : null;
    }
}

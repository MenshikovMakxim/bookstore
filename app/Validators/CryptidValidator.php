<?php

namespace App\Validators;

use App\Models\Cryptid;
use Illuminate\Support\Facades\Validator;

class CryptidValidator
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, location: string, danger_level: int}
     */
    public function validate(array $data, ?Cryptid $ignore = null): array
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'danger_level' => ['required', 'integer', 'between:1,10'],
        ]);

        $validator->after(function ($validator) use ($data, $ignore): void {
            if ($validator->errors()->hasAny(['name', 'location'])) {
                return;
            }

            $query = Cryptid::query();

            if ($ignore !== null) {
                $query->whereKeyNot($ignore->getKey());
            }

            $duplicate = $query
                ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $data['name']))])
                ->whereRaw('lower(location) = ?', [mb_strtolower(trim((string) $data['location']))])
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('name', __('ui.cryptids.duplicate'));
            }
        });

        return $validator->validate();
    }
}

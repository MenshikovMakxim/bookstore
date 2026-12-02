<?php

namespace App\Services;

use App\Models\Cryptid;
use App\Validators\CryptidValidator;
use Illuminate\Database\Eloquent\Collection;

class CryptidService
{
    public function __construct(private readonly CryptidValidator $validator) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Cryptid
    {
        $validated = $this->validator->validate($data);

        $validated['credibility_score'] = $this->credibilityScore($validated);

        return Cryptid::create($validated);
    }

    /**
     * @return Collection<int, Cryptid>
     */
    public function recent(int $limit = 10): Collection
    {
        return Cryptid::query()->latest('id')->limit($limit)->get();
    }

    /**
     * The more dangerous a creature is, the less credible the report: a detailed
     * name and location add a little weight back to the score.
     *
     * @param  array{name: string, location: string, danger_level: int}  $data
     */
    private function credibilityScore(array $data): int
    {
        $score = 100
            - ($data['danger_level'] * 7)
            + mb_strlen($data['name'])
            + mb_strlen($data['location']);

        return max(1, min(100, $score));
    }
}

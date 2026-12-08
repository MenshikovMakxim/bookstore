<?php

namespace App\Services;

use App\Models\Cryptid;
use App\Validators\CryptidValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CryptidService
{
    public function __construct(private readonly CryptidValidator $validator) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Cryptid
    {
        $image = $this->extractImage($data);
        $validated = $this->validator->validate($data);

        if ($image instanceof UploadedFile) {
            $validated['image_path'] = $image->store('cryptids', 'public');
        }

        $validated['credibility_score'] = $this->credibilityScore($validated);

        return Cryptid::create($validated);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Cryptid $cryptid, array $data): Cryptid
    {
        $image = $this->extractImage($data);
        $validated = $this->validator->validate($data, $cryptid);
        $oldImage = $cryptid->image_path;

        if ($image instanceof UploadedFile) {
            $validated['image_path'] = $image->store('cryptids', 'public');
        }

        $validated['credibility_score'] = $this->credibilityScore($validated);

        $cryptid->update($validated);

        if ($image instanceof UploadedFile && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return $cryptid;
    }

    public function delete(Cryptid $cryptid): void
    {
        if ($cryptid->image_path) {
            Storage::disk('public')->delete($cryptid->image_path);
        }

        $cryptid->delete();
    }

    /**
     * @return Collection<int, Cryptid>
     */
    public function recent(int $limit = 10): Collection
    {
        return Cryptid::query()->latest('id')->limit($limit)->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function extractImage(array &$data): ?UploadedFile
    {
        $image = $data['image'] ?? null;
        unset($data['image']);

        return $image instanceof UploadedFile ? $image : null;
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

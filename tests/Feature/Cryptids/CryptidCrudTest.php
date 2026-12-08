<?php

use App\Models\Cryptid;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function makeCryptid(array $attributes = []): Cryptid
{
    return Cryptid::create([
        'name' => 'Бігфут',
        'location' => 'Ліси Північної Америки',
        'danger_level' => 6,
        'credibility_score' => 50,
        ...$attributes,
    ]);
}

test('cryptid can be created and credibility is calculated', function () {
    $this->post(route('cryptids.store'), [
        'name' => 'Бігфут',
        'location' => 'Ліси',
        'danger_level' => 6,
    ])
        ->assertRedirect(route('cryptids.index'))
        ->assertSessionHas('status', __('ui.cryptids.flash.created'));

    $cryptid = Cryptid::firstOrFail();

    expect($cryptid->name)->toBe('Бігфут')
        ->and($cryptid->location)->toBe('Ліси')
        ->and($cryptid->danger_level)->toBe(6)
        ->and($cryptid->credibility_score)->toBe(68);
});

test('cryptid image can be uploaded on create', function () {
    Storage::fake('public');

    $this->post(route('cryptids.store'), [
        'name' => 'Бігфут',
        'location' => 'Ліси',
        'danger_level' => 6,
        'image' => UploadedFile::fake()->image('bigfoot.jpg'),
    ])->assertRedirect(route('cryptids.index'));

    $cryptid = Cryptid::firstOrFail();

    expect($cryptid->image_path)->toStartWith('cryptids/');
    Storage::disk('public')->assertExists($cryptid->image_path);
});

test('cryptid edit page renders the record', function () {
    $cryptid = makeCryptid();

    $this->get(route('cryptids.edit', $cryptid))
        ->assertOk()
        ->assertSee($cryptid->name)
        ->assertSee($cryptid->location);
});

test('cryptid can be updated and credibility is recalculated', function () {
    $cryptid = makeCryptid();

    $this->put(route('cryptids.update', $cryptid), [
        'name' => 'Бігфут',
        'location' => 'Ліси Північної Америки',
        'danger_level' => 6,
    ])
        ->assertRedirect(route('cryptids.index'))
        ->assertSessionHas('status', __('ui.cryptids.flash.updated'));

    expect($cryptid->refresh()->credibility_score)->toBe(86);
});

test('new image replaces the old file on update', function () {
    Storage::fake('public');
    Storage::disk('public')->put('cryptids/old.jpg', 'old');
    $cryptid = makeCryptid(['image_path' => 'cryptids/old.jpg']);

    $this->put(route('cryptids.update', $cryptid), [
        'name' => $cryptid->name,
        'location' => $cryptid->location,
        'danger_level' => $cryptid->danger_level,
        'image' => UploadedFile::fake()->image('new.png'),
    ])->assertRedirect(route('cryptids.index'));

    $cryptid->refresh();

    expect($cryptid->image_path)->not->toBe('cryptids/old.jpg');
    Storage::disk('public')->assertMissing('cryptids/old.jpg');
    Storage::disk('public')->assertExists($cryptid->image_path);
});

test('cryptid can be deleted with its image file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('cryptids/gone.jpg', 'image');
    $cryptid = makeCryptid(['image_path' => 'cryptids/gone.jpg']);

    $this->delete(route('cryptids.destroy', $cryptid))
        ->assertRedirect(route('cryptids.index'))
        ->assertSessionHas('status', __('ui.cryptids.flash.deleted'));

    Storage::disk('public')->assertMissing('cryptids/gone.jpg');
    expect(Cryptid::find($cryptid->id))->toBeNull();
});

test('duplicate name in the same location is rejected', function () {
    makeCryptid();

    $this->post(route('cryptids.store'), [
        'name' => 'Бігфут',
        'location' => 'Ліси Північної Америки',
        'danger_level' => 4,
    ])->assertSessionHasErrors(['name' => __('ui.cryptids.duplicate')]);

    expect(Cryptid::count())->toBe(1);
});

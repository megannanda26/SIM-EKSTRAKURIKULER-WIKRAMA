<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminImageReplacementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_replacing_extracurricular_image_deletes_old_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $ekskul = Extracurricular::create([
            'name' => 'Basket',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'schedule' => 'Senin, 15:30 - 17:00',
            'image' => UploadedFile::fake()->image('lama.jpg')->store('extracurriculars', 'public'),
        ]);
        $oldPath = $ekskul->image;
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($admin)->put(route('admin.extracurriculars.update', $ekskul), [
            'name' => 'Basket',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'schedule' => 'Senin, 15:30 - 17:00',
            'image' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('admin.extracurriculars.index'));

        $newPath = $ekskul->fresh()->image;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_remove_image_checkbox_deletes_extracurricular_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $ekskul = Extracurricular::create([
            'name' => 'Futsal',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'schedule' => 'Selasa, 15:30 - 17:00',
            'image' => UploadedFile::fake()->image('lama.jpg')->store('extracurriculars', 'public'),
        ]);
        $oldPath = $ekskul->image;

        $this->actingAs($admin)->put(route('admin.extracurriculars.update', $ekskul), [
            'name' => 'Futsal',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'schedule' => 'Selasa, 15:30 - 17:00',
            'remove_image' => 1,
        ])->assertRedirect();

        $this->assertNull($ekskul->fresh()->image);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_replacing_achievement_image_deletes_old_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $ekskul = Extracurricular::create([
            'name' => 'Basket',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'schedule' => 'Senin, 15:30 - 17:00',
        ]);
        $achievement = Achievement::create([
            'extracurricular_id' => $ekskul->id,
            'event_name' => 'Lomba Kota',
            'level' => 'Kota/Kabupaten',
            'rank' => 'Juara 1',
            'achieved_date' => '2026-10-01',
            'image' => UploadedFile::fake()->image('lama.jpg')->store('achievements', 'public'),
        ]);
        $oldPath = $achievement->image;

        $this->actingAs($admin)->put(route('admin.achievements.update', $achievement), [
            'extracurricular_id' => $ekskul->id,
            'event_name' => 'Lomba Kota',
            'level' => 'Kota/Kabupaten',
            'rank' => 'Juara 1',
            'achieved_date' => '2026-10-01',
            'image' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('admin.achievements.index'));

        $newPath = $achievement->fresh()->image;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }
}

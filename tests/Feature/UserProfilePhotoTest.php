<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UserProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    protected array $createdPhotos = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(TestUsersSeeder::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdPhotos as $path) {
            if ($path && file_exists(public_path($path))) {
                @unlink(public_path($path));
            }
        }

        parent::tearDown();
    }

    private function owner(): User
    {
        return User::where('email', 'owner@example.test')->firstOrFail();
    }

    public function test_admin_can_create_user_with_profile_photo(): void
    {
        $response = $this->actingAs($this->owner())->post(route('admin.users.store'), [
            'name' => 'Photo User',
            'email' => 'photo@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['LOA'],
            'profile_photo' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'photo@example.test')->firstOrFail();
        $this->assertNotNull($user->profile_photo_path);
        $this->assertFileExists(public_path($user->profile_photo_path));
        $this->assertStringContainsString('uploads/profile-photos/', $user->profilePhotoUrl());
        $this->createdPhotos[] = $user->profile_photo_path;
    }

    public function test_user_without_photo_gets_default_avatar(): void
    {
        $user = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->assertNull($user->profile_photo_path);
        $this->assertStringEndsWith('images/default-avatar.png', $user->profilePhotoUrl());
    }

    public function test_admin_updating_photo_replaces_old_file(): void
    {
        $user = User::where('email', 'agent1@example.test')->firstOrFail();
        $oldPath = User::storeProfilePhoto(UploadedFile::fake()->image('old.jpg'));
        $user->update(['profile_photo_path' => $oldPath]);
        $this->assertFileExists(public_path($oldPath));

        $response = $this->actingAs($this->owner())->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'status' => 'active',
            'roles' => ['LOA'],
            'profile_photo' => UploadedFile::fake()->image('new.png'),
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertFileDoesNotExist(public_path($oldPath));

        $user->refresh();
        $this->assertNotSame($oldPath, $user->profile_photo_path);
        $this->assertFileExists(public_path($user->profile_photo_path));
        $this->createdPhotos[] = $user->profile_photo_path;
    }

    public function test_non_image_profile_photo_is_rejected(): void
    {
        $response = $this->actingAs($this->owner())->post(route('admin.users.store'), [
            'name' => 'Bad Photo',
            'email' => 'badphoto@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'roles' => ['LOA'],
            'profile_photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('profile_photo');
        $this->assertNull(User::where('email', 'badphoto@example.test')->first());
    }

    public function test_user_can_view_and_update_own_profile_photo(): void
    {
        $agent = User::where('email', 'agent1@example.test')->firstOrFail();

        $this->actingAs($agent)->get(route('profile.edit'))->assertOk();

        $response = $this->actingAs($agent)->put(route('profile.update'), [
            'name' => 'Agent One Updated',
            'profile_photo' => UploadedFile::fake()->image('me.jpg'),
        ]);

        $response->assertRedirect(route('profile.edit'));
        $agent->refresh();
        $this->assertSame('Agent One Updated', $agent->name);
        $this->assertNotNull($agent->profile_photo_path);
        $this->assertFileExists(public_path($agent->profile_photo_path));
        $this->createdPhotos[] = $agent->profile_photo_path;
    }

    public function test_navbar_shows_default_avatar_when_no_photo(): void
    {
        $response = $this->actingAs($this->owner())->get(route('dashboard.owner'));

        $response->assertOk();
        $response->assertSee('images/default-avatar.png');
    }
}

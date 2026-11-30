<?php

namespace Tests\Feature\Admin;

use App\Models\Branch;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class StoreAdminUserTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Position $position;

    private int $userSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'branch_code' => 'TEST-BRANCH',
            'branch_name' => 'TEST BRANCH',
            'branch' => 'Test Company, Inc.',
            'acronym' => 'TEST',
        ]);

        $this->position = Position::query()->create([
            'label' => 'Test Position',
            'value' => 'Test Position',
        ]);
    }

    public function test_guest_cannot_create_a_user(): void
    {
        $this->postJson('/api/admin/users', $this->validPayload())
            ->assertUnauthorized();
    }

    public function test_non_admin_cannot_create_a_user(): void
    {
        Sanctum::actingAs($this->createUser('User'));

        $this->postJson('/api/admin/users', $this->validPayload())
            ->assertForbidden();
    }

    public function test_admin_can_create_a_standard_user_without_media(): void
    {
        Sanctum::actingAs($this->createUser('Admin'));

        $response = $this->postJson('/api/admin/users', $this->validPayload());

        $response
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.role', 'User')
            ->assertJsonPath('data.branch', $this->branch->branch)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.token')
            ->assertJsonMissingPath('data.signature')
            ->assertJsonMissingPath('data.profile_picture');

        $user = User::query()
            ->where('email', 'new.user@example.test')
            ->firstOrFail();

        $this->assertSame('User', $user->role);
        $this->assertSame((string) $this->branch->id, $user->branch_code);
        $this->assertSame($this->branch->branch, $user->branch);
        $this->assertNull($user->signature);
        $this->assertNull($user->profile_picture);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_duplicate_identity_fields_are_rejected(): void
    {
        $existing = $this->createUser('User', [
            'email' => 'new.user@example.test',
            'userName' => 'new_user',
            'employee_id' => 'EMP-NEW-001',
        ]);

        Sanctum::actingAs($this->createUser('Admin'));

        $this->postJson('/api/admin/users', $this->validPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'userName',
                'employee_id',
            ]);

        $this->assertSame(1, User::query()->where('email', $existing->email)->count());
    }

    public function test_invalid_branch_and_position_are_rejected(): void
    {
        Sanctum::actingAs($this->createUser('Admin'));

        $payload = $this->validPayload([
            'branch_code' => 999999,
            'position' => 'Missing Position',
        ]);

        $this->postJson('/api/admin/users', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['branch_code', 'position']);

        $this->assertDatabaseMissing('users', [
            'email' => $payload['email'],
        ]);
    }

    public function test_client_cannot_supply_privileged_or_media_fields(): void
    {
        Sanctum::actingAs($this->createUser('Admin'));

        $payload = $this->validPayload([
            'role' => 'Admin',
            'signature' => 'private/signature.png',
            'profile_picture' => 'private/profile.png',
            'email_verified_at' => now()->toISOString(),
        ]);

        $this->postJson('/api/admin/users', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'role',
                'signature',
                'profile_picture',
                'email_verified_at',
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => $payload['email'],
        ]);
    }

    public function test_public_registration_requires_a_signature(): void
    {
        $this->postJson('/api/register', $this->publicRegistrationPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('signature');

        $this->assertDatabaseMissing('users', [
            'email' => 'public.user@example.test',
        ]);
    }

    public function test_public_registration_with_a_png_signature_succeeds(): void
    {
        Storage::fake('public');
        config(['app.storage_disk' => 'public']);

        $payload = $this->publicRegistrationPayload([
            'signature' => UploadedFile::fake()->image('signature.png'),
        ]);

        $response = $this->post('/api/register', $payload, [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', true);

        $user = User::query()
            ->where('email', 'public.user@example.test')
            ->firstOrFail();

        $this->assertNotNull($user->signature);
        Storage::disk('public')->assertExists($user->signature);
    }

    public function test_failed_public_registration_cleans_up_the_signature_and_hides_the_exception(): void
    {
        Storage::fake('public');
        config(['app.storage_disk' => 'public']);

        User::creating(static function (): void {
            throw new RuntimeException('sensitive database failure');
        });

        $payload = $this->publicRegistrationPayload([
            'signature' => UploadedFile::fake()->image('signature.png'),
        ]);

        $response = $this->post('/api/register', $payload, [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertInternalServerError()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Registration failed. Please try again.');

        $this->assertStringNotContainsString(
            'sensitive database failure',
            $response->getContent(),
        );
        $this->assertSame([], Storage::disk('public')->allFiles('signature'));
        $this->assertDatabaseMissing('users', [
            'email' => 'public.user@example.test',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'firstName' => 'New',
            'lastName' => 'User',
            'contact' => '09123456789',
            'branch_code' => $this->branch->id,
            'userName' => 'new_user',
            'employee_id' => 'EMP-NEW-001',
            'email' => 'new.user@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'position' => $this->position->value,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function publicRegistrationPayload(array $overrides = []): array
    {
        return array_merge([
            'firstName' => 'Public',
            'lastName' => 'User',
            'contact' => '09123456789',
            'branch_code' => (string) $this->branch->id,
            'userName' => 'public_user',
            'employee_id' => 'EMP-PUBLIC-001',
            'email' => 'public.user@example.test',
            'password' => 'password123',
            'position' => $this->position->value,
            'branch' => $this->branch->branch,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createUser(string $role, array $overrides = []): User
    {
        $this->userSequence++;

        return User::query()->create(array_merge([
            'firstName' => 'Existing',
            'lastName' => 'User '.$this->userSequence,
            'contact' => '09999999999',
            'branch_code' => (string) $this->branch->id,
            'branch' => $this->branch->branch,
            'userName' => 'existing_'.$this->userSequence,
            'employee_id' => 'EMP-EXISTING-'.$this->userSequence,
            'email' => 'existing'.$this->userSequence.'@example.test',
            'password' => 'password123',
            'position' => $this->position->value,
            'role' => $role,
            'signature' => null,
            'profile_picture' => null,
            'email_verified_at' => now(),
        ], $overrides));
    }
}

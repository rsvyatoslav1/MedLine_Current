<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('lastname', 'Ivanov')
            ->set('firstname', 'Ivan')
            ->set('middlename', 'Ivanovich')
            ->set('tel', '+37120000000')
            ->set('email', 'updated@example.com')
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Ivanov', $user->lastname);
        $this->assertSame('Ivan', $user->firstname);
        $this->assertSame('Ivanovich', $user->middlename);
        $this->assertSame('+37120000000', $user->tel);
        $this->assertSame('updated@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_is_updated_without_changing_other_profile_fields(): void
    {
        $user = User::factory()->create([
            'lastname' => 'Petrov',
            'firstname' => 'Petr',
            'tel' => '+37120000000',
        ]);

        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('lastname', 'Petrov')
            ->set('firstname', 'Petr')
            ->set('middlename', '')
            ->set('tel', '+37120000000')
            ->set('email', 'new@example.com')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Petrov', $user->lastname);
        $this->assertSame('Petr', $user->firstname);
        $this->assertSame('new@example.com', $user->email);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create([
            'email' => 'taken@example.com',
        ]);

        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('lastname', 'Ivanov')
            ->set('firstname', 'Ivan')
            ->set('middlename', '')
            ->set('tel', '+37120000000')
            ->set('email', 'taken@example.com')
            ->call('updateProfileInformation')
            ->assertHasErrors(['email']);
    }

    public function test_email_verification_status_is_unchanged_when_email_is_not_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('lastname', $user->lastname)
            ->set('firstname', $user->firstname)
            ->set('middlename', $user->middlename ?? '')
            ->set('tel', $user->tel)
            ->set('email', $user->email)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser');

        $response
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertFalse(auth()->check());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $response->assertHasErrors(['password']);

        $this->assertNotNull($user->fresh());
    }
}

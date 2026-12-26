<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $email): User
    {
        $user = new User();
        $user->forceFill([
            'nama' => 'Akun Uji '.$role,
            'role' => $role,
            'email' => $email,
            'password' => Hash::make('Lama12345'),
        ])->save();
        return $user;
    }

    public function test_all_three_roles_can_open_profile_and_change_own_password(): void
    {
        $this->withoutVite();
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->account($role, $role.'@example.test');
            $this->actingAs($user)->get(route('profile.index'))
                ->assertOk()->assertSee('Ganti Password')->assertSee($user->nama)
                ->assertSee(route($role.'.dashboard'));

            $this->put(route('profile.password.update'), [
                'current_password' => 'Lama12345',
                'password' => 'Baru12345',
                'password_confirmation' => 'Baru12345',
            ])->assertRedirect(route('profile.index'))->assertSessionHas('success');

            $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
            $this->assertFalse(Hash::check('Lama12345', $user->fresh()->password));
        }
    }

    public function test_invalid_password_inputs_are_rejected(): void
    {
        $user = $this->account('pasien', 'validation@example.test');
        $valid = ['current_password' => 'Lama12345', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'];
        $cases = [
            ['current_password' => 'Salah12345'],
            ['password' => 'pendek', 'password_confirmation' => 'pendek'],
            ['password' => 'Lama12345', 'password_confirmation' => 'Lama12345'],
            ['password_confirmation' => 'TidakSama123'],
            ['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)],
        ];
        $fields = ['current_password', 'password', 'password', 'password_confirmation', 'password'];
        $this->actingAs($user);
        foreach ($cases as $i => $case) {
            $this->from(route('profile.index'))->put(route('profile.password.update'), array_replace($valid, $case))
                ->assertRedirect(route('profile.index'))->assertSessionHasErrors($fields[$i]);
            $this->assertTrue(Hash::check('Lama12345', $user->fresh()->password));
        }
        $this->put(route('profile.password.update'), [])->assertSessionHasErrors(['current_password', 'password', 'password_confirmation']);
    }

    public function test_request_cannot_change_another_users_password(): void
    {
        $user = $this->account('pasien', 'owner@example.test');
        $other = $this->account('dokter', 'other@example.test');
        $this->actingAs($user)->put(route('profile.password.update'), [
            'id' => $other->id,
            'user_id' => $other->id,
            'current_password' => 'Lama12345',
            'password' => 'Baru12345',
            'password_confirmation' => 'Baru12345',
        ])->assertRedirect(route('profile.index'));
        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
        $this->assertTrue(Hash::check('Lama12345', $other->fresh()->password));
    }

    public function test_guests_cannot_access_profile_or_change_password(): void
    {
        $this->get(route('profile.index'))->assertRedirect(route('login'));
        $this->put(route('profile.password.update'), [])->assertRedirect(route('login'));
    }
}

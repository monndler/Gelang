<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_mengirim_email_verifikasi(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@example.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/email/verify');

        $this->assertAuthenticated();
        Notification::assertSentTo(User::firstOrFail(), VerifyEmail::class);
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        // Password benar pun ditolak selama terkunci
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reset_password(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('passwordbaru', $user->fresh()->password));
    }
}

<?php

namespace Tests\Feature;

use App\Mail\LoginCodeMail;
use App\Models\Skill;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * MySQL compared strings case-insensitively by default; SQLite and
 * PostgreSQL do not. These pin the places that relied on it, so they behave
 * the same on every driver (CMS-166).
 */
class CaseInsensitiveMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_addresses_are_stored_lowercase(): void
    {
        $user = User::factory()->create(['email' => '  Admin@Example.COM ']);

        $this->assertSame('admin@example.com', DB::table('users')->where('id', $user->id)->value('email'));
    }

    public function test_a_login_code_is_sent_whatever_the_case_of_the_typed_address(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'admin@example.com']);

        $this->post('/admin/login/code', ['email' => 'ADMIN@Example.com']);

        Mail::assertSent(LoginCodeMail::class);
    }

    public function test_a_mixed_case_address_written_before_normalising_still_matches(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);
        DB::table('users')->where('id', $user->id)->update(['email' => 'Admin@Example.com']);

        $this->assertTrue($user->is(User::findByEmail('admin@example.com')));
        $this->assertTrue($user->is(User::findByEmail('ADMIN@EXAMPLE.COM')));
        $this->assertNull(User::findByEmail('someone@example.com'));
    }

    public function test_the_bootstrap_command_finds_the_user_in_any_case(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('passkeys:bootstrap', ['email' => 'Admin@Example.com'])->assertExitCode(0);
    }

    public function test_adding_an_admin_with_an_existing_address_in_another_case_is_a_validation_error(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);

        $this->actingAs($admin)
            ->post('/admin/users', ['name' => 'Twin', 'email' => 'ADMIN@example.com'])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
    }

    public function test_admin_search_ignores_case(): void
    {
        $admin = User::factory()->create();
        Skill::create(['category' => 'Backend', 'name' => 'PostgreSQL']);
        Skill::create(['category' => 'Frontend', 'name' => 'Vue']);
        Testimonial::create(['quote' => 'Delivered On Time', 'author_name' => 'Jane']);

        $this->actingAs($admin)->get('/admin/skills?search=postgres')
            ->assertInertia(fn (Assert $page) => $page->has('skills', 1)->where('skills.0.name', 'PostgreSQL'));

        $this->actingAs($admin)->get('/admin/skills?search=FRONTEND')
            ->assertInertia(fn (Assert $page) => $page->has('skills', 1)->where('skills.0.name', 'Vue'));

        $this->actingAs($admin)->get('/admin/testimonials?search=on time')
            ->assertInertia(fn (Assert $page) => $page->has('testimonials.data', 1));
    }
}

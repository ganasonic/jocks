<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2026_07_26_005825_add_role_to_users_table.php');
        require_once database_path('migrations/2026_08_16_024506_add_member_type_to_users_table.php');
        (new \CreateUsersTable)->up();
        (new \AddRoleToUsersTable)->up();
        (new \AddMemberTypeToUsersTable)->up();
    }

    public function testRegistrationIsAvailableOnlyToAdministrators()
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', $this->registrationDetails())->assertNotFound();
        $this->get('/admin/users/create')->assertRedirect(route('login'));
        $this->post('/admin/users', $this->registrationDetails())->assertRedirect(route('login'));

        $this->actingAs(new User(['role' => User::ROLE_COACH]));
        $this->get('/admin/users/create')->assertForbidden();
        $this->post('/admin/users', $this->registrationDetails())->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'new_player@jocks.jp']);
    }

    public function testAdministratorCanRegisterAnAccountForLogin()
    {
        $admin = User::create([
            'name' => '管理者',
            'email' => 'admin@jocks.jp',
            'password' => Hash::make('admin-password'),
            'role' => User::ROLE_ADMIN,
        ])->fresh();
        $this->actingAs($admin);
        $this->get('/admin/users')->assertOk()->assertSee(route('admin.users.create'));
        $this->get('/admin/users/create')->assertOk()->assertSee('@jocks.jp');
        $this->post('/admin/users', $this->registrationDetails())
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'new_player@jocks.jp')->firstOrFail();
        $this->assertSame('新規選手', $user->name);
        $this->assertSame(User::ROLE_PLAYER, $user->role);
        $this->assertSame(User::MEMBER_PLAYER, $user->member_type);
        $this->assertTrue(Hash::check('test-password', $user->password));
        $this->assertSame($admin, auth()->user());

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'test-password'])
            ->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function testRegistrationValidatesAccountAndRejectsDuplicates()
    {
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));
        $this->from('/admin/users/create')
            ->post('/admin/users', $this->registrationDetails([
                'account' => 'other@example.com',
                'role' => 99,
                'member_type' => 99,
                'password_confirmation' => 'different',
            ]))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['account', 'role', 'member_type', 'password']);

        $this->post('/admin/users', $this->registrationDetails())->assertSessionHasNoErrors();
        $this->from('/admin/users/create')
            ->post('/admin/users', $this->registrationDetails(['account' => 'new_player']))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('account');
        $this->assertSame(1, User::count());
    }

    private function registrationDetails(array $overrides = []): array
    {
        return array_replace([
            'name' => '新規選手',
            'account' => 'New_Player',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            'role' => User::ROLE_PLAYER,
            'member_type' => User::MEMBER_PLAYER,
        ], $overrides);
    }
}

<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2026_07_26_005825_add_role_to_users_table.php');
        require_once database_path('migrations/2026_08_16_024506_add_member_type_to_users_table.php');
        require_once database_path('migrations/2026_12_31_000001_add_deleted_at_to_users_table.php');
        (new \CreateUsersTable)->up();
        (new \AddRoleToUsersTable)->up();
        (new \AddMemberTypeToUsersTable)->up();
        (new \AddDeletedAtToUsersTable)->up();
    }

    public function testUserManagementListsMembersByTypeThenId()
    {
        $types = [
            'guardian' => User::MEMBER_GUARDIAN,
            'guest' => User::MEMBER_GUEST,
            'staff-z' => User::MEMBER_STAFF,
            'player' => User::MEMBER_PLAYER,
            'unassigned' => null,
            'staff-a' => User::MEMBER_STAFF,
            'temporary' => User::MEMBER_TEMP,
        ];
        $ids = [];
        foreach ($types as $name => $type) {
            $user = $this->createExistingUser($name . '@jocks.jp');
            $user->update(['member_type' => $type]);
            $ids[$name] = $user->id;
        }

        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));
        $response = $this->get(route('admin.users.index'))->assertOk();
        $this->assertSame([
            $ids['staff-z'], $ids['staff-a'], $ids['temporary'], $ids['player'],
            $ids['guardian'], $ids['guest'], $ids['unassigned'],
        ], $response->viewData('users')->modelKeys());
    }

    public function testAdministratorCanSoftDeleteAnotherAccount()
    {
        require_once database_path('migrations/2026_07_09_123753_create_user_details_table.php');
        (new \CreateUserDetailsTable)->up();

        $admin = $this->createExistingUser('admin@jocks.jp');
        $admin->update(['role' => User::ROLE_ADMIN]);
        $user = $this->createExistingUser();
        $user->userDetail()->create(['affiliation' => 'Jocks']);
        $url = route('admin.users.destroy', $user);

        $this->delete($url)->assertRedirect(route('login'));
        $this->actingAs($user)->delete($url)->assertForbidden();
        $this->assertNull($user->fresh()->deleted_at);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->get(route('admin.users.index'))->assertOk()->assertSee($url);
        $this->delete($url)->assertRedirect(route('admin.users.index'));
        $this->assertNotNull(User::onlyTrashed()->findOrFail($user->id)->deleted_at);
        $this->assertDatabaseHas('user_details', ['user_id' => $user->id, 'affiliation' => 'Jocks']);
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee($url);
        $this->get(route('admin.users.edit', $user))->assertNotFound();
        $this->delete($url)->assertNotFound();

        $this->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->registrationDetails(['account' => 'player']))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('account');

        auth()->logout();
        $this->from(route('login'))->post('/login', [
            'email' => $user->email,
            'password' => 'test-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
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

    public function testAdministratorCanEditAccountWithUnsetMemberType()
    {
        $user = $this->createExistingUser();
        $user->email_verified_at = now();
        $user->save();
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));

        $this->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('player@jocks.jp');

        $this->patch(route('admin.users.update', $user), [
            'name' => '変更後の名前',
            'email' => 'player@example.com',
            'role' => User::ROLE_PLAYER,
            'member_type' => '',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $updated = $user->fresh();
        $this->assertSame('変更後の名前', $updated->name);
        $this->assertSame('player@example.com', $updated->email);
        $this->assertSame(User::ROLE_PLAYER, $updated->role);
        $this->assertNull($updated->member_type);
        $this->assertNull($updated->email_verified_at);
        $this->assertSame($user->password, $updated->password);

        auth()->logout();
        $this->from(route('login'))->post('/login', [
            'email' => 'player@jocks.jp',
            'password' => 'test-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $updated->email,
            'password' => 'test-password',
        ])->assertRedirect('/home');
        $this->assertAuthenticatedAs($updated);
    }

    public function testAdministratorCanStillUpdatePermissions()
    {
        $user = $this->createExistingUser();
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));

        $url = route('admin.users.update', $user);
        $this->patch($url, [
            'role' => User::ROLE_COACH,
            'member_type' => User::MEMBER_STAFF,
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => User::ROLE_COACH,
            'member_type' => User::MEMBER_STAFF,
        ]);

        $this->patch($url, [
            'name' => '同じアドレスのまま変更',
            'email' => $user->email,
            'role' => User::ROLE_COACH,
            'member_type' => User::MEMBER_STAFF,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();
        $this->assertSame('同じアドレスのまま変更', $user->fresh()->name);
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function testAdministratorCanChangePasswordForLogin()
    {
        $user = $this->createExistingUser();
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));

        $this->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee($user->password);

        $this->patch(route('admin.users.update', $user), [
            'password' => 'new-test-password',
            'password_confirmation' => 'new-test-password',
            'role' => $user->role,
            'member_type' => $user->member_type,
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $updated = $user->fresh();
        $this->assertTrue(Hash::check('new-test-password', $updated->password));
        $this->assertSame($user->email, $updated->email);
        auth()->logout();

        $this->from(route('login'))->post('/login', [
            'email' => $updated->email,
            'password' => 'test-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $updated->email,
            'password' => 'new-test-password',
        ])->assertRedirect('/home');
        $this->assertAuthenticatedAs($updated);
    }

    public function testInvalidPasswordDoesNotChangeAccountOrEnterSession()
    {
        $user = $this->createExistingUser();
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));

        foreach ([
            ['new-test-password', 'different-password'],
            ['short', 'short'],
            [str_repeat('a', 73), str_repeat('a', 73)],
            ['', 'new-test-password'],
        ] as [$password, $confirmation]) {
            $this->from(route('admin.users.edit', $user))
                ->patch(route('admin.users.update', $user), [
                    'name' => '変更を拒否する名前',
                    'password' => $password,
                    'password_confirmation' => $confirmation,
                    'role' => User::ROLE_ADMIN,
                    'member_type' => User::MEMBER_STAFF,
                ])
                ->assertRedirect(route('admin.users.edit', $user))
                ->assertSessionHasErrors('password')
                ->assertSessionMissing('_old_input.password')
                ->assertSessionMissing('_old_input.password_confirmation');
        }

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'password' => $user->password,
            'role' => User::ROLE_PLAYER,
            'member_type' => null,
        ]);
    }

    public function testInvalidOrDuplicateEmailDoesNotChangeAccountOrPermissions()
    {
        $user = $this->createExistingUser();
        $other = $this->createExistingUser('other@jocks.jp');
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));

        foreach ([$other->email, 'invalid-email'] as $email) {
            $this->from(route('admin.users.edit', $user))
                ->patch(route('admin.users.update', $user), [
                    'name' => '変更を拒否する名前',
                    'email' => $email,
                    'role' => User::ROLE_ADMIN,
                    'member_type' => User::MEMBER_STAFF,
                ])
                ->assertRedirect(route('admin.users.edit', $user))
                ->assertSessionHasErrors('email');
        }

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => User::ROLE_PLAYER,
            'member_type' => null,
        ]);
    }

    public function testUserCannotEditAccountThroughAdminOrProfileRoutes()
    {
        require_once database_path('migrations/2026_07_09_123753_create_user_details_table.php');
        require_once database_path('migrations/2026_08_14_035020_add_profile_fields_to_user_details_table.php');
        (new \CreateUserDetailsTable)->up();
        (new \AddProfileFieldsToUserDetailsTable)->up();

        $user = $this->createExistingUser();
        $accountChanges = ['name' => '変更を拒否する名前', 'email' => 'changed@jocks.jp'];
        $adminChanges = $accountChanges + [
            'password' => 'denied-password',
            'password_confirmation' => 'denied-password',
            'role' => $user->role,
            'member_type' => $user->member_type,
        ];
        $url = route('admin.users.update', $user);
        $this->patch($url, $adminChanges)->assertRedirect(route('login'));

        $this->actingAs($user);
        $this->get(route('admin.users.edit', $user))->assertForbidden();
        $this->patch($url, $adminChanges)->assertForbidden();
        $this->post(route('profile.update'), $accountChanges + ['team_name' => 'Jocks'])
            ->assertRedirect(route('profile.show'));
        $this->assertSame('Jocks', $user->userDetail()->firstOrFail()->team_name);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
        ]);
    }

    private function createExistingUser(string $email = 'player@jocks.jp'): User
    {
        return User::create([
            'name' => '既存選手',
            'email' => $email,
            'password' => Hash::make('test-password'),
            'role' => User::ROLE_PLAYER,
        ]);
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

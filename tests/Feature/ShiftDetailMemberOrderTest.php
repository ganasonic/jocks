<?php

namespace Tests\Feature;

use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShiftDetailMemberOrderTest extends TestCase
{
    public function testShiftDetailsSortByMemberTypeThenUserId()
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2026_08_16_024506_add_member_type_to_users_table.php');
        require_once database_path('migrations/2024_12_20_005434_create_shifts_table.php');
        require_once database_path('migrations/2026_12_31_000001_add_deleted_at_to_users_table.php');
        (new \CreateUsersTable)->up();
        (new \AddMemberTypeToUsersTable)->up();
        (new \CreateShiftsTable)->up();
        (new \AddDeletedAtToUsersTable)->up();

        $today = CarbonImmutable::today('Asia/Tokyo');
        $members = [
            'guardian' => User::MEMBER_GUARDIAN,
            'unassigned' => null,
            'player-z' => User::MEMBER_PLAYER,
            'staff-z' => User::MEMBER_STAFF,
            'guest' => User::MEMBER_GUEST,
            'temporary' => User::MEMBER_TEMP,
            'staff-a' => User::MEMBER_STAFF,
            'player-a' => User::MEMBER_PLAYER,
        ];

        foreach ($members as $name => $type) {
            $member = User::create([
                'name' => $name,
                'email' => $name . '@jocks.jp',
                'password' => 'unused',
                'member_type' => $type,
            ]);
            $this->addShift($member, $today, true);
            $this->addShift($member, $today->addDay(), false);
            if ($type === User::MEMBER_GUARDIAN) {
                $member->delete();
            }
        }

        $this->actingAs(new User(['name' => 'viewer']));
        $orderedNames = ['staff-z', 'staff-a', 'temporary', 'player-z', 'player-a', 'guardian', 'unassigned', 'guest'];
        $date = $today->toDateString();

        foreach ([route('detail'), route('specified', ['date' => $date])] as $url) {
            $response = $this->get($url)->assertOk()->assertSeeInOrder($orderedNames);
            $this->assertSame($orderedNames, $response->viewData('shifts')->pluck('user.name')->all());
            $this->assertSame($orderedNames, array_values($response->viewData('names')['breakfast']));
            $this->assertSame(count($members), $response->viewData('totals')['breakfast']);
            $this->assertSame(0, $response->viewData('totals')['lunch']);
        }

        $response = $this->get(route('weekly-detail', ['date' => $date, 'tab' => 'members']))
            ->assertOk()
            ->assertSeeInOrder($orderedNames);
        $days = $response->viewData('days');
        $this->assertCount(7, $days);
        $this->assertSame($orderedNames, $days[$date]['shifts']->pluck('user.name')->all());
        $this->assertSame($orderedNames, array_values($days[$date]['names']['breakfast']));
        $this->assertCount(0, $days[$today->addDay()->toDateString()]['shifts']);
    }

    private function addShift(User $member, CarbonImmutable $date, bool $hasBreakfast): void
    {
        DB::table('shifts')->insert([
            'shift_date' => $date->toDateString(),
            'user_id' => $member->id,
            'breakfast' => $hasBreakfast,
            'am_shift' => false,
            'lunch' => false,
            'pm_shift' => false,
            'dinner' => false,
            'stay' => false,
            'bus_outward' => false,
            'bus_return' => false,
        ]);
    }
}

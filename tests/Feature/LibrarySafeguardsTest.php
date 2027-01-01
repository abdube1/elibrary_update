<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarySafeguardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_days_counts_whole_days_past_the_due_date(): void
    {
        $this->travelTo('2027-01-10 15:00:00');

        $this->assertSame(3, (new Loan(['due_date' => '2027-01-07']))->overdueDays());
        $this->assertSame(0, (new Loan(['due_date' => '2027-01-10']))->overdueDays());
        $this->assertSame(0, (new Loan(['due_date' => '2027-01-12']))->overdueDays());
    }

    public function test_repeated_login_attempts_are_throttled(): void
    {
        $credentials = ['email' => 'nobody@example.com', 'password' => 'wrong-password'];

        foreach (range(1, 6) as $attempt) {
            $this->post(route('login.post'), $credentials)->assertRedirect();
        }

        $this->post(route('login.post'), $credentials)->assertTooManyRequests();
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-900', 'is_active' => true]);

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'member_id' => $admin->member_id,
        ])->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }
}

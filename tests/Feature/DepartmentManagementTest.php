<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_lists_programs_and_non_degree_options(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Computer Science')
            ->assertSee('Aerospace Engineering')
            ->assertSee('Freshman')
            ->assertSee('Pre-Engineering and Computing')
            ->assertSee('Grade 12')
            ->assertSee('KG (Zero Class)')
            ->assertSee('Remedial')
            ->assertSee('No Education');
    }

    public function test_admin_librarian_and_head_librarian_can_manage_departments(): void
    {
        $department = Department::create(['name' => 'Legacy Studies', 'group_name' => 'Other']);

        foreach (['admin', 'librarian', 'library_head'] as $index => $role) {
            $user = User::factory()->create([
                'role' => $role,
                'member_id' => 'DEPARTMENT-STAFF-'.$index,
            ]);

            $this->actingAs($user)
                ->get(route('departments.index'))
                ->assertOk()
                ->assertSee('Legacy Studies');
        }

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('departments.update', $department), [
                'name' => 'Updated Legacy Studies',
                'group_name' => 'Humanities, languages and religion',
            ])
            ->assertSessionHas('success');

        $this->delete(route('departments.destroy', $department->fresh()))
            ->assertSessionHas('success');
        $this->assertModelMissing($department);
    }

    public function test_assigned_department_cannot_be_deleted_and_students_cannot_manage_catalog(): void
    {
        $department = Department::create(['name' => 'Assigned Program', 'group_name' => 'Other']);
        User::factory()->create([
            'role' => 'student',
            'member_id' => 'DEPARTMENT-ASSIGNED',
            'department' => $department->name,
        ]);
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'DEPARTMENT-UNAUTHORIZED']);

        $this->actingAs($student)
            ->get(route('departments.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'DEPARTMENT-DELETE']);
        $this->actingAs($admin)
            ->delete(route('departments.destroy', $department))
            ->assertSessionHas('error');

        $this->assertModelExists($department);
    }

    public function test_registration_rejects_a_department_not_in_the_managed_catalog(): void
    {
        $this->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'Unknown Program Student',
                'email' => 'unknown-program@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'member_id' => 'UNKNOWN-PROGRAM-1',
                'national_id' => '123456789012',
                'department' => 'Fake Program',
                'phone_country' => 'Ethiopia',
                'phone_country_code' => '+251',
                'phone' => '911223399',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('users', ['email' => 'unknown-program@example.com']);
    }
}

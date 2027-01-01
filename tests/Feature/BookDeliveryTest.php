<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookDelivery;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_delivery_request_reserves_a_copy_without_starting_a_loan(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-DELIVERY-REQUEST',
            'phone' => '911223344',
            'phone_country_code' => '+251',
            'phone_country' => 'Ethiopia',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Delivery Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'DELIVERY-REQUEST-1',
            'status' => 'available',
        ]);

        $this->actingAs($student)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('id="delivery-map"', false)
            ->assertSee('navigator.geolocation', false)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false);

        $this->actingAs($student)
            ->post(route('deliveries.store', $book), [
                'campus' => 'Main Campus',
                'building_block' => 'Dormitory B',
                'room_number' => '204',
                'phone' => $student->phone,
                'latitude' => '9.0300000',
                'longitude' => '38.7400000',
                'directions' => 'Use the east entrance.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $delivery = BookDelivery::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('requested', $delivery->status);
        $this->assertSame('Main Campus', $delivery->campus);
        $this->assertSame('Dormitory B', $delivery->building_block);
        $this->assertSame('204', $delivery->room_number);
        $this->assertSame('reserved', $copy->fresh()->status);
        $this->assertDatabaseCount('loans', 0);
    }

    public function test_admin_can_create_a_delivery_person_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-DELIVERY-USER']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Delivery Worker',
                'email' => 'delivery-worker@example.com',
                'password' => 'delivery-password',
                'role' => 'delivery_person',
                'member_id' => 'DELIVERY-WORKER-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'User account created successfully.');

        $deliveryPerson = User::where('email', 'delivery-worker@example.com')->firstOrFail();
        $this->assertSame('delivery_person', $deliveryPerson->role);
        $this->assertTrue($deliveryPerson->is_active);

        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Delivery Person');
    }

    public function test_student_without_a_profile_phone_cannot_request_delivery(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-DELIVERY-NO-PHONE', 'phone' => null]);
        $book = Book::create(['title' => 'No Phone Delivery Book', 'author' => 'Library Author', 'type' => 'book']);

        $this->actingAs($student)
            ->post(route('deliveries.store', $book), [
                'campus' => 'Main Campus',
                'building_block' => 'Dormitory A',
                'room_number' => '10',
                'latitude' => '9.03',
                'longitude' => '38.74',
            ])
            ->assertSessionHas('error', 'Add a phone number to your profile before requesting delivery.');

        $this->assertDatabaseCount('book_deliveries', 0);
    }

    public function test_assigned_delivery_person_starts_the_loan_only_when_marking_delivery_complete(): void
    {
        $this->travelTo('2027-01-01 10:00:00');
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-DELIVERY-COMPLETE',
            'phone' => '911223355',
            'phone_country_code' => '+251',
        ]);
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-DELIVERY-APPROVE']);
        $deliveryPerson = User::factory()->create(['role' => 'delivery_person', 'member_id' => 'DELIVERY-PERSON-1']);
        $otherDeliveryPerson = User::factory()->create(['role' => 'delivery_person', 'member_id' => 'DELIVERY-PERSON-2']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Delivery Lifecycle Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'DELIVERY-LIFECYCLE-1',
            'status' => 'available',
        ]);

        $this->actingAs($student)
            ->post(route('deliveries.store', $book), [
                'campus' => 'Main Campus',
                'building_block' => 'Library Residence',
                'room_number' => '12',
                'phone' => $student->phone,
                'latitude' => '8.9800000',
                'longitude' => '38.7600000',
            ])
            ->assertRedirect();
        $delivery = BookDelivery::where('user_id', $student->id)->firstOrFail();

        $this->actingAs($librarian)
            ->post(route('deliveries.approve', $delivery), ['delivery_person_id' => $deliveryPerson->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($deliveryPerson)
            ->get(route('delivery-person.deliveries'))
            ->assertOk()
            ->assertSee('Library Residence');

        $this->actingAs($otherDeliveryPerson)
            ->get(route('delivery-person.deliveries'))
            ->assertOk()
            ->assertDontSee('Library Residence');

        $this->post(route('delivery-person.deliveries.status', $delivery), ['status' => 'on_the_way'])
            ->assertForbidden();

        $this->actingAs($deliveryPerson)
            ->post(route('delivery-person.deliveries.status', $delivery), ['status' => 'on_the_way'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('on_the_way', $delivery->fresh()->status);
        $this->assertDatabaseCount('loans', 0);

        $this->travelTo('2027-01-05 11:00:00');
        $this->post(route('delivery-person.deliveries.status', $delivery), ['status' => 'delivered'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $loan = Loan::where('book_copy_id', $copy->id)->firstOrFail();
        $this->assertSame('2027-01-05', $loan->issue_date->toDateString());
        $this->assertSame('2027-01-19', Carbon::parse($loan->due_date)->toDateString());
        $this->assertSame('delivered', $delivery->fresh()->status);
        $this->assertSame('borrowed', $copy->fresh()->status);
    }
}

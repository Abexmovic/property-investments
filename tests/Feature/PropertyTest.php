<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PropertyTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_create_update_or_delete_property(): void
    {
        $user = User::factory()->withWallet()->create();
        Sanctum::actingAs($user);

        $payload = [
            'title' => 'Lekki Terrace Apartments',
            'location' => 'Lekki, Lagos',
            'description' => 'Co-ownership residential property.',
            'total_value' => 50000000,
            'price_per_unit' => 50000,
            'total_units' => 1000,
            'expected_annual_return' => 18.5,
        ];

        $this->postJson('/api/properties', $payload)
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $property = Property::create(array_merge($payload, ['available_units' => 1000, 'status' => 'open']));

        $this->putJson("/api/properties/{$property->id}", ['title' => 'Hacked Title'])
            ->assertStatus(403);

        $this->deleteJson("/api/properties/{$property->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_create_update_and_delete_property(): void
    {
        $admin = User::factory()->admin()->withWallet()->create();
        Sanctum::actingAs($admin);

        $createResponse = $this->postJson('/api/properties', [
            'title' => 'Ikoyi Waterfront Suites',
            'location' => 'Ikoyi, Lagos',
            'description' => 'Luxury co-owned apartments with steady rental returns.',
            'total_value' => 100000000,
            'price_per_unit' => 100000,
            'total_units' => 1000,
            'expected_annual_return' => 20.0,
            'status' => 'open',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.property.title', 'Ikoyi Waterfront Suites')
            ->assertJsonPath('data.property.available_units', 1000);

        $propertyId = $createResponse->json('data.property.id');

        $this->putJson("/api/properties/{$propertyId}", [
            'status' => 'closed',
            'expected_annual_return' => 21.5,
        ])->assertOk()
            ->assertJsonPath('data.property.status', 'closed');

        $this->deleteJson("/api/properties/{$propertyId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('properties', ['id' => $propertyId]);
    }

    public function test_authenticated_user_can_list_and_view_properties(): void
    {
        $user = User::factory()->withWallet()->create();
        $property = Property::create([
            'title' => 'Abuja Tech Lofts',
            'location' => 'Wuse II, Abuja',
            'description' => 'Modern lofts.',
            'total_value' => 40000000,
            'price_per_unit' => 20000,
            'total_units' => 2000,
            'available_units' => 2000,
            'expected_annual_return' => 16.0,
            'status' => 'open',
        ]);

        $this->getJson('/api/properties')->assertStatus(401);

        Sanctum::actingAs($user);

        $this->getJson('/api/properties')
            ->assertOk()
            ->assertJsonCount(1, 'data.properties');

        $this->getJson("/api/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('data.property.title', 'Abuja Tech Lofts');
    }

    public function test_float_money_values_are_rejected_on_property_creation(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/properties', [
            'title' => 'Float Rejection Test',
            'location' => 'Yaba, Lagos',
            'description' => 'Testing integer enforcement.',
            'total_value' => 500000.75,
            'price_per_unit' => 5000.25,
            'total_units' => 100,
            'expected_annual_return' => 15,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['total_value', 'price_per_unit']);
    }
}

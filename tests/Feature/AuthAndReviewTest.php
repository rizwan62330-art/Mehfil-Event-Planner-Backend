<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_a_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Member',
            'email' => 'member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);
        $this->assertDatabaseHas('users', ['email' => 'member@example.com']);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'member@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_guest_cannot_submit_a_review(): void
    {
        $listing = Listing::factory()->create();

        $this->postJson("/api/listings/{$listing->id}/reviews", [
            'rating' => 5,
            'comment' => 'Excellent venue and helpful staff.',
        ])->assertUnauthorized();
    }

    public function test_review_requires_valid_rating_and_comment(): void
    {
        $user = User::factory()->create();
        $listing = Listing::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/listings/{$listing->id}/reviews", [
            'rating' => 9,
            'comment' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'comment']);
    }

    public function test_authenticated_user_review_is_immediately_visible(): void
    {
        $user = User::factory()->create(['name' => 'Jane Member']);
        $listing = Listing::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/listings/{$listing->id}/reviews", [
            'rating' => 5,
            'comment' => 'A beautiful venue with excellent service.',
        ])->assertCreated()
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('review.comment', 'A beautiful venue with excellent service.');

        $this->getJson("/api/listings/{$listing->id}/reviews")
            ->assertOk()
            ->assertJsonFragment([
                'rating' => 5,
                'comment' => 'A beautiful venue with excellent service.',
            ]);
    }

    public function test_listing_page_includes_the_review_form(): void
    {
        $listing = Listing::factory()->create(['name' => 'Pearl Courtyard']);

        $this->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('Pearl Courtyard')
            ->assertSee('Write a review')
            ->assertSee('Submit review')
            ->assertSee('Your rating');
    }
}

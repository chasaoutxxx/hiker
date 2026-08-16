<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Trail\Models\Trail;
use App\Domain\Wishlist\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_wishlist()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->postJson('/wishlist/toggle/' . $basecamp->id);

        $response->assertJson(['status' => 'added']);
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
        ]);
    }

    public function test_user_can_remove_wishlist()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $user = User::factory()->pendaki()->create();

        Wishlist::create(['user_id' => $user->id, 'basecamp_id' => $basecamp->id]);

        $response = $this->actingAs($user)->postJson('/wishlist/toggle/' . $basecamp->id);

        $response->assertJson(['status' => 'removed']);
        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
        ]);
    }

    public function test_wishlist_requires_authentication()
    {
        $response = $this->post('/wishlist/toggle/1');
        $response->assertRedirect('/login');
    }
}

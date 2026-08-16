<?php

namespace Tests\Feature;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Settings\Models\Setting;
use App\Domain\Trail\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads()
    {
        Setting::create(['key' => 'web_logo', 'value' => '']);
        Setting::create(['key' => 'hotline', 'value' => '0812-8888-9999']);

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_basecamp_list_page_loads()
    {
        Setting::create(['key' => 'web_logo', 'value' => '']);
        Setting::create(['key' => 'hotline', 'value' => '0812-8888-9999']);

        $response = $this->get('/basecamps');

        $response->assertStatus(200);
    }

    public function test_trails_page_loads()
    {
        $response = $this->get('/trails');
        $response->assertStatus(200);
    }

    public function test_faq_page_loads()
    {
        $response = $this->get('/faq');
        $response->assertStatus(200);
    }

    public function test_basecamp_detail_page_loads()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);

        $response = $this->get('/basecamp/' . $basecamp->slug);

        $response->assertStatus(200);
    }
}

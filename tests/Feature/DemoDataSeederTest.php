<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Expense;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_skips_when_disabled(): void
    {
        config(['retalors.demo_data_seed' => false]);

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseMissing('plans', ['slug' => 'business-enterprise']);
        $this->assertDatabaseMissing('shops', ['slug' => 'al-madina-super-mart']);
    }

    public function test_demo_data_seeder_populates_testing_dataset_when_enabled(): void
    {
        config(['retalors.demo_data_seed' => true]);

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('admins', ['email' => 'demo-admin@retalors.test']);
        $this->assertDatabaseHas('users', ['email' => 'demo-owner@retalors.test']);
        $this->assertDatabaseHas('plans', ['slug' => 'business-enterprise']);
        $this->assertDatabaseHas('plans', ['slug' => '7-day-free-trial']);
        $this->assertDatabaseHas('shops', ['slug' => 'al-madina-super-mart']);
        $this->assertDatabaseHas('subscriptions', ['status' => 'active']);

        $owner = User::where('email', 'demo-owner@retalors.test')->firstOrFail();
        $this->assertGreaterThanOrEqual(5, $owner->ownedShops()->count());
        $this->assertGreaterThanOrEqual(450, Sale::count());
        $this->assertGreaterThan(0, Expense::count());
        $this->assertTrue(Admin::where('email', 'demo-admin@retalors.test')->exists());
        $this->assertTrue(Plan::where('slug', 'business-enterprise')->exists());
        $this->assertTrue(Shop::where('slug', 'al-madina-super-mart')->exists());
        $this->assertTrue(Subscription::where('status', 'active')->exists());
    }
}

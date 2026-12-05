<?php

namespace Tests\Feature;

use App\Models\ObProduct;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_creates_one_hashed_admin_and_six_products(): void
    {
        $this->assertSame(1, User::count());
        $admin = User::first();
        $this->assertSame('admin@omahbautsemarang.com', $admin->email);
        $this->assertTrue(Hash::check('OmahBaut#2026!', $admin->password));

        $this->assertSame(6, ObProduct::count());
        $this->assertSame([1, 2, 3, 4, 5, 6], ObProduct::orderBy('sort_order')->pluck('sort_order')->all());
    }

    public function test_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_routes_require_auth_and_have_noindex_header(): void
    {
        $login = $this->get('/admin/login');
        $login->assertOk();
        $this->assertSame('noindex, nofollow', $login->headers->get('X-Robots-Tag'));

        $adminIndex = $this->get('/admin/products');
        $adminIndex->assertRedirect('/admin/login');
        $this->assertSame('noindex, nofollow', $adminIndex->headers->get('X-Robots-Tag'));
    }

    public function test_admin_login_throttle_and_instant_stock_update_and_home_rendering(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@omahbautsemarang.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $throttled = $this->post('/admin/login', [
            'email' => 'admin@omahbautsemarang.com',
            'password' => 'wrong-password',
        ]);
        $this->assertContains($throttled->getStatusCode(), [302, 429]);

        // Clear rate limiter and test valid login from fresh IP
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/admin/login', [
                'email' => 'admin@omahbautsemarang.com',
                'password' => 'OmahBaut#2026!',
            ]);
        $response->assertRedirect('/admin/products');

        $productsPage = $this->get('/admin/products');
        $productsPage->assertOk();
        $this->assertSame('noindex, nofollow', $productsPage->headers->get('X-Robots-Tag'));
        $productsPage->assertSee('Produk &amp; Stok Katalog', false);

        $products = ObProduct::orderBy('sort_order')->get();
        $this->patchJson("/admin/products/{$products[1]->id}/stock", ['stock_status' => 'menipis'])
            ->assertOk()
            ->assertJson(['ok' => true, 'stock_status' => 'menipis']);

        $this->patchJson("/admin/products/{$products[2]->id}/stock", ['stock_status' => 'habis'])
            ->assertOk()
            ->assertJson(['ok' => true, 'stock_status' => 'habis']);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Ready Stok');
        $home->assertSee('Stok Menipis');
        $home->assertSee('soldout-stamp', false);
        $home->assertSee('Tanya Restock');
    }
}

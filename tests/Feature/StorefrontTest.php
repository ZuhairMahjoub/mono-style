<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    private Product $coat;

    private User $owner;

    public function beforeRefreshingDatabase(): void
    {
        if (config('database.connections.'.config('database.default').'.database') !== ':memory:'
            && getenv('MONO_TEST_DATABASE') !== 'isolated') {
            $this->markTestSkipped('Requires a disposable test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create()->refresh();
        $base = ['category_id' => Category::create(['name' => 'Clothes'])->id,
            'user_id' => $this->owner->id, 'image' => 'a.jpg', 'description' => 'Cotton', 'price' => '10.10', 'stock' => 3];
        $this->shirt = Product::create($base + ['status' => 'approved', 'name' => 'Shirt']);
        $this->coat = Product::create($base + ['status' => 'pending', 'name' => 'Coat']);
    }

    private function cart(): array
    {
        return ['products' => [['id' => $this->shirt->id, 'quantity' => 2]]];
    }

    public function test_guest_can_read_three_category_levels_without_changing_direct_children(): void
    {
        $root = Category::findOrFail($this->shirt->category_id);
        $child = $root->children()->create(['name' => 'Shirts']);
        $leaf = $child->children()->create(['name' => 'Cotton']);

        $this->getJson('/api/categories/tree')->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $root->id)
            ->assertJsonPath('data.items.0.children.0.id', $child->id)
            ->assertJsonPath('data.items.0.children.0.children.0.id', $leaf->id);

        $this->getJson("/api/children/categories/{$root->id}")->assertOk()
            ->assertJsonPath('information.0.id', $child->id)
            ->assertJsonMissingPath('information.0.children');
    }

    public function test_catalog_filters_before_pagination(): void
    {
        $this->getJson('/api/products')->assertOk()->assertJsonPath('data.count', 1);
        $this->getJson('/api/products?page=1&per_page=1&q=Shirt')->assertOk()
            ->assertJsonPath('data.items.0.name', 'Shirt')->assertJsonPath('meta.has_more', false);
        $this->getJson('/api/products?q=Coat')->assertJsonPath('data.count', 0);
        $this->getJson('/api/product/'.$this->coat->id)->assertNotFound();
    }

    public function test_guest_can_browse_but_must_sign_in_to_buy(): void
    {
        $this->getJson('/api/product/'.$this->shirt->id)->assertOk();
        $cart = $this->cart() + ['customer_name' => 'Guest', 'customer_email' => 'guest@example.com', 'user_id' => 999];
        $this->postJson('/api/orders', $cart)->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertEquals(3, $this->shirt->refresh()->stock);

        $this->withToken($this->owner->createToken('checkout')->plainTextToken)
            ->postJson('/api/orders', $cart)->assertOk()
            ->assertJsonPath('order.user_id', $this->owner->id)
            ->assertJsonPath('order.role', 'user');
        $this->assertEquals(1, $this->shirt->refresh()->stock);
    }

    public function test_failed_order_rolls_back_earlier_lines(): void
    {
        Sanctum::actingAs($this->owner);
        $cart = $this->cart();
        $cart['products'][] = ['id' => $this->coat->id, 'quantity' => 4];
        $this->postJson('/api/orders', $cart)->assertForbidden();
        $this->coat->update(['status' => 'approved']);
        $this->postJson('/api/orders', $cart)->assertStatus(400);
        $this->assertEquals(3, $this->shirt->refresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->postJson('/api/orders', $this->cart())->assertOk()->assertJsonPath('total_price', 20.2);
    }

    public function test_failed_edit_preserves_order_and_cancel_restores_stock_once(): void
    {
        Sanctum::actingAs($this->owner);
        $cart = $this->cart();
        $id = $this->postJson('/api/orders', $cart)->assertOk()->json('order.id');
        $url = '/api/orders/'.$id;
        $cart['products'][0]['quantity'] = 4;
        $this->putJson($url, $cart)->assertStatus(400);
        $this->assertEquals(1, $this->shirt->refresh()->stock);
        $this->assertDatabaseHas('order_items', ['order_id' => $id, 'quantity' => 2, 'deleted_at' => null]);
        $this->deleteJson($url)->assertOk();
        $this->deleteJson($url)->assertNotFound();
        $this->assertEquals(3, $this->shirt->refresh()->stock);
    }

    public function test_registration_login_and_token_revocation(): void
    {
        Mail::fake();
        $credentials = ['email' => 'buyer@example.com', 'password' => 'Example!42x'];
        $this->postJson('/api/register', $credentials + ['name' => 'Buyer', 'password_confirmation' => $credentials['password']])
            ->assertCreated()->assertJsonMissingPath('user.password');
        Mail::assertSent(\App\Mail\WelcomeMail::class);
        $token = $this->postJson('/api/login', $credentials)->assertOk()->json('token');
        // A separate stateless API client does not share the login request’s session.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/users')->assertOk()->assertJsonPath('email', $credentials['email']);
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/users')->assertUnauthorized();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_account_permissions_and_admin_cleanup(): void
    {
        Sanctum::actingAs($this->owner);
        $url = '/api/account/'.$this->owner->id;
        $this->getJson($url)->assertOk()->assertJsonMissingPath('user.password');
        $this->putJson($url, ['name' => 'Seller'])->assertOk()->assertJsonPath('user.name', 'Seller');
        $this->getJson('/api/account')->assertForbidden();
        $this->deleteJson('/api/account')->assertForbidden();
        $admin = $this->admin();
        $this->getJson('/api/account')->assertOk()->assertJsonPath('total_users', 2);
        $this->deleteJson($url)->assertNoContent();
        $this->assertModelMissing($this->owner);
        $other = User::factory()->create();
        $this->deleteJson('/api/account')->assertNoContent();
        $this->assertModelMissing($other);
        $this->assertModelExists($admin);
    }

    public function test_category_navigation_and_product_visibility(): void
    {
        $parent = $this->shirt->category_id;
        $child = Category::create(['name' => 'Summer', 'parent_id' => $parent]);
        $this->getJson('/api/children/categories/'.$parent)->assertOk()->assertJsonPath('information.0.id', $child->id);
        $this->getJson('/api/parent/category/'.$child->id)->assertOk()->assertJsonPath('information.0.id', $parent);
        $this->getJson('/api/products/category/'.$parent)->assertOk()->assertJsonPath('data.count', 1);
        $this->getJson('/api/product/'.$this->shirt->id)->assertOk()->assertJsonPath('product.name', 'Shirt');
    }

    public function test_seller_upload_edit_and_delete(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->owner);
        $image = UploadedFile::fake()->createWithContent('shirt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $product = $this->postJson('/api/product', [
            'name' => 'New', 'price' => 22, 'description' => 'Sample', 'stock' => 2,
            'category_id' => $this->shirt->category_id, 'image' => $image,
        ])->assertCreated()->assertJsonPath('product.status', 'pending')->json('product');
        Storage::disk('public')->assertExists($product['image']);
        $url = '/api/product/'.$product['id'];
        $this->putJson($url, ['stock' => 4])->assertForbidden();
        Product::findOrFail($product['id'])->update(['status' => 'approved']);
        $this->putJson($url, ['stock' => 4])->assertOk()->assertJsonPath('product.stock', 4);
        $this->deleteJson($url)->assertOk();
        Storage::disk('public')->assertMissing($product['image']);
    }

    public function test_moderation(): void
    {
        $prefix = '/api/admin/products';
        Sanctum::actingAs($this->owner);
        $this->getJson($prefix.'/all')->assertForbidden();
        $this->admin();
        $this->getJson($prefix.'/all')->assertOk()->assertJsonPath('data.count', 2);
        $this->getJson($prefix.'/pending')->assertOk()->assertJsonPath('data.0.id', $this->coat->id);
        $this->postJson($prefix.'/approve/'.$this->coat->id)->assertOk()->assertJsonPath('product.status', 'approved');
        $this->postJson($prefix.'/reject/'.$this->shirt->id)->assertOk();
        $this->assertSame('rejected', $this->shirt->refresh()->status);
    }

    public function test_order_details_replacement_and_history(): void
    {
        Sanctum::actingAs($this->owner);
        $cart = $this->cart();
        $id = $this->postJson('/api/orders', $cart)->assertOk()->json('order.id');
        $url = '/api/orders/'.$id;
        $this->getJson($url)->assertOk()->assertJsonPath('order.user_id', $this->owner->id);
        $cart['products'][0]['quantity'] = 1;
        $this->putJson($url, $cart)->assertOk()->assertJsonPath('order.items.0.quantity', 1);
        $this->assertEquals(2, $this->shirt->refresh()->stock);
        Sanctum::actingAs(User::factory()->create()->refresh());
        $this->getJson($url)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->admin();
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('orders.0.id', $id);
        $this->deleteJson($url)->assertOk();
        $this->getJson('/api/orders/all')->assertOk()->assertJsonPath('orders.0.is_deleted', true);
    }

    public function test_pagination_and_account_resource(): void
    {
        $this->coat->update(['status' => 'approved']);
        $this->getJson('/api/products?per_page=1')
            ->assertJsonPath('data.items.0.id', $this->coat->id)
            ->assertJsonPath('meta.has_more', true);
        $this->getJson('/api/products?per_page=1&page=2')
            ->assertJsonPath('data.items.0.id', $this->shirt->id)
            ->assertJsonPath('meta.has_more', false);
        $this->admin();
        $this->getJson('/api/admin/products/all?per_page=1')->assertOk()
            ->assertJsonCount(1, 'data.items')->assertJsonPath('meta.has_more', true)
            ->assertJsonMissingPath('data.items.0.user.password');
        $this->getJson('/api/account?per_page=1')->assertJsonCount(1, 'users')
            ->assertJsonPath('total_users', 2)->assertJsonMissingPath('users.0.remember_token');
    }

    public function test_product_categories_are_synchronized_and_removable(): void
    {
        Sanctum::actingAs($this->owner);
        $category = Category::create(['name' => 'New']);
        $url = '/api/product/'.$this->shirt->id;
        $this->putJson($url, ['extra_categories' => [$category->id]])->assertOk()
            ->assertJsonPath('product.categories.0.id', $category->id);
        $this->putJson($url, ['extra_categories' => []])->assertOk()->assertJsonCount(0, 'product.categories');
        $this->assertDatabaseCount('category_product', 0);
    }

    public function test_duplicate_lines_and_insufficient_stock(): void
    {
        Sanctum::actingAs($this->owner);
        $line = $this->cart()['products'][0];
        $this->postJson('/api/orders', ['products' => [$line, $line]])->assertStatus(400)
            ->assertJsonPath('available_stock', 1)->assertJsonPath('status', 'error');
        $this->assertEquals(3, $this->shirt->refresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $id = $this->postJson('/api/orders', $this->cart())->assertOk()->json('order.id');
        $this->getJson('/api/orders/'.$id)->assertOk()->assertJsonPath('order.items.0.quantity', 2);
    }

    public function test_registration_enqueues_one_database_job_and_worker_delivers(): void
    {
        Mail::fake();
        config(['queue.default' => 'database']);
        $user = app(\App\Services\UserService::class)->register([
            'email' => 'worker@example.com', 'name' => 'Worker', 'password' => 'Test!1234',
        ]);
        Mail::assertNothingSent();
        $this->assertDatabaseCount('jobs', 1);
        $this->artisan('queue:work database --once --stop-when-empty --sleep=0')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        Mail::assertSent(\App\Mail\WelcomeMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_checkout_limit_is_scoped_to_account(): void
    {
        Sanctum::actingAs($this->owner);
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/orders', [])->assertUnprocessable();
        }
        $this->postJson('/api/orders', $this->cart())->assertStatus(429)->assertHeader('Retry-After');
        $this->assertEquals(3, $this->shirt->refresh()->stock);
        Sanctum::actingAs(User::factory()->create()->refresh());
        $this->postJson('/api/orders', $this->cart())->assertOk();
    }

    public function test_password_change_revokes_existing_tokens(): void
    {
        $token = $this->owner->createToken('existing')->plainTextToken;
        $this->withToken($token)->putJson('/api/account/'.$this->owner->id, [
            'password' => 'NewPassword!43', 'password_confirmation' => 'NewPassword!43',
        ])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_logout_handles_web_guard_without_deleting_transient_token(): void
    {
        $this->actingAs($this->owner, 'web')->postJson('/api/logout')->assertOk();
        $this->assertGuest('web');
    }
}

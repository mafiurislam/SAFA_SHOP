<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PothysmartStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_pages_load_and_hide_admin_links(): void
    {
        $home = $this->get('/home');
        $home->assertOk();
        $home->assertSee('Curated For You');
        $home->assertSee('Shop By Category');
        $home->assertDontSee('Brands You Love');
        $home->assertSee('Quench Your Thirst');
        $home->assertSee('Your Daily Essentials');
        $home->assertDontSee('Explore New Categories');
        $home->assertDontSee('As pure as an Angel');
        $home->assertDontSee('f50dd7717c50.jpg');
        $home->assertSee('Dairy Delights For You');
        $home->assertDontSee('/admin/login');
        $home->assertDontSee('/admin/admin');
        $home->assertDontSee('Deliver to :');
        $home->assertDontSee('MEENAMBAKKAM');
        $home->assertDontSee('7305393222');
        $home->assertDontSee('pothys_logo.png');
        $home->assertDontSee('Google Play');
        $home->assertDontSee('App Store');
        $home->assertSee('safa_logo.jpg');
        $home->assertSee('Begpur, Kalna, Purba Burdwan, West Bengal');
        $home->assertSee('8421150928');

        $this->get('/cat/personal-care/catid/82480?pg=1')
            ->assertOk()
            ->assertSee('Personal Care')
            ->assertSee('wow onion hairfall hair oil');

        $this->get('/pn/wow-onion-hairfall-hair-oil/pid/3879502')
            ->assertOk()
            ->assertSee('wow onion hairfall hair oil')
            ->assertSee('266.05')
            ->assertSee('Add to Cart');

        $this->get('/home_')
            ->assertOk()
            ->assertSee('Breakfast Cereals')
            ->assertSee('pm-hero-slide')
            ->assertSee('Previous banner')
            ->assertSee('Next banner');
        $this->assertGreaterThanOrEqual(5, Banner::where('placement', 'hero')->count());

        $this->get('/collection?iCiD=9c6b23c7-509b-4b72-967e-1e896e411fd3&cId=6cc9887c-525d-46a0-8375-7ef6d9e7196b')
            ->assertOk()
            ->assertSee('Everyday Essentials')
            ->assertSee('Breakfast Cereals')
            ->assertSee('Kelloggs Oats Pouch');

        $this->get('/cat/-fruits-vegetables/catid/82412?pg=1')
            ->assertOk()
            ->assertSee('Fruits & Vegetables')
            ->assertSee('Veg Tomato Country');

        $this->get('/pn/veg-tomato-country/pid/3137805')
            ->assertOk()
            ->assertSee('Veg Tomato Country')
            ->assertSee('500 gm')
            ->assertSee('1 Kg')
            ->assertSee('pm-pdp-thumbs-track')
            ->assertSee('gallery 1')
            ->assertSee('gallery 2')
            ->assertSee('gallery 3')
            ->assertDontSee('gallery 4');

        $this->get('/deals')->assertOk();
        $this->get('/newarrival')->assertOk();
        $this->get('/search?q=butter')->assertOk()->assertSee('Amul Butter');
    }

    public function test_customer_registration_and_phone_only_login_flow(): void
    {
        // Unregistered phone login must fail
        $this->post('/auth/login', ['phone' => '9999988888'])
            ->assertSessionHasErrors('phone');

        // Register with Name, Phone Number, and Address
        $res = $this->post('/auth/register', [
            'name' => 'Karthik Raja',
            'phone' => '9123456789',
            'address' => 'Begpur, Kalna, Purba Burdwan, West Bengal',
            'pincode' => '713409',
        ]);
        $res->assertRedirect('/home');
        $res->assertCookie('safa_has_registered', '1');
        $this->assertAuthenticated('web');

        // Logout keeps safa_has_registered cookie and redirects to Login only
        $logoutRes = $this->post('/auth/logout');
        $logoutRes->assertRedirect('/auth/login');
        $this->assertGuest('web');

        // Once registered on device, /auth/register redirects to /auth/login and Login hides Register button
        $this->withCookie('safa_has_registered', '1')
            ->get('/auth/register')
            ->assertRedirect('/auth/login');

        $this->withCookie('safa_has_registered', '1')
            ->get('/auth/login')
            ->assertOk()
            ->assertDontSee('Register (Name, Phone &amp; Address)', false);

        // Subsequent login with ONLY Phone Number succeeds
        $loginRes = $this->post('/auth/login', ['phone' => '9123456789']);
        $loginRes->assertRedirect('/home');
        $this->assertAuthenticated('web');
    }

    public function test_cart_checkout_requires_auth_and_places_cod_order(): void
    {
        $product = Product::with('variants')->where('slug', 'wow-onion-hairfall-hair-oil')->firstOrFail();
        $variant = $product->variants->first();

        $this->postJson('/cart/add', ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('cart.item_count', 2);

        $this->get('/cart/view')
            ->assertOk()
            ->assertSee('wow onion hairfall hair oil')
            ->assertSee('Remove');

        $this->postJson('/cart/remove', ['variant_id' => $variant->id])
            ->assertOk()
            ->assertJsonPath('cart.item_count', 0);

        $this->postJson('/cart/add', ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('cart.item_count', 2);

        // First-time guest redirected to register on checkout; registered-device guest goes to login
        $this->get('/checkout')->assertRedirect('/auth/register');
        $this->withCookie('safa_has_registered', '1')
            ->get('/checkout')
            ->assertRedirect('/auth/login');

        // Registered customer auto-fills delivery details at checkout
        $user = User::where('phone', '8421150928')->firstOrFail();
        $this->actingAs($user, 'web');

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('Cash on Delivery')
            ->assertSee($user->address)
            ->assertSee($user->phone)
            ->assertDontSee('Delivery Mode')
            ->assertDontSee('Order Notes');

        // Place order without re-entering name/phone/address (auto-filled from registration profile)
        $orderRes = $this->post('/checkout/place-order', [
            'delivery_type' => 'delivery',
            'payment_method' => 'cod',
        ]);

        $order = Order::orderByDesc('id')->first();
        $orderRes->assertRedirect(route('order.success', $order->order_number));
        $this->assertFalse($order->is_seen_by_admin);
        $this->assertEquals('cod', $order->payment_method);
        $this->assertEquals($user->address, $order->delivery_address);
        $this->assertEquals($user->phone, $order->customer_phone);
    }

    public function test_admin_login_crud_order_notifications_and_integrations(): void
    {
        // Admin portal accessible at /admin/admin and /admin/login
        $this->get('/admin/admin')->assertOk()->assertSee('Admin Control Portal');

        // Login with admin123 / admin12345
        $this->post('/admin/login', [
            'username' => 'admin123',
            'password' => 'admin12345',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated('admin');

        // Poll notifications
        $this->getJson('/admin/notifications/poll')
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'pending_count', 'latest_unread']);

        // Create product via Admin CRUD with 3 gallery images
        $cat = Category::whereNull('parent_id')->firstOrFail();
        $this->post('/admin/products', [
            'name' => 'Test Organic Honey',
            'category_id' => $cat->id,
            'description' => 'Pure honey',
            'is_active' => 1,
            'thumbnail_url' => '/images/store/safa_logo.jpg',
            'gallery_urls' => [
                '/images/real/banners/54d409ee8f65.jpg',
                '/images/real/banners/b42d2a7aa726.jpg',
                '/images/real/banners/6fc6bb2644e4.jpg',
            ],
            'variants' => [
                ['label' => '500 gm', 'mrp' => 350, 'selling_price' => 299, 'stock' => 25],
            ],
        ])->assertRedirect('/admin/products');

        $this->assertDatabaseHas('products', ['name' => 'Test Organic Honey']);
        $honey = Product::where('name', 'Test Organic Honey')->firstOrFail();
        $this->assertGreaterThanOrEqual(3, count($honey->gallery));

        // Edit product to delete one gallery image
        $this->put('/admin/products/'.$honey->id, [
            'name' => 'Test Organic Honey',
            'category_id' => $cat->id,
            'description' => 'Pure honey',
            'is_active' => 1,
            'thumbnail_url' => '/images/store/safa_logo.jpg',
            'existing_gallery' => ['/images/real/banners/54d409ee8f65.jpg'],
            'variants' => [
                ['label' => '500 gm', 'mrp' => 350, 'selling_price' => 299, 'stock' => 25],
            ],
        ])->assertRedirect('/admin/products');
        $honey->refresh();
        $this->assertNotContains('/images/real/banners/b42d2a7aa726.jpg', $honey->gallery);

        // Dedicated Hero Banners Admin Section: list, add, and delete
        $this->get('/admin/hero-banners')
            ->assertOk()
            ->assertSee('+ Add Hero Banner')
            ->assertSee('Upload &amp; Add Hero Banner', false);
        $this->post('/admin/banners', [
            'placement' => 'hero',
            'title' => 'Festival Hero Slide',
            'image_url' => '/images/real/banners/54d409ee8f65.jpg',
            'link_url' => '/deals',
            'sort_order' => 10,
            'is_active' => 1,
        ])->assertRedirect();

        $hero = Banner::where('title', 'Festival Hero Slide')->firstOrFail();
        $this->delete('/admin/banners/'.$hero->id)->assertRedirect();
        $this->assertDatabaseMissing('banners', ['id' => $hero->id]);

        // Enable Razorpay via Integrations & verify it shows on checkout
        $this->post('/admin/integrations', [
            'cod_enabled' => '1',
            'razorpay_enabled' => '1',
            'razorpay_key_id' => 'rzp_test_123456',
            'razorpay_key_secret' => 'secret_123456',
            'shiprocket_enabled' => '1',
            'shiprocket_email' => 'ops@example.com',
            'shiprocket_password' => 'pass123',
            'shiprocket_pickup_location' => 'Primary',
        ])->assertRedirect();

        $this->assertEquals('1', SiteSetting::getValue('razorpay_enabled'));

        // Verify Razorpay shows on checkout now
        $user = User::where('phone', '8421150928')->firstOrFail();
        $variant = Product::with('variants')->first()->variants->first();
        $this->actingAs($user, 'web');
        $this->postJson('/cart/add', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->get('/checkout')->assertOk()->assertSee('Pay Online via Razorpay');

        // Verify Admin Site Settings update changes address, phone, WhatsApp & store name on storefront
        $this->post('/admin/settings', [
            'store_name' => 'Safa Mart Updated',
            'store_address' => 'Kalna Station Road, Purba Burdwan',
            'support_phone' => '+91-9000011111',
            'footer_phones' => '9000011111',
            'whatsapp_number' => '919000011111',
        ])->assertRedirect();

        $this->get('/home')
            ->assertOk()
            ->assertSee('Kalna Station Road, Purba Burdwan')
            ->assertSee('9000011111');

        // Uploading a normal non-QR image to QR Code field must be rejected
        $fakePhoto = UploadedFile::fake()->image('normal_photo.png', 200, 200);
        $this->post('/admin/integrations', [
            'qr_enabled' => '1',
            'qr_image_file' => $fakePhoto,
        ])->assertSessionHasErrors('qr_image_file');

        // Uploading a valid QR-structured image succeeds and auto-extracts UPI ID from decoded payload
        $qrTmp = tempnam(sys_get_temp_dir(), 'qr_').'.png';
        $qrImg = imagecreatetruecolor(210, 210);
        $white = imagecolorallocate($qrImg, 255, 255, 255);
        $black = imagecolorallocate($qrImg, 0, 0, 0);
        imagefill($qrImg, 0, 0, $white);
        foreach ([[14, 14], [140, 14], [14, 140]] as [$fx, $fy]) {
            imagefilledrectangle($qrImg, $fx, $fy, $fx + 55, $fy + 55, $black);
            imagefilledrectangle($qrImg, $fx + 8, $fy + 8, $fx + 47, $fy + 47, $white);
            imagefilledrectangle($qrImg, $fx + 16, $fy + 16, $fx + 39, $fy + 39, $black);
        }
        imagepng($qrImg, $qrTmp);
        $validQrUpload = new UploadedFile($qrTmp, 'merchant_qr.png', 'image/png', null, true);

        $this->post('/admin/integrations', [
            'qr_enabled' => '1',
            'qr_image_file' => $validQrUpload,
            'qr_decoded_payload' => 'upi://pay?pa=8421150928@ybl&pn=Safa%20Shop',
        ])->assertRedirect()->assertSessionHasNoErrors();
        @unlink($qrTmp);

        $this->assertEquals('8421150928@ybl', SiteSetting::getValue('upi_id'));
        $savedQrPath = (string) SiteSetting::getValue('qr_image_path');
        $this->assertNotEmpty($savedQrPath);

        // Re-running seeder during deploy must preserve uploaded QR & UPI settings
        $this->seed(DatabaseSeeder::class);
        $this->assertEquals($savedQrPath, SiteSetting::getValue('qr_image_path'));
        $this->assertEquals('8421150928@ybl', SiteSetting::getValue('upi_id'));

        $freshVariant = Product::with('variants')->first()->variants->first();
        $this->postJson('/cart/add', ['variant_id' => $freshVariant->id, 'quantity' => 1])->assertOk();

        $this->get('/checkout')
            ->assertOk()
            ->assertDontSee('Cash on Delivery (COD)')
            ->assertDontSee('Pay Online via Razorpay')
            ->assertSee('Pay via QR Code / UPI App');

        // Place UPI/QR order and verify auto UPI deep links & confirmation guard
        $beforeUnread = (int) $this->getJson('/admin/notifications/poll')->json('unread_count');

        $qrRes = $this->postJson('/checkout/place-order', [
            'delivery_type' => 'delivery',
            'payment_method' => 'upi_qr',
        ]);
        $qrRes->assertOk()
            ->assertJsonPath('payment_method', 'upi_qr')
            ->assertJsonPath('upi_id', '8421150928@ybl');
        $this->assertStringStartsWith('upi://pay?', (string) $qrRes->json('upi_link'));

        $orderNum = $qrRes->json('order_number');

        // Unpaid online order must NOT notify admin dashboard yet
        $this->getJson('/admin/notifications/poll')
            ->assertOk()
            ->assertJsonPath('unread_count', $beforeUnread);

        // Cannot confirm without launching UPI app or providing UTR
        $this->postJson('/checkout/upi/confirm', [
            'order_number' => $orderNum,
        ])->assertStatus(422);

        $this->postJson('/checkout/upi/confirm', [
            'order_number' => $orderNum,
            'upi_transaction_id' => 'UTR987654321',
        ])->assertOk()->assertJsonPath('redirect', route('order.success', $orderNum));

        // Once payment is completed, admin dashboard notification triggers immediately
        $this->getJson('/admin/notifications/poll')
            ->assertOk()
            ->assertJsonPath('unread_count', $beforeUnread + 1)
            ->assertJsonPath('latest_unread.0.order_number', $orderNum);

        $this->assertDatabaseHas('orders', [
            'order_number' => $orderNum,
            'payment_method' => 'upi_qr',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'upi_transaction_id' => 'UTR987654321',
        ]);

        // Admin dashboard & orders list expose View / Confirm, Delete confirmation, and no-store cache headers
        $orderModel = Order::where('order_number', $orderNum)->firstOrFail();

        $dashRes = $this->get('/admin/dashboard');
        $dashRes->assertOk()
            ->assertSee('View / Confirm')
            ->assertSee('Confirm Delete Order')
            ->assertDontSee('/admin/brands');
        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        $this->get('/admin/products/create')
            ->assertOk()
            ->assertSee('adm-red-file-input')
            ->assertDontSee('Or Main Image URL')
            ->assertDontSee('brand_id');

        $this->get('/admin/integrations')
            ->assertOk()
            ->assertSee('adm-red-file-input')
            ->assertSee('qrFileInput');

        $this->get('/admin/orders')
            ->assertOk()
            ->assertSee('View / Confirm')
            ->assertSee('data-delete-order-url');

        $this->get('/admin/orders/'.$orderModel->id)
            ->assertOk()
            ->assertSee('Back')
            ->assertSee('Quick Order Status');

        // Instant JSON status update works cleanly
        $this->postJson('/admin/orders/'.$orderModel->id.'/status', [
            'order_status' => 'delivered',
            'payment_status' => 'paid',
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order_status', 'delivered')
            ->assertJsonPath('payment_status', 'paid');

        $this->assertDatabaseHas('orders', [
            'id' => $orderModel->id,
            'order_status' => 'delivered',
        ]);

        // Deleting order removes it and its items
        $this->delete('/admin/orders/'.$orderModel->id)->assertRedirect();
        $this->assertDatabaseMissing('orders', ['id' => $orderModel->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $orderModel->id]);
    }
}

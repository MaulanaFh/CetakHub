<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UiPresentationTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([Role::Owner, ['customers.index', 'materials.index', 'stock-movements.index', 'production.index', 'reports.orders', 'users.index']])]
    #[TestWith([Role::Admin, ['customers.index', 'materials.index', 'stock-movements.index', 'production.index', 'reports.orders', 'users.index']])]
    #[TestWith([Role::Designer, []])]
    #[TestWith([Role::Inventory, ['materials.index', 'stock-movements.index', 'reports.stock']])]
    #[TestWith([Role::Production, ['materials.index', 'stock-movements.index', 'production.index', 'reports.production']])]
    public function test_sidebar_and_dashboard_actions_follow_each_role(Role $role, array $modules): void
    {
        $actor = User::factory()->create(['role' => $role->value]);
        $dashboard = $this->actingAs($actor)->get(route('dashboard'))->assertOk();
        $html = $this->html($dashboard);

        $links = [];
        foreach ($html->query('//nav[@aria-label="Menu utama"]//a') as $link) {
            $links[] = $link->getAttribute('href');
        }
        $allowed = array_map(fn (string $name): string => route($name), ['dashboard', 'orders.index', 'password.edit', ...$modules]);
        $this->assertEqualsCanonicalizing($allowed, $links);
        $this->assertSame(route('dashboard'), $html->evaluate('string(//nav[@aria-label="Menu utama"]//a[@aria-current="page"]/@href)'));
        $this->assertSame('app-sidebar', $html->evaluate('string(//button[@data-menu-toggle]/@aria-controls)'));
        $this->assertSame($role->label(), trim($html->evaluate('string(//header//span[@data-status="'.$role->value.'"])')));

        if ($role === Role::Admin) {
            $dashboard->assertSee(route('orders.create'));
        } else {
            $dashboard->assertDontSee(route('orders.create'));
        }

        $orders = $this->get(route('orders.index'))->assertOk();
        $this->assertSame(route('orders.index'), $this->html($orders)->evaluate('string(//nav[@aria-label="Menu utama"]//a[@aria-current="page"]/@href)'));
    }

    public function test_order_badges_use_enum_text_and_distinguish_the_current_step_and_empty_state(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get(route('orders.index'))->assertOk()
            ->assertSee('class="empty-state"', false)
            ->assertSee('Tidak ada pesanan dalam daftar ini.');

        $order = app(CustomerOrderLifecycle::class)->createOrder(Customer::factory()->create()->id, $admin, [
            'title' => 'Pesanan uji tampilan',
            'description' => 'Spesifikasi sintetis',
            'quantity' => 1,
            'deadline' => today()->toDateString(),
        ]);

        $html = $this->html($this->get(route('orders.show', $order))->assertOk());
        $this->assertSame(OrderStatus::Pending->label(), trim($html->evaluate('string(//main//span[@data-status="pending"])')));
        $current = $html->query('//ol[@aria-label="Alur pesanan"]/li[@aria-current="step"]');
        $this->assertCount(1, $current);
        $this->assertStringContainsString(OrderStatus::Pending->label(), $current->item(0)->textContent);

        $tones = ['slate', 'violet', 'indigo', 'amber', 'cyan', 'blue', 'green', 'red'];
        foreach (OrderStatus::cases() as $index => $status) {
            $badge = Blade::render('<x-badge :status="$status" />', ['status' => $status], deleteCachedView: true);
            $this->assertStringContainsString('data-tone="'.$tones[$index].'"', $badge);
            $this->assertStringContainsString('data-status="'.$status->value.'"', $badge);
            $this->assertStringContainsString($status->label(), $badge);
        }
    }

    public function test_form_feedback_keeps_old_input_and_connects_validation_errors_to_controls(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('customers.create'))
            ->post(route('customers.store'), ['name' => 'Pelanggan uji', 'phone' => ['bukan skalar']])
            ->assertRedirectToRoute('customers.create')->assertSessionHasErrors('phone');

        $form = $this->get(route('customers.create'))->assertOk()->assertSee('Periksa pesan pada formulir');
        $html = $this->html($form);
        $this->assertSame('Pelanggan uji', $html->evaluate('string(//input[@id="name"]/@value)'));
        $this->assertSame('', $html->evaluate('string(//input[@id="phone"]/@value)'));
        $this->assertSame('error-phone', $html->evaluate('string(//input[@id="phone" and @aria-invalid="true"]/@aria-describedby)'));
        $this->assertNotSame('', trim($html->evaluate('string(//*[@id="error-phone"])')));
        $this->assertSame(1.0, $html->evaluate('count(//label[@for="phone"])'));
    }

    public function test_flash_and_public_error_pages_render_without_disclosing_exception_messages(): void
    {
        config(['app.debug' => false]);
        Route::get('/ui-test-expired', fn () => abort(419, 'sensitive-test-message'));
        Route::get('/ui-test-error', fn () => throw new \RuntimeException('sensitive-test-message'));
        $this->actingAs(User::factory()->create(['role' => Role::Designer->value]));

        $flash = $this->withSession(['success' => 'Umpan balik uji'])->get(route('dashboard'))->assertOk();
        $this->assertStringContainsString('Umpan balik uji', $this->html($flash)->evaluate('string(//div[@role="status"])'));

        foreach ([
            [route('customers.index'), 403, 'Akses ditolak'],
            ['/ui-test-not-found', 404, 'Halaman tidak ditemukan'],
            ['/ui-test-expired', 419, 'Sesi kedaluwarsa'],
            ['/ui-test-error', 500, 'Terjadi kesalahan'],
        ] as [$path, $status, $title]) {
            $this->get($path)->assertStatus($status)->assertSee($title)->assertSee(route('home'))
                ->assertDontSee('sensitive-test-message');
        }
    }

    public function test_asset_manifest_and_missing_build_fallback_keep_forms_available(): void
    {
        $public = Storage::fake('ui-test-public');
        $this->app->usePublicPath($public->path(''));

        $this->get(route('login'))->assertOk()
            ->assertSee('Masuk ke CetakHub')->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="_token"', false)->assertDontSee('/build/assets/');

        $public->put('build/manifest.json', json_encode([
            'resources/css/app.css' => ['file' => 'assets/test-app.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
            'resources/js/ui.js' => ['file' => 'assets/test-ui.js', 'src' => 'resources/js/ui.js', 'isEntry' => true],
        ], JSON_THROW_ON_ERROR));

        $this->get(route('login'))->assertOk()
            ->assertSee('/build/assets/test-app.css')->assertSee('/build/assets/test-ui.js');
    }

    private function html(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="utf-8"?>'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}

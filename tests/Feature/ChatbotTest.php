<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\LokasiMangkal;
use App\Models\Menu;
use App\Models\Rute;
use App\Models\RuteDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.openrouter.api_key' => 'test-openrouter-key',
            'services.openrouter.base_url' => 'https://openrouter.ai/api/v1',
            'services.openrouter.default_model' => 'openrouter/free',
        ]);
    }

    public function test_guest_cannot_access_chatbot_endpoint(): void
    {
        $response = $this->postJson(route('chatbot.message'), [
            'message' => 'Halo BrewSpot AI',
        ]);

        $response->assertUnauthorized();
    }

    public function test_owner_sees_chatbot_widget_and_model_selector_on_dashboard(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('owner.dashboard'));

        $response->assertOk();
        $response->assertSee('Brew.AI', false);
        $response->assertSee('brewai-svg', false);
        $response->assertSee('bsFsSidebar', false);
        $response->assertSee('bsHeroWelcome', false);
        $response->assertSee('bsFsHistorySearch', false);
        $response->assertSee('bsChatHistoryDrawer', false);
        $response->assertSee('bsChatHistoryBtn', false);
        $response->assertSee('bsChatModelSelect', false);
        $response->assertSee('openrouter/free', false);
        $response->assertSee('google/gemma-4-31b-it:free', false);
    }

    public function test_driver_sees_chatbot_widget_with_driver_quick_prompts(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'is_active' => true,
        ]);

        $response = $this->actingAs($driver)->get(route('driver.dashboard'));

        $response->assertOk();
        $response->assertSee('Brew.AI', false);
        $response->assertSee('bsFsSidebar', false);
        $response->assertSee('bsHeroWelcome', false);
        $response->assertSee('bsChatHistoryDrawer', false);
        $response->assertSee('Apa rute dan titik mangkal saya hari ini?', false);
    }

    public function test_owner_can_send_message_with_selected_model_and_live_context(): void
    {
        $owner = User::factory()->create([
            'name' => 'Pemilik BrewSpot',
            'role' => 'owner',
            'is_active' => true,
        ]);

        Menu::create([
            'nama_menu' => 'Kopi Susu Gula Aren',
            'deskripsi' => 'Kopi susu favorit',
            'harga' => 14000,
            'kategori' => 'kopi',
            'is_active' => true,
        ]);

        BahanBaku::create([
            'nama_bahan' => 'Biji Kopi Arabika',
            'stok' => 2,
            'stok_minimum' => 5,
            'satuan' => 'kg',
            'harga_satuan' => 150000,
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'google/gemma-4-31b-it:free',
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Stok Biji Kopi Arabika saat ini menipis (2 kg dari minimum 5 kg).',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($owner)->postJson(route('chatbot.message'), [
            'message' => 'Bahan baku apa yang menipis?',
            'model' => 'google/gemma-4-31b-it:free',
            'history' => [
                ['role' => 'user', 'content' => 'Halo'],
                ['role' => 'assistant', 'content' => 'Halo! Ada yang bisa dibantu seputar BrewSpot?'],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'model' => 'google/gemma-4-31b-it:free',
                'model_label' => 'Google Gemma 4 31B',
            ]);

        Http::assertSent(function ($request) {
            $body = $request->data();
            $systemPrompt = $body['messages'][0]['content'] ?? '';

            return $body['model'] === 'google/gemma-4-31b-it:free'
                && str_contains($systemPrompt, 'Biji Kopi Arabika')
                && str_contains($systemPrompt, 'Kopi Susu Gula Aren')
                && str_contains($systemPrompt, 'Pertanyaan OOT');
        });
    }

    public function test_driver_context_only_contains_driver_scope_and_unknown_model_falls_back(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $driver = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'driver', 'is_active' => true]);

        BahanBaku::create([
            'nama_bahan' => 'Rahasia Stok Owner',
            'stok' => 1,
            'stok_minimum' => 10,
            'satuan' => 'kg',
        ]);

        $lokasi = LokasiMangkal::create([
            'nama_lokasi' => 'Area Kampus',
            'alamat' => 'Jl. Kampus No. 1',
            'is_active' => true,
        ]);

        $rute = Rute::create([
            'owner_id' => $owner->id,
            'driver_id' => $driver->id,
            'nama_rute' => 'Rute Pagi Kampus',
            'tanggal_berlaku' => now()->toDateString(),
            'status' => 'aktif',
        ]);

        RuteDetail::create([
            'rute_id' => $rute->id,
            'lokasi_mangkal_id' => $lokasi->id,
            'urutan' => 1,
            'jam_rencana_mulai' => '08:00:00',
            'jam_rencana_selesai' => '11:00:00',
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [
                    ['message' => ['role' => 'assistant', 'content' => 'Rute Anda hari ini: Rute Pagi Kampus di Area Kampus.']],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($driver)->postJson(route('chatbot.message'), [
            'message' => 'Apa rute saya hari ini?',
            'model' => 'openai/gpt-4o-paid-unauthorized',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        Http::assertSent(function ($request) {
            $body = $request->data();
            $systemPrompt = $body['messages'][0]['content'] ?? '';

            return $body['model'] === 'openrouter/free'
                && str_contains($systemPrompt, 'Rute Pagi Kampus')
                && str_contains($systemPrompt, 'Area Kampus')
                && ! str_contains($systemPrompt, 'Rahasia Stok Owner');
        });
    }

    public function test_openrouter_rate_limit_returns_friendly_error(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        $response = $this->actingAs($owner)->postJson(route('chatbot.message'), [
            'message' => 'Halo',
            'model' => 'google/gemma-4-31b-it:free',
        ]);

        $response->assertStatus(429)
            ->assertJson(['success' => false]);
    }

    public function test_specific_model_rate_limit_falls_back_to_openrouter_free(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limit exceeded']], 429)
                ->push([
                    'model' => 'recursive/flint-v1.1:free',
                    'choices' => [
                        ['message' => ['role' => 'assistant', 'content' => 'Penjualan bulan ini aman.']],
                    ],
                ], 200),
        ]);

        $response = $this->actingAs($owner)->postJson(route('chatbot.message'), [
            'message' => 'Ringkasan penjualan',
            'model' => 'google/gemma-4-31b-it:free',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'model' => 'recursive/flint-v1.1:free',
                'model_label' => 'Auto (Best Free Model) (Fallback)',
            ]);
    }
}


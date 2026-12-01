<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_can_submit_testimonial_and_it_is_saved(): void
    {
        $response = $this->postJson(route('api.testimonials.store'), [
            'nama' => 'Andi Pratama',
            'rating' => 4,
            'ulasan' => 'Prosesnya cepat dan mudah.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('testimonial.nama', 'Andi Pratama')
            ->assertJsonPath('testimonial.rating', 4);
        $this->assertDatabaseHas('testimonials', [
            'nama' => 'Andi Pratama',
            'rating' => 4,
            'ulasan' => 'Prosesnya cepat dan mudah.',
            'status' => Testimonial::STATUS_APPROVED,
        ]);
    }

    public function test_authenticated_user_name_is_used_when_blank(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($user)->postJson(route('api.testimonials.store'), [
            'nama' => '',
            'rating' => 5,
            'ulasan' => 'Sangat membantu.',
        ])->assertCreated();

        $this->assertDatabaseHas('testimonials', [
            'user_id' => $user->id,
            'nama' => 'Budi Santoso',
        ]);
    }

    public function test_submitted_testimonial_is_visible_on_landing_page(): void
    {
        Testimonial::create([
            'nama' => 'Siti Aminah',
            'rating' => 5,
            'ulasan' => 'Ulasan yang tidak boleh muncul.',
            'status' => Testimonial::STATUS_PENDING,
        ]);

        $this->get('/')->assertOk()->assertDontSee('Ulasan yang tidak boleh muncul.');

        $this->postJson(route('api.testimonials.store'), [
            'nama' => 'Rina',
            'rating' => 5,
            'ulasan' => 'Ulasan baru dari pengguna.',
        ])->assertCreated();

        $this->get('/')->assertOk()->assertSee('Ulasan baru dari pengguna.');
    }

    public function test_hidden_testimonial_is_not_visible_on_landing_page(): void
    {
        Testimonial::create([
            'nama' => 'Rahasia',
            'rating' => 1,
            'ulasan' => 'Ulasan tersembunyi.',
            'status' => Testimonial::STATUS_HIDDEN,
        ]);

        $this->get('/')->assertOk()->assertDontSee('Ulasan tersembunyi.');
    }

    public function test_rejects_invalid_rating(): void
    {
        $this->postJson(route('api.testimonials.store'), [
            'rating' => 9,
            'ulasan' => 'Ulasan.',
        ])->assertStatus(422);
    }
}

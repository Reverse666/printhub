<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_rute_web_tidak_ditemukan_mengembalikan_404_json(): void
    {
        $this->getJson('/tidak-ada')
            ->assertStatus(404)
            ->assertJson(['success' => false]);
    }
}

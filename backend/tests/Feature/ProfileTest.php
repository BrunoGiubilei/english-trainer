<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_is_created_on_first_read(): void
    {
        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('name', null);

        $this->assertDatabaseCount('profiles', 1);
    }

    public function test_profile_can_be_updated(): void
    {
        $this->putJson('/api/profile', [
            'name' => 'Alex',
            'headline' => 'Backend developer',
            'location' => 'Recife, Brazil',
            'years_experience' => 8,
            'english_level' => 'intermediate',
            'personal_intro' => 'Hi, I am Alex.',
        ])->assertOk()->assertJsonPath('name', 'Alex');

        $this->getJson('/api/profile')
            ->assertJsonPath('headline', 'Backend developer')
            ->assertJsonPath('years_experience', 8);
    }

    public function test_profile_validates_fields(): void
    {
        $this->putJson('/api/profile', ['years_experience' => 99])->assertStatus(422);
    }
}

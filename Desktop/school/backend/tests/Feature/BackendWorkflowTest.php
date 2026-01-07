<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use App\Jobs\AnalyzeDocumentJob;
use App\Models\User;

class BackendWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use RefreshDatabase;

    public function test_register_and_login()
    {
        // Create a user and generate a personal access token programmatically
        $user = User::factory()->create();

        $token = $user->createToken('test-token')->plainTextToken;

        $this->assertIsString($token);
    }

    public function test_upload_dispatches_analyze_job()
    {
        Bus::fake();
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->post('/api/documents/upload', [
            'document' => $file,
            'type' => 'bac',
            'document_type' => 'BAC'
        ], ['Authorization' => 'Bearer ' . $token]);

        $response->assertStatus(201)->assertJson(['success' => true]);

        Bus::assertDispatched(AnalyzeDocumentJob::class);
    }

    public function test_link_distributor()
    {
        $distributor = User::factory()->create();
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/link-distributor', ['distributeur_id' => $distributor->id])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'distributeur_id' => $distributor->id]);
    }
}

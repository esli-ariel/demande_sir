<?php

use App\Models\Demande;
use App\Models\DemandePieceJointe;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

uses(Tests\TestCase::class);
require_once __DIR__.'/../Support/WorkspaceDatabase.php';

beforeEach(function () {
    $this->admin = \Tests\Support\resetWorkspaceDatabase();
    Storage::fake('local');
    Storage::disk('local')->put('demandes/doc.pdf', 'contenu');
    $this->owner = User::factory()->create();
    $this->owner->assignRole('demandeur');
    $demande = Demande::create(['user_id' => $this->owner->id, 'nom' => 'Test', 'structure' => 'S', 'objet_modif' => 'O', 'date_creation' => now(), 'statut' => 'brouillon']);
    $this->demande = $demande;
    $this->piece = DemandePieceJointe::create(['demande_id' => $demande->id, 'uploaded_by' => $this->owner->id, 'chemin_fichier' => 'demandes/doc.pdf', 'type_document' => 'pdf']);
});

it('serves an attachment only to users allowed to view its DMA', function () {
    $this->get(route('pieces.show', $this->piece))->assertRedirect(route('login'));

    $other = User::factory()->create();
    $other->assignRole('demandeur');
    $this->actingAs($other)->get(route('pieces.show', $this->piece))->assertForbidden();

    $response = $this->actingAs($this->owner)->get(route('pieces.show', $this->piece))->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->streamedContent())->toBe('contenu');
    $this->actingAs($this->admin)->get(route('pieces.show', $this->piece))->assertOk();
});

it('removes the stored files when a draft is deleted', function () {
    $this->actingAs($this->owner)->delete(route('demandes.destroy', $this->demande))->assertRedirect();
    Storage::disk('local')->assertMissing('demandes/doc.pdf');
});

<?php

use App\Models\Demande;
use App\Models\User;
use Spatie\Permission\Models\Role;

uses(Tests\TestCase::class);
require_once __DIR__.'/../Support/WorkspaceDatabase.php';

beforeEach(function () {
    \Tests\Support\resetWorkspaceDatabase();
    foreach (['controle_avancee', 'service_technique'] as $role) Role::findOrCreate($role, 'web');
    $make = function (string $role) {
        $user = User::factory()->create(['password' => 'test-password']);
        $user->assignRole($role);
        return $user;
    };
    [$this->owner, $this->control, $this->agent] = array_map($make, ['demandeur', 'controle_avancee', 'service_technique']);
    $this->demande = Demande::create(['user_id' => $this->owner->id, 'nom' => 'T', 'structure' => 'S', 'objet_modif' => 'O', 'date_creation' => now(), 'date_debut' => '2026-11-01', 'statut' => 'terminee_agent']);
    $this->sign = ['password' => 'test-password', 'visa_confirmation' => 1];
});

it('needs the control visa before the requester visa', function () {
    $receipt = ['password' => 'test-password', 'confirmation_reception' => 1];
    $this->actingAs($this->owner)->post(route('demandes.receptionner', $this->demande), $receipt)->assertForbidden();
    $this->actingAs($this->control)->post(route('demandes.cloturer', $this->demande), $this->sign + ['analyse' => 'Conforme'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('demandes.receptionner', $this->demande), $receipt)->assertSessionHasNoErrors();
    expect($this->demande->fresh()->statut)->toBe('cloturee_receptionnee');
});

it('lets only the control send the work back, with a reason', function () {
    $url = route('demandes.refuser_reception', $this->demande);
    $this->actingAs($this->owner)->post($url, $this->sign + ['analyse' => 'x'])->assertForbidden();
    $this->actingAs($this->control)->post($url, $this->sign)->assertSessionHasErrors('analyse');
    $this->actingAs($this->control)->post($url, $this->sign + ['analyse' => 'Vanne non conforme'])->assertSessionHasNoErrors();
    expect($this->demande->fresh()->statut)->toBe('en_cours_traitement')
        ->and($this->agent->notifications()->count())->toBe(1);
    $this->actingAs($this->agent)->get(route('demandes.show', $this->demande))->assertOk()->assertSee('Terminer les travaux');
    $this->post(route('travaux.terminer', $this->demande), $this->sign + ['date_fin' => '2026-11-03', 'travaux_realises' => 'Corrigé'])->assertSessionHasNoErrors();
    $this->actingAs($this->control)->post(route('demandes.cloturer', $this->demande), $this->sign + ['analyse' => 'Conforme'])->assertSessionHasNoErrors();
    expect($this->demande->fresh()->statut)->toBe('cloturee');
});

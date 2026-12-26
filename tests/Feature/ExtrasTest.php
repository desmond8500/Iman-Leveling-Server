<?php

use App\Models\ApiToken;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->token = ApiToken::issueFor($this->user);
});

it('exige une authentification', function () {
    $this->getJson('/api/extras')->assertUnauthorized();
    $this->putJson('/api/extras', ['data' => ['names' => ['placed' => [1]]]])->assertUnauthorized();
});

it('répond 401, et non 500, à un navigateur sans compte', function () {
    $this->get('/api/extras', ['Accept' => 'text/html'])->assertUnauthorized()->assertJsonStructure(['message']);
});

it('répond `null` quand rien n\'est encore enregistré', function () {
    $this->withToken($this->token)->getJson('/api/extras')->assertOk()->assertExactJson(['data' => null, 'updated_at' => null]);
});

it('relit les sections à l\'identique, objets vides compris', function () {
    $data = '{"names":{"placed":[1,2],"weak":{},"seen":{"1":"2026-12-25"}},"reading":{"months":{"2026-12":{"1":[[1,7]]}},"bookmark":null}}';
    $this->withToken($this->token)
        ->call('PUT', '/api/extras', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token, 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{"data":'.$data.'}')
        ->assertOk();

    $body = $this->withToken($this->token)->getJson('/api/extras')->assertOk()->getContent();
    expect(json_encode(json_decode($body)->data))->toBe($data);
});

it('garde les sections qui ne sont pas envoyées, sans doublon', function () {
    $this->withToken($this->token)->putJson('/api/extras', ['data' => ['names' => ['placed' => [1]], 'arabic' => ['xp' => 10]]])->assertOk();
    $this->withToken($this->token)->putJson('/api/extras', ['data' => ['arabic' => ['xp' => 25]]])->assertOk();

    $this->withToken($this->token)->getJson('/api/extras')
        ->assertJsonPath('data.names.placed', [1])
        ->assertJsonPath('data.arabic.xp', 25);
    $this->assertDatabaseCount('extras', 1);
});

it('ne mélange pas les comptes', function () {
    $this->withToken($this->token)->putJson('/api/extras', ['data' => ['arabic' => ['xp' => 10]]])->assertOk();
    $other = ApiToken::issueFor(User::factory()->create());
    $this->withToken($other)->getJson('/api/extras')->assertOk()->assertJsonPath('data', null);
});

it('refuse les formes invalides et les données trop grandes', function (mixed $data) {
    $this->withToken($this->token)->putJson('/api/extras', ['data' => $data])->assertUnprocessable()->assertJsonStructure(['message']);
})->with([
    'texte' => ['bonjour'],
    'absent' => [null],
    'liste' => [[1, 2]],
    'section non objet' => [['names' => 'x']],
    'nom de section invalide' => [['../x' => ['a' => 1]]],
    'trop grand' => [fn () => ['names' => ['x' => str_repeat('a', 1_000_001)]]],
]);

<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Cors;

/**
 * The HTTP contract end to end: routes, filters, controller, service, model
 * and the "tests" database, migrated fresh for every test.
 *
 * @internal
 */
final class UsersApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate   = true;
    protected $refresh   = true;
    protected $namespace = 'App';

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ada',
            'last_name'  => 'Lovelace',
            'email'      => 'ada@example.com',
            'gender'     => 'female',
            'telephone'  => '+441234567890',
            'age'        => 36,
        ], $overrides);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function existingUser(array $overrides = []): int
    {
        return (int) model(UserModel::class)->insert(self::payload($overrides));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function sendJson(string $method, string $path, array $data): TestResponse
    {
        return $this->withBodyFormat('json')->call($method, $path, $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function decoded(TestResponse $result): array
    {
        return json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    // Required 1: POST valid -> 201 and the row exists.
    public function testCreateReturns201AndStoresTheUser(): void
    {
        $result = $this->sendJson('post', 'users', self::payload(['email' => ' Ada@Example.COM ']));

        $result->assertStatus(201);
        $user = $this->decoded($result)['data'];
        $this->assertIsInt($user['id']);
        $this->assertSame('ada@example.com', $user['email']);
        $this->assertSame(36, $user['age']);
        $result->assertHeader('Location', base_url('users/' . $user['id']));
        $this->seeInDatabase('users', ['id' => $user['id'], 'email' => 'ada@example.com']);
    }

    // Required 2: POST duplicate email -> 422 with errors.email.
    public function testCreateWithDuplicateEmailReturns422OnEmail(): void
    {
        $this->existingUser(['email' => 'ada@example.com']);

        $result = $this->sendJson('post', 'users', self::payload(['email' => 'ADA@example.com']));

        $result->assertStatus(422);
        $result->assertJSONExact(['errors' => ['email' => 'This email is already registered.']]);
        $this->seeNumRecords(1, 'users', []);
    }

    public function testCreateWithMissingFieldsReturns422ForEachField(): void
    {
        $result = $this->sendJson('post', 'users', ['first_name' => 'Ada']);

        $result->assertStatus(422);
        $this->assertEqualsCanonicalizing(
            ['last_name', 'email', 'gender', 'age'],
            array_keys($this->decoded($result)['errors']),
        );
    }

    public function testListReturnsAllUsersInADataEnvelope(): void
    {
        $this->existingUser(['email' => 'a@example.com']);
        $this->existingUser(['email' => 'b@example.com']);

        $result = $this->get('users');

        $result->assertStatus(200);
        $this->assertSame(['a@example.com', 'b@example.com'], array_column($this->decoded($result)['data'], 'email'));
    }

    public function testShowReturnsTheUser(): void
    {
        $id = $this->existingUser();

        $result = $this->get('users/' . $id);

        $result->assertStatus(200);
        $result->assertJSONFragment(['data' => ['id' => $id, 'email' => 'ada@example.com', 'age' => 36]]);
    }

    // Required 3: GET unknown id -> 404.
    public function testShowUnknownUserReturns404(): void
    {
        $result = $this->get('users/999');

        $result->assertStatus(404);
        $result->assertJSONExact(['error' => 'User not found']);
    }

    public function testShowNonCanonicalIdReturns404(): void
    {
        $id = $this->existingUser();

        $this->get('users/0' . $id)->assertStatus(404);
        $this->get('users/abc')->assertStatus(404);
    }

    // Required 4: PUT keeping the user's own email -> 200 (the {id} placeholder bug).
    public function testUpdateKeepingOwnEmailReturns200(): void
    {
        $id = $this->existingUser();

        $result = $this->sendJson('put', 'users/' . $id, self::payload(['first_name' => 'Augusta']));

        $result->assertStatus(200);
        $result->assertJSONFragment(['data' => ['id' => $id, 'first_name' => 'Augusta', 'email' => 'ada@example.com']]);
    }

    public function testUpdateToAnotherUsersEmailReturns422(): void
    {
        $this->existingUser(['email' => 'taken@example.com']);
        $id = $this->existingUser();

        $result = $this->sendJson('put', 'users/' . $id, self::payload(['email' => 'taken@example.com']));

        $result->assertStatus(422);
        $result->assertJSONExact(['errors' => ['email' => 'This email is already registered.']]);
    }

    public function testUpdateUnknownUserReturns404(): void
    {
        $result = $this->sendJson('put', 'users/999', self::payload());

        $result->assertStatus(404);
        $result->assertJSONExact(['error' => 'User not found']);
    }

    // Required 5: DELETE -> 204, then GET -> 404.
    public function testDeleteReturns204ThenTheUserIsGone(): void
    {
        $id = $this->existingUser();

        $deleted = $this->delete('users/' . $id);

        $deleted->assertStatus(204);
        $this->assertSame('', (string) $deleted->response()->getBody());
        $this->get('users/' . $id)->assertStatus(404);
        $this->dontSeeInDatabase('users', ['id' => $id]);
    }

    public function testDeleteUnknownUserReturns404(): void
    {
        $this->delete('users/999')->assertStatus(404);
    }

    public function testPreflightFromTheFrontendOriginIsAllowed(): void
    {
        // Set here rather than relying on the developer's .env.
        config(Cors::class)->default['allowedOrigins'] = ['http://localhost:5173'];

        $result = $this->withHeaders([
            'Origin'                         => 'http://localhost:5173',
            'Access-Control-Request-Method'  => 'PUT',
            'Access-Control-Request-Headers' => 'content-type',
        ])->options('users/1');

        $result->assertStatus(204);
        $result->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
        $this->assertStringContainsString('PUT', $result->response()->getHeaderLine('Access-Control-Allow-Methods'));
    }
}

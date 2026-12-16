<?php

declare(strict_types=1);

use App\Exceptions\UserNotFoundException;
use App\Exceptions\UserValidationException;
use App\Models\UserModel;
use App\Services\UserService;
use App\Validation\UserRules;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Runs against the "tests" database group, migrated fresh for every test.
 *
 * @internal
 */
final class UserServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = true;
    protected $refresh   = true;
    // The default, Tests\Support, would run CI4's example migrations instead of ours.
    protected $namespace = 'App';

    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new UserService();
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function validInput(array $overrides = []): array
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

    public function testCreateNormalisesInputAndReturnsTheSavedUser(): void
    {
        $user = $this->service->create(self::validInput([
            'first_name' => '  Ada ',
            'email'      => ' Ada@Example.COM ',
            'age'        => '36',
        ]));

        $this->assertIsInt($user['id']);
        $this->assertSame('Ada', $user['first_name']);
        $this->assertSame('ada@example.com', $user['email']);
        $this->assertSame(36, $user['age']);
        $this->assertNotNull($user['created_at']);
        $this->seeInDatabase('users', ['id' => $user['id'], 'email' => 'ada@example.com']);
    }

    public function testCreateStoresBlankOrMissingTelephoneAsNull(): void
    {
        $blank   = $this->service->create(self::validInput(['telephone' => '   ']));
        $missing = self::validInput(['email' => 'other@example.com']);
        unset($missing['telephone']);
        $omitted = $this->service->create($missing);

        $this->assertNull($blank['telephone']);
        $this->assertNull($omitted['telephone']);
    }

    public function testCreateIgnoresFieldsOutsideTheSpec(): void
    {
        $user = $this->service->create(self::validInput(['id' => 999, 'is_admin' => true]));

        $this->assertNotSame(999, $user['id']);
        $this->assertArrayNotHasKey('is_admin', $user);
    }

    public function testCreateAcceptsNamesWithApostrophesHyphensSpacesAndAccents(): void
    {
        $user = $this->service->create(self::validInput([
            'first_name' => 'Mary-Jane',
            'last_name'  => "O'Keefe de la Peña",
        ]));

        $this->assertSame("O'Keefe de la Peña", $user['last_name']);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function invalidInputProvider(): iterable
    {
        $withoutFirstName = self::validInput();
        unset($withoutFirstName['first_name']);

        yield 'missing first name'       => ['first_name', $withoutFirstName];
        yield 'blank last name'          => ['last_name', self::validInput(['last_name' => '   '])];
        yield 'name with digit'          => ['first_name', self::validInput(['first_name' => 'Ada1'])];
        yield 'name starting with dash'  => ['first_name', self::validInput(['first_name' => '-Ada'])];
        yield 'name as array'            => ['first_name', self::validInput(['first_name' => ['Ada']])];
        yield 'name too long'            => ['last_name', self::validInput(['last_name' => str_repeat('a', 101)])];
        yield 'invalid email'            => ['email', self::validInput(['email' => 'not-an-email'])];
        yield 'gender wrong case'        => ['gender', self::validInput(['gender' => 'Male'])];
        yield 'gender unknown'           => ['gender', self::validInput(['gender' => 'robot'])];
        yield 'telephone with extension' => ['telephone', self::validInput(['telephone' => '555-1234 x123'])];
        yield 'telephone too short'      => ['telephone', self::validInput(['telephone' => '12'])];
        yield 'age zero'                 => ['age', self::validInput(['age' => 0])];
        yield 'age over 120'             => ['age', self::validInput(['age' => 121])];
        yield 'age decimal string'       => ['age', self::validInput(['age' => '34.5'])];
        yield 'age float'                => ['age', self::validInput(['age' => 34.5])];
        yield 'age negative'             => ['age', self::validInput(['age' => -5])];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('invalidInputProvider')]
    public function testCreateRejectsInvalidInputOnlyForTheFaultyField(string $field, array $input): void
    {
        $errors = $this->captureValidationErrors(fn () => $this->service->create($input));

        $this->assertSame([$field], array_keys($errors));
        $this->dontSeeInDatabase('users', ['email' => 'ada@example.com']);
    }

    public function testCreateRejectsDuplicateEmailRegardlessOfCase(): void
    {
        $this->service->create(self::validInput(['email' => 'foo@example.com']));

        $errors = $this->captureValidationErrors(
            fn () => $this->service->create(self::validInput(['email' => 'Foo@Example.com'])),
        );

        $this->assertSame(['email' => UserRules::DUPLICATE_EMAIL_MESSAGE], $errors);
    }

    public function testUpdateKeepingOwnEmailSucceeds(): void
    {
        $user = $this->service->create(self::validInput());

        $updated = $this->service->update($user['id'], self::validInput(['first_name' => 'Augusta']));

        $this->assertSame('Augusta', $updated['first_name']);
        $this->assertSame('ada@example.com', $updated['email']);
    }

    public function testUpdateToAnotherUsersEmailIsRejected(): void
    {
        $this->service->create(self::validInput(['email' => 'taken@example.com']));
        $user = $this->service->create(self::validInput());

        $errors = $this->captureValidationErrors(
            fn () => $this->service->update($user['id'], self::validInput(['email' => 'taken@example.com'])),
        );

        $this->assertSame(['email' => UserRules::DUPLICATE_EMAIL_MESSAGE], $errors);
    }

    public function testUpdateWithoutTelephoneClearsItBecausePutIsAFullReplacement(): void
    {
        $user  = $this->service->create(self::validInput());
        $input = self::validInput();
        unset($input['telephone']);

        $updated = $this->service->update($user['id'], $input);

        $this->assertNull($updated['telephone']);
    }

    public function testUpdateRequiresAllFields(): void
    {
        $user = $this->service->create(self::validInput());

        $errors = $this->captureValidationErrors(
            fn () => $this->service->update($user['id'], ['first_name' => 'Augusta']),
        );

        $this->assertEqualsCanonicalizing(['last_name', 'email', 'gender', 'age'], array_keys($errors));
    }

    public function testUpdateOfUnknownUserIsNotFoundEvenWithAnInvalidBody(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->service->update(999, ['email' => 'not-an-email']);
    }

    public function testFindOfUnknownUserIsNotFound(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->service->find(999);
    }

    public function testDeleteRemovesTheUser(): void
    {
        $user = $this->service->create(self::validInput());

        $this->service->delete($user['id']);

        $this->dontSeeInDatabase('users', ['id' => $user['id']]);
    }

    public function testDeleteOfUnknownUserIsNotFound(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->service->delete(999);
    }

    public function testListReturnsUsersOrderedById(): void
    {
        $first  = $this->service->create(self::validInput(['email' => 'a@example.com']));
        $second = $this->service->create(self::validInput(['email' => 'b@example.com']));

        $this->assertSame([$first['id'], $second['id']], array_column($this->service->list(), 'id'));
    }

    /**
     * DBDebug on (development) makes a failed write throw; off (production)
     * makes it return false. Both must still produce a 422-style error.
     *
     * @return iterable<string, array{bool}>
     */
    public static function dbDebugProvider(): iterable
    {
        yield 'DBDebug on (throws)'        => [true];
        yield 'DBDebug off (returns false)' => [false];
    }

    #[DataProvider('dbDebugProvider')]
    public function testCreateRaceOnEmailIsReportedAsValidationError(bool $dbDebug): void
    {
        $service = new UserService($this->racingModel($dbDebug, 'race@example.com'));

        $errors = $this->captureValidationErrors(
            fn () => $service->create(self::validInput(['email' => 'race@example.com'])),
        );

        $this->assertSame(['email' => UserRules::DUPLICATE_EMAIL_MESSAGE], $errors);
        $this->seeNumRecords(1, 'users', ['email' => 'race@example.com']);
    }

    #[DataProvider('dbDebugProvider')]
    public function testUpdateRaceOnEmailIsReportedAsValidationError(bool $dbDebug): void
    {
        $user    = $this->service->create(self::validInput());
        $service = new UserService($this->racingModel($dbDebug, 'race@example.com'));

        $errors = $this->captureValidationErrors(
            fn () => $service->update($user['id'], self::validInput(['email' => 'race@example.com'])),
        );

        $this->assertSame(['email' => UserRules::DUPLICATE_EMAIL_MESSAGE], $errors);
        $this->seeInDatabase('users', ['id' => $user['id'], 'email' => 'ada@example.com']);
    }

    /**
     * @return array<string, string>
     */
    private function captureValidationErrors(callable $action): array
    {
        try {
            $action();
        } catch (UserValidationException $exception) {
            return $exception->getErrors();
        }

        $this->fail('Expected a UserValidationException.');
    }

    /**
     * A model that loses a race: just before each write, a "rival request"
     * inserts a user with the same email, after validation has already passed.
     * It uses its own connection so DBDebug can differ from the shared one.
     */
    private function racingModel(bool $dbDebug, string $rivalEmail): UserModel
    {
        $config            = config(Database::class)->tests;
        $config['DBDebug'] = $dbDebug;
        $connection        = Database::connect($config, false);

        return new class ($connection, $rivalEmail) extends UserModel {
            public function __construct(ConnectionInterface $db, private readonly string $rivalEmail)
            {
                parent::__construct($db);
            }

            public function insert($row = null, bool $returnID = true)
            {
                $this->insertRival();

                return parent::insert($row, $returnID);
            }

            public function update($id = null, $row = null): bool
            {
                $this->insertRival();

                return parent::update($id, $row);
            }

            private function insertRival(): void
            {
                $this->db->table('users')->insert([
                    'first_name' => 'Rival',
                    'last_name'  => 'Request',
                    'email'      => $this->rivalEmail,
                    'gender'     => 'other',
                    'age'        => 30,
                ]);
            }
        };
    }
}

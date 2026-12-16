<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\UserNotFoundException;
use App\Exceptions\UserValidationException;
use App\Models\UserModel;
use App\Validation\UserRules;
use CodeIgniter\Database\Exceptions\DatabaseException;
use RuntimeException;
use Throwable;

/**
 * User business logic, free of HTTP so a CLI command or job can reuse it.
 * Every write goes: normalise -> validate -> persist.
 */
final class UserService
{
    private const FIELDS = ['first_name', 'last_name', 'email', 'gender', 'telephone', 'age'];

    private const MYSQL_DUPLICATE_KEY = 1062;

    public function __construct(private readonly UserModel $users = new UserModel())
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->users->orderBy('id')->findAll();
    }

    /**
     * @return array<string, mixed>
     */
    public function find(int $id): array
    {
        $user = $this->users->find($id);

        if ($user === null) {
            throw UserNotFoundException::forId($id);
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        $data = $this->normalise($input);
        $this->validate($data, UserRules::create());
        $data['age'] = (int) $data['age'];

        $id = $this->persist(fn () => $this->users->insert($data));

        return $this->find((int) $id);
    }

    /**
     * Full replacement (PUT): every required field must be sent.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function update(int $id, array $input): array
    {
        // A missing user is a 404 whatever the body says.
        $this->find($id);

        $data       = $this->normalise($input);
        $data['id'] = $id; // Fills the {id} placeholder in the unique-email rule.
        $this->validate($data, UserRules::update());

        unset($data['id']);
        $data['age'] = (int) $data['age'];

        $this->persist(fn () => $this->users->update($id, $data));

        return $this->find($id);
    }

    public function delete(int $id): void
    {
        $this->find($id);

        $this->persist(fn () => $this->users->delete($id));
    }

    /**
     * Keeps only known fields (so "id", timestamps or extra keys are ignored),
     * trims strings and lowercases the email. Non-strings are left untouched:
     * trim() on an array would be a TypeError (500); the strict validation
     * rules reject them cleanly instead (422).
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function normalise(array $input): array
    {
        $data = [];

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $input)) {
                $value        = $input[$field];
                $data[$field] = is_string($value) ? trim($value) : $value;
            }
        }

        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }

        // Optional field: blank or omitted means "no telephone". Always set so a
        // PUT without it clears the old number (full replacement).
        $telephone         = $data['telephone'] ?? null;
        $data['telephone'] = $telephone === '' ? null : $telephone;

        return $data;
    }

    /**
     * @param array<string, mixed>                                         $data
     * @param array<string, array{label: string, rules: list<string>}> $rules
     */
    private function validate(array $data, array $rules): void
    {
        // A fresh instance: the shared validation service keeps errors between runs.
        $validation = service('validation', null, false);
        $validation->setRules($rules, UserRules::messages());

        if (! $validation->run($data)) {
            throw new UserValidationException($validation->getErrors());
        }
    }

    /**
     * Runs a model write and turns a duplicate-key error into a validation
     * error. Two requests can both pass is_unique before either inserts; the
     * unique index then rejects the second. That failure arrives as an
     * exception when DBDebug is on, or as a false return when it is off
     * (production), so both paths are handled.
     *
     * @param callable(): mixed $write
     */
    private function persist(callable $write): mixed
    {
        try {
            $result = $write();
        } catch (DatabaseException $exception) {
            throw $this->translateDatabaseError((int) $exception->getCode(), $exception);
        }

        if ($result === false) {
            throw $this->translateDatabaseError($this->users->lastErrorCode());
        }

        return $result;
    }

    private function translateDatabaseError(int $code, ?Throwable $previous = null): Throwable
    {
        // email is the only unique column a client can set (id is auto-increment
        // and not in allowedFields), so a duplicate key always means the email.
        if ($code === self::MYSQL_DUPLICATE_KEY) {
            return new UserValidationException(['email' => UserRules::DUPLICATE_EMAIL_MESSAGE]);
        }

        return $previous ?? new RuntimeException("User could not be saved (database error {$code}).");
    }
}

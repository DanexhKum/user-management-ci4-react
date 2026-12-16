<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Exceptions\InvalidRequestBodyException;
use App\Exceptions\UserNotFoundException;
use App\Exceptions\UserValidationException;
use App\Services\UserService;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;
use stdClass;

/**
 * HTTP only: read the request, call UserService, map the result or exception
 * to a status code and our JSON shape. ResponseTrait's fail*() helpers are not
 * used because they wrap errors as {"status","error","messages"}.
 */
final class UsersController extends BaseController
{
    use ResponseTrait;

    // One resource, one URL: "7" is an id; "007", "0", "-1" and "abc" are not.
    private const CANONICAL_ID = '/^[1-9][0-9]*$/';

    public function __construct(private readonly UserService $users = new UserService())
    {
    }

    public function index(): ResponseInterface
    {
        return $this->respond(['data' => $this->users->list()], 200);
    }

    public function show(string $id): ResponseInterface
    {
        return $this->run(fn () => $this->respond(['data' => $this->users->find($this->parseId($id))], 200));
    }

    public function create(): ResponseInterface
    {
        return $this->run(function (): ResponseInterface {
            $user = $this->users->create($this->readBody());

            return $this->respond(['data' => $user], 201)
                ->setHeader('Location', base_url('users/' . $user['id']));
        });
    }

    public function update(string $id): ResponseInterface
    {
        return $this->run(fn () => $this->respond(
            ['data' => $this->users->update($this->parseId($id), $this->readBody())],
            200,
        ));
    }

    public function delete(string $id): ResponseInterface
    {
        return $this->run(function () use ($id): ResponseInterface {
            $this->users->delete($this->parseId($id));

            // respondDeleted() would be 200; the contract says 204 with no body.
            return $this->respondNoContent();
        });
    }

    /**
     * The single place where our exceptions become HTTP responses.
     * Anything else is left to CI4's handler (500, no details in production).
     *
     * @param callable(): ResponseInterface $action
     */
    private function run(callable $action): ResponseInterface
    {
        try {
            return $action();
        } catch (InvalidRequestBodyException $exception) {
            return $this->respond(['error' => $exception->getMessage()], 400);
        } catch (UserNotFoundException) {
            return $this->respond(['error' => 'User not found'], 404);
        } catch (UserValidationException $exception) {
            return $this->respond(['errors' => $exception->getErrors()], 422);
        }
    }

    /**
     * A non-canonical id can't name any user, so it is simply "not found".
     */
    private function parseId(string $id): int
    {
        if (preg_match(self::CANONICAL_ID, $id) !== 1) {
            throw UserNotFoundException::forInvalidId($id);
        }

        return (int) $id;
    }

    /**
     * Only a JSON object is a usable body. Malformed JSON would make getJSON()
     * throw into CI4's error handler (a 500 that, in development, dumps the
     * request and every .env value), so it becomes our own 400 here.
     *
     * @return array<string, mixed>
     */
    private function readBody(): array
    {
        try {
            // Decoded as objects first: with assoc=true, "{}" and "[]" would both be [].
            $decoded = $this->request->getJSON();
        } catch (HTTPException) {
            throw InvalidRequestBodyException::malformedJson();
        }

        if (! $decoded instanceof stdClass) {
            throw InvalidRequestBodyException::notAnObject();
        }

        return json_decode((string) $this->request->getBody(), true);
    }
}

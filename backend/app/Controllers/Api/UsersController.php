<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Exceptions\UserNotFoundException;
use App\Services\UserService;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;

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
        if (preg_match(self::CANONICAL_ID, $id) !== 1) {
            return $this->userNotFound();
        }

        try {
            return $this->respond(['data' => $this->users->find((int) $id)], 200);
        } catch (UserNotFoundException) {
            return $this->userNotFound();
        }
    }

    private function userNotFound(): ResponseInterface
    {
        return $this->respond(['error' => 'User not found'], 404);
    }
}

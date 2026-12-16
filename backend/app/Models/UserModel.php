<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persistence only. Validation lives in App\Validation\UserRules and business
 * rules in App\Services\UserService, so this model deliberately has no
 * $validationRules: one rule set, run once, in one place.
 */
class UserModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    // Mass-assignment whitelist: "id" and timestamps can never be set from input.
    protected $allowedFields = [
        'first_name',
        'last_name',
        'email',
        'gender',
        'telephone',
        'age',
    ];

    // MySQLi returns every column as a string; cast so the API sends numbers.
    protected array $casts = [
        'id'  => 'int',
        'age' => 'int',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * With DBDebug off (production) a failed write returns false instead of
     * throwing; this exposes the driver's error code (e.g. 1062) so the caller
     * can still tell a duplicate key from any other failure.
     */
    public function lastErrorCode(): int
    {
        return (int) $this->db->error()['code'];
    }
}

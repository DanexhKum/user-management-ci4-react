<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Enums\Gender;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;
use Faker\Factory;
use RuntimeException;

class UserSeeder extends Seeder
{
    private const USER_COUNT = 20;

    // Fixed seed: every run produces the same users, so bugs and screenshots are reproducible.
    private const FAKER_SEED = 20261217;

    public function run(): void
    {
        // This seeder truncates the table; never let it near real data.
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('UserSeeder must not run in production: it deletes all users.');
        }

        $faker = Factory::create('en_US');
        $faker->seed(self::FAKER_SEED);

        $users = [];

        for ($index = 0; $index < self::USER_COUNT; $index++) {
            $gender = $faker->randomElement(Gender::values());

            $users[] = [
                // Faker only knows gendered first names for male/female.
                'first_name' => $gender === Gender::Other->value
                    ? $faker->firstName()
                    : $faker->firstName($gender),
                'last_name' => $faker->lastName(),
                // example.com/org/net are reserved domains: no real inbox can receive mail.
                'email'  => $faker->unique()->safeEmail(),
                'gender' => $gender,
                // Fixed "+1" + 10 digits so seeded data passes the API's own
                // validation; ~30% of users have no telephone (NULL).
                'telephone' => $faker->optional(0.7)->numerify('+1##########'),
                'age'       => $faker->numberBetween(18, 85),
            ];
        }

        // Same seed means same emails every run, so clear the table first or
        // a second run would violate the unique email index.
        $this->db->table('users')->truncate();

        model(UserModel::class)->insertBatch($users);
    }
}

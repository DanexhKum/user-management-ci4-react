<?php

declare(strict_types=1);

namespace App\Validation;

use App\Enums\Gender;

/**
 * The single source of truth for user validation.
 *
 * Methods instead of constants because the gender list is computed from the
 * Gender enum, and PHP constants cannot call functions. Rules are arrays, not
 * "a|b" strings, so a "|" or "," inside a regex can never split a rule.
 */
final class UserRules
{
    // Starts with a letter; then letters (any language), accents, spaces, apostrophes, hyphens.
    private const NAME_PATTERN = '/^\p{L}[\p{L}\p{M}\' \-]*$/u';

    // Optional leading "+", then digits, spaces, brackets and hyphens.
    private const TELEPHONE_PATTERN = '/^\+?[0-9][0-9 ()\-]{5,28}$/';

    public const DUPLICATE_EMAIL_MESSAGE = 'This email is already registered.';

    /**
     * @return array<string, array{label: string, rules: list<string>}>
     */
    public static function create(): array
    {
        return [
            'first_name' => [
                'label' => 'First name',
                'rules' => ['required', 'max_length[100]', 'regex_match[' . self::NAME_PATTERN . ']'],
            ],
            'last_name' => [
                'label' => 'Last name',
                'rules' => ['required', 'max_length[100]', 'regex_match[' . self::NAME_PATTERN . ']'],
            ],
            'email' => [
                'label' => 'Email',
                'rules' => ['required', 'max_length[255]', 'valid_email', 'is_unique[users.email]'],
            ],
            'gender' => [
                'label' => 'Gender',
                'rules' => ['required', 'in_list[' . implode(',', Gender::values()) . ']'],
            ],
            'telephone' => [
                'label' => 'Telephone',
                'rules' => ['permit_empty', 'max_length[30]', 'regex_match[' . self::TELEPHONE_PATTERN . ']'],
            ],
            'age' => [
                'label' => 'Age',
                'rules' => ['required', 'is_natural_no_zero', 'less_than_equal_to[120]'],
            ],
        ];
    }

    /**
     * PUT is a full replacement, so every create rule still applies. The email
     * check ignores the user's own row; CI4 fills {id} from the validated data
     * and refuses to do so unless "id" has rules of its own.
     *
     * @return array<string, array{label: string, rules: list<string>}>
     */
    public static function update(): array
    {
        $rules = self::create();

        $rules['email']['rules'] = ['required', 'max_length[255]', 'valid_email', 'is_unique[users.email,id,{id}]'];
        $rules['id']             = ['label' => 'ID', 'rules' => ['required', 'is_natural_no_zero']];

        return $rules;
    }

    /**
     * Custom messages only where CI4's default text would be unclear.
     *
     * @return array<string, array<string, string>>
     */
    public static function messages(): array
    {
        $nameMessage = '{field} may only contain letters, spaces, apostrophes and hyphens, and must start with a letter.';

        return [
            'first_name' => ['regex_match' => $nameMessage],
            'last_name'  => ['regex_match' => $nameMessage],
            'email'      => ['is_unique' => self::DUPLICATE_EMAIL_MESSAGE],
            'gender'     => ['in_list' => 'Gender must be one of: ' . implode(', ', Gender::values()) . '.'],
            'telephone'  => ['regex_match' => 'Telephone may only contain digits, spaces, brackets, hyphens and a leading +.'],
            'age'        => [
                'is_natural_no_zero'  => 'Age must be a whole number between 1 and 120.',
                'less_than_equal_to'  => 'Age must be a whole number between 1 and 120.',
            ],
        ];
    }
}

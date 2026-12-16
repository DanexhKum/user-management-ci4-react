import { z } from 'zod'
import { GENDERS, type User, type UserPayload } from './types'

/*
 * Mirrors the backend's App\Validation\UserRules so most mistakes are caught
 * before a request is sent. The server stays the authority: it alone can check
 * that an email is unique, and its 422 errors are shown under the same fields.
 */

const NAME_PATTERN = /^\p{L}[\p{L}\p{M}' -]*$/u
const TELEPHONE_PATTERN = /^\+?[0-9][0-9 ()-]{5,28}$/
const AGE_MESSAGE = 'Age must be a whole number between 1 and 120.'

function nameField(label: string) {
  return z
    .string()
    .trim()
    .min(1, `${label} is required.`)
    .max(100, `${label} must be at most 100 characters.`)
    .regex(
      NAME_PATTERN,
      `${label} may only contain letters, spaces, apostrophes and hyphens, and must start with a letter.`,
    )
}

export const userFormSchema = z.object({
  first_name: nameField('First name'),
  last_name: nameField('Last name'),
  email: z
    .string()
    .trim()
    .min(1, 'Email is required.')
    .max(255, 'Email must be at most 255 characters.')
    .pipe(z.email('Enter a valid email address.')),
  gender: z.enum(GENDERS, { error: 'Choose a gender.' }),
  telephone: z
    .string()
    .trim()
    .max(30, 'Telephone must be at most 30 characters.')
    .refine(
      (value) => value === '' || TELEPHONE_PATTERN.test(value),
      'Telephone may only contain digits, spaces, brackets, hyphens and a leading +.',
    ),
  // The input registers with valueAsNumber, so an empty field arrives as NaN.
  age: z.number({ error: AGE_MESSAGE }).int(AGE_MESSAGE).min(1, AGE_MESSAGE).max(120, AGE_MESSAGE),
})

export type UserFormInput = z.input<typeof userFormSchema>
export type UserFormValues = z.output<typeof userFormSchema>
export type UserFormField = keyof UserFormInput

export const USER_FORM_FIELDS = Object.keys(userFormSchema.shape) as UserFormField[]

export function isUserFormField(field: string): field is UserFormField {
  return (USER_FORM_FIELDS as string[]).includes(field)
}

/** An empty telephone means "none", which the API stores as null. */
export function toUserPayload(values: UserFormValues): UserPayload {
  return { ...values, telephone: values.telephone === '' ? null : values.telephone }
}

export function toFormValues(user: User): UserFormInput {
  return {
    first_name: user.first_name,
    last_name: user.last_name,
    email: user.email,
    gender: user.gender,
    telephone: user.telephone ?? '',
    age: user.age,
  }
}

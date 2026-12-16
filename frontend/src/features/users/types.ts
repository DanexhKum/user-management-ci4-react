// Same values as the backend's App\Enums\Gender.
export const GENDERS = ['male', 'female', 'other'] as const

export type Gender = (typeof GENDERS)[number]

export const GENDER_LABELS: Record<Gender, string> = {
  male: 'Male',
  female: 'Female',
  other: 'Other',
}

export interface User {
  id: number
  first_name: string
  last_name: string
  email: string
  gender: Gender
  telephone: string | null
  age: number
  created_at: string | null
  updated_at: string | null
}

/** The body of POST /users and PUT /users/{id}. */
export type UserPayload = Omit<User, 'id' | 'created_at' | 'updated_at'>

import { describe, expect, it } from 'vitest'
import { toUserPayload, userFormSchema, type UserFormInput } from './schema'

const valid: UserFormInput = {
  first_name: 'Ada',
  last_name: 'Lovelace',
  email: 'ada@example.com',
  gender: 'female',
  telephone: '+441234567890',
  age: 36,
}

/** The distinct fields with errors (one field can fail several checks at once). */
function errorFieldsFor(input: Record<string, unknown>): string[] {
  const result = userFormSchema.safeParse(input)
  return result.success ? [] : [...new Set(result.error.issues.map((issue) => issue.path.join('.')))]
}

describe('userFormSchema (mirrors the API rules)', () => {
  it('accepts a valid user and trims text', () => {
    const result = userFormSchema.parse({ ...valid, first_name: '  Ada ', email: ' ada@example.com ' })

    expect(result.first_name).toBe('Ada')
    expect(result.email).toBe('ada@example.com')
  })

  it.each(["O'Keefe", 'Mary-Jane', 'José', 'de la Peña'])('accepts the name %s', (name) => {
    expect(errorFieldsFor({ ...valid, last_name: name })).toEqual([])
  })

  it.each([
    ['first_name', { first_name: '' }],
    ['first_name', { first_name: 'Ada1' }],
    ['first_name', { first_name: '-Ada' }],
    ['last_name', { last_name: 'a'.repeat(101) }],
    ['email', { email: '' }],
    ['email', { email: 'not-an-email' }],
    ['gender', { gender: '' }],
    ['gender', { gender: 'Male' }],
    ['telephone', { telephone: '555-1234 x123' }],
    ['telephone', { telephone: '12' }],
    ['age', { age: Number.NaN }],
    ['age', { age: 0 }],
    ['age', { age: 121 }],
    ['age', { age: 34.5 }],
  ])('rejects only %s for %j', (field, override) => {
    expect(errorFieldsFor({ ...valid, ...override })).toEqual([field])
  })

  it('treats an empty telephone as "none" (null in the payload)', () => {
    const values = userFormSchema.parse({ ...valid, telephone: '  ' })

    expect(toUserPayload(values).telephone).toBeNull()
  })
})

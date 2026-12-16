import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { ApiError } from '../../../api/client'
import { Button, ButtonLink } from '../../../components/ui/Button'
import { Field } from '../../../components/ui/Field'
import { fieldA11yProps } from '../../../components/ui/fieldA11y'
import {
  isUserFormField,
  toUserPayload,
  userFormSchema,
  type UserFormInput,
  type UserFormValues,
} from '../schema'
import { GENDER_LABELS, GENDERS, type UserPayload } from '../types'
import styles from './UserForm.module.css'

interface UserFormProps {
  defaultValues?: Partial<UserFormInput>
  submitLabel: string
  submittingLabel: string
  /** Should reject with an ApiError on failure; 422 field errors are shown under their fields. */
  onSubmit: (payload: UserPayload) => Promise<void>
}

/** Shared by the create and edit pages; it never calls the API itself. */
export function UserForm({ defaultValues, submitLabel, submittingLabel, onSubmit }: UserFormProps) {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<UserFormInput, unknown, UserFormValues>({
    resolver: zodResolver(userFormSchema),
    defaultValues: { telephone: '', ...defaultValues },
    mode: 'onTouched',
  })

  const submit = handleSubmit(async (values) => {
    try {
      await onSubmit(toUserPayload(values))
    } catch (error) {
      showServerError(error)
    }
  })

  function showServerError(error: unknown) {
    if (error instanceof ApiError && error.isValidationError) {
      // Only the server can know an email is already taken: show it under the field.
      const fields = Object.entries(error.fieldErrors).flatMap(([field, message]) =>
        isUserFormField(field) ? [[field, message] as const] : [],
      )
      fields.forEach(([field, message], index) => {
        setError(field, { type: 'server', message }, { shouldFocus: index === 0 })
      })
      if (fields.length > 0) {
        return
      }
    }
    const message = error instanceof ApiError ? error.message : 'Something went wrong. Please try again.'
    setError('root.server', { type: 'server', message })
  }

  const error = (field: keyof UserFormInput) => errors[field]?.message

  return (
    <form onSubmit={submit} noValidate className={styles.form}>
      {errors.root?.server && (
        <p role="alert" className={styles.formError}>
          {errors.root.server.message}
        </p>
      )}

      <div className={styles.row}>
        <Field id="first_name" label="First name" required error={error('first_name')}>
          <input
            {...register('first_name')}
            {...fieldA11yProps('first_name', error('first_name'))}
            autoComplete="given-name"
            required
          />
        </Field>
        <Field id="last_name" label="Last name" required error={error('last_name')}>
          <input
            {...register('last_name')}
            {...fieldA11yProps('last_name', error('last_name'))}
            autoComplete="family-name"
            required
          />
        </Field>
      </div>

      <Field id="email" label="Email" required error={error('email')}>
        <input
          type="email"
          {...register('email')}
          {...fieldA11yProps('email', error('email'))}
          autoComplete="email"
          required
        />
      </Field>

      <div className={styles.row}>
        <Field id="gender" label="Gender" required error={error('gender')}>
          <select {...register('gender')} {...fieldA11yProps('gender', error('gender'))} required>
            <option value="">Choose…</option>
            {GENDERS.map((gender) => (
              <option key={gender} value={gender}>
                {GENDER_LABELS[gender]}
              </option>
            ))}
          </select>
        </Field>
        <Field id="age" label="Age" required error={error('age')}>
          <input
            type="number"
            inputMode="numeric"
            min={1}
            max={120}
            step={1}
            {...register('age', { valueAsNumber: true })}
            {...fieldA11yProps('age', error('age'))}
            required
          />
        </Field>
      </div>

      <Field
        id="telephone"
        label="Telephone"
        hint="Digits, spaces, brackets and hyphens, with an optional leading +."
        error={error('telephone')}
      >
        <input
          type="tel"
          {...register('telephone')}
          {...fieldA11yProps('telephone', error('telephone'), true)}
          autoComplete="tel"
        />
      </Field>

      <div className={styles.actions}>
        <ButtonLink variant="secondary" to="/users">
          Cancel
        </ButtonLink>
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? submittingLabel : submitLabel}
        </Button>
      </div>
    </form>
  )
}

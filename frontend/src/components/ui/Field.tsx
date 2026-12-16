import type { ReactNode } from 'react'
import styles from './Field.module.css'
import { errorIdFor, hintIdFor } from './fieldA11y'

interface FieldProps {
  /** Must equal the id of the control passed as children. */
  id: string
  label: string
  required?: boolean
  hint?: string
  error?: string
  children: ReactNode
}

export function Field({ id, label, required = false, hint, error, children }: FieldProps) {
  return (
    <div className={styles.field}>
      <label htmlFor={id} className={styles.label}>
        {label}
        {required ? (
          <span className={styles.required} aria-hidden="true">
            {' '}
            *
          </span>
        ) : (
          <span className={styles.optional}> (optional)</span>
        )}
      </label>
      {children}
      {hint && (
        <p id={hintIdFor(id)} className={styles.hint}>
          {hint}
        </p>
      )}
      {error && (
        <p id={errorIdFor(id)} className={styles.error}>
          {error}
        </p>
      )}
    </div>
  )
}

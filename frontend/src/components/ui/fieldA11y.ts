export function errorIdFor(id: string): string {
  return `${id}-error`
}

export function hintIdFor(id: string): string {
  return `${id}-hint`
}

/**
 * Attributes that tie an input to its error and hint text, so screen readers
 * announce "invalid" and read the message when the field gets focus.
 */
export function fieldA11yProps(id: string, error: string | undefined, hasHint = false) {
  const describedBy = [hasHint ? hintIdFor(id) : null, error ? errorIdFor(id) : null].filter(Boolean).join(' ')

  return {
    id,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': describedBy === '' ? undefined : describedBy,
  }
}

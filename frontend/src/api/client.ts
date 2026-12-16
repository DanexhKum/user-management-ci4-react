/**
 * The only place that talks to fetch(). Every failure becomes an ApiError,
 * so components and hooks deal with one error shape.
 */

export type FieldErrors = Record<string, string>

export class ApiError extends Error {
  /** HTTP status; 0 means the request never reached the server. */
  readonly status: number
  /** Field-level messages from a 422 response, keyed by field name. */
  readonly fieldErrors: FieldErrors

  constructor(status: number, message: string, fieldErrors: FieldErrors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
  }

  get isValidationError(): boolean {
    return this.status === 422
  }

  get isNotFound(): boolean {
    return this.status === 404
  }
}

const baseUrl = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '')

if (baseUrl === '') {
  throw new Error('VITE_API_URL is not set. Copy frontend/.env.example to frontend/.env.')
}

type HttpMethod = 'GET' | 'POST' | 'PUT' | 'DELETE'

interface RequestOptions {
  method?: HttpMethod
  body?: unknown
  signal?: AbortSignal
}

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', body, signal } = options
  const headers: Record<string, string> = { Accept: 'application/json' }

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  let response: Response

  try {
    response = await fetch(`${baseUrl}${path}`, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      signal,
    })
  } catch (error) {
    // Let React Query see cancellations as cancellations, not failures.
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }
    throw new ApiError(0, 'Could not reach the server. Check that the API is running.')
  }

  if (response.status === 204) {
    return undefined as T
  }

  const payload = await readJson(response)

  if (!response.ok) {
    throw toApiError(response.status, payload)
  }

  return payload as T
}

async function readJson(response: Response): Promise<unknown> {
  const text = await response.text()

  if (text === '') {
    return null
  }

  try {
    return JSON.parse(text)
  } catch {
    return null
  }
}

function toApiError(status: number, payload: unknown): ApiError {
  const body = isRecord(payload) ? payload : {}
  const fieldErrors = isRecord(body.errors) ? onlyStrings(body.errors) : {}
  const message =
    typeof body.error === 'string'
      ? body.error
      : status === 422
        ? 'Please correct the highlighted fields.'
        : `The server returned an error (${status}).`

  return new ApiError(status, message, fieldErrors)
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function onlyStrings(record: Record<string, unknown>): FieldErrors {
  return Object.fromEntries(
    Object.entries(record).filter((entry): entry is [string, string] => typeof entry[1] === 'string'),
  )
}

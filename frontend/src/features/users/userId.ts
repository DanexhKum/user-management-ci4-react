// Same rule as the API: "7" is an id; "007", "0", "-1" and "abc" are not.
const CANONICAL_ID = /^[1-9][0-9]*$/

export function parseUserId(raw: string | undefined): number | null {
  return raw !== undefined && CANONICAL_ID.test(raw) ? Number(raw) : null
}

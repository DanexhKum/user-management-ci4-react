import { request } from '../../api/client'
import type { User, UserPayload } from './types'

interface DataEnvelope<T> {
  data: T
}

export async function listUsers(signal?: AbortSignal): Promise<User[]> {
  const response = await request<DataEnvelope<User[]>>('/users', { signal })
  return response.data
}

export async function getUser(id: number, signal?: AbortSignal): Promise<User> {
  const response = await request<DataEnvelope<User>>(`/users/${id}`, { signal })
  return response.data
}

export async function createUser(payload: UserPayload): Promise<User> {
  const response = await request<DataEnvelope<User>>('/users', { method: 'POST', body: payload })
  return response.data
}

export async function updateUser(id: number, payload: UserPayload): Promise<User> {
  const response = await request<DataEnvelope<User>>(`/users/${id}`, { method: 'PUT', body: payload })
  return response.data
}

export async function deleteUser(id: number): Promise<void> {
  await request<void>(`/users/${id}`, { method: 'DELETE' })
}

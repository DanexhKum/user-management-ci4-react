import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createUser, deleteUser, getUser, listUsers, updateUser } from './api'
import type { UserPayload } from './types'

// ['users'] is a prefix of every detail key, so invalidating it refreshes lists and details.
export const userKeys = {
  all: ['users'] as const,
  detail: (id: number) => ['users', id] as const,
}

export function useUsers() {
  return useQuery({
    queryKey: userKeys.all,
    queryFn: ({ signal }) => listUsers(signal),
  })
}

export function useUser(id: number) {
  return useQuery({
    queryKey: userKeys.detail(id),
    queryFn: ({ signal }) => getUser(id, signal),
  })
}

export function useCreateUser() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: createUser,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: userKeys.all }),
  })
}

export function useUpdateUser(id: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: UserPayload) => updateUser(id, payload),
    onSuccess: (user) => {
      queryClient.setQueryData(userKeys.detail(id), user)
      return queryClient.invalidateQueries({ queryKey: userKeys.all })
    },
  })
}

export function useDeleteUser() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: deleteUser,
    onSuccess: (_result, id) => queryClient.removeQueries({ queryKey: userKeys.detail(id) }),
    // Refresh even on failure: a 404 means someone else already deleted the user.
    onSettled: () => queryClient.invalidateQueries({ queryKey: userKeys.all }),
  })
}

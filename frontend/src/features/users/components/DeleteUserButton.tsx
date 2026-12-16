import { useState } from 'react'
import { Button } from '../../../components/ui/Button'
import { ConfirmDialog } from '../../../components/ui/ConfirmDialog'
import { useDeleteUser } from '../hooks'
import type { User } from '../types'

interface DeleteUserButtonProps {
  user: User
}

export function DeleteUserButton({ user }: DeleteUserButtonProps) {
  const [isOpen, setIsOpen] = useState(false)
  const deleteUser = useDeleteUser()
  const fullName = `${user.first_name} ${user.last_name}`

  function close() {
    setIsOpen(false)
    deleteUser.reset()
  }

  function confirm() {
    deleteUser.mutate(user.id, { onSuccess: () => setIsOpen(false) })
  }

  return (
    <>
      <Button
        variant="danger"
        onClick={() => setIsOpen(true)}
        disabled={deleteUser.isPending}
        aria-label={`Delete ${fullName}`}
      >
        Delete
      </Button>
      <ConfirmDialog
        open={isOpen}
        title="Delete user?"
        confirmLabel="Delete user"
        confirmingLabel="Deleting…"
        isConfirming={deleteUser.isPending}
        error={deleteUser.error?.message ?? null}
        onConfirm={confirm}
        onCancel={close}
      >
        <p>
          This permanently deletes <strong>{fullName}</strong> ({user.email}). It can&apos;t be undone.
        </p>
      </ConfirmDialog>
    </>
  )
}

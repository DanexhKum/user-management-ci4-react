import { Link, useNavigate, useParams } from 'react-router'
import { ApiError } from '../api/client'
import { ButtonLink } from '../components/ui/Button'
import { ErrorState } from '../components/ui/ErrorState'
import { Spinner } from '../components/ui/Spinner'
import { UserForm } from '../features/users/components/UserForm'
import { useUpdateUser, useUser } from '../features/users/hooks'
import { toFormValues } from '../features/users/schema'
import type { UserPayload } from '../features/users/types'
import { parseUserId } from '../features/users/userId'
import styles from './Page.module.css'

const backToList = <ButtonLink to="/users">Back to users</ButtonLink>

export function UserEditPage() {
  const id = parseUserId(useParams().id)

  return (
    <section>
      <title>Edit user · User Management</title>
      <Link to="/users" className={styles.back}>
        ← Back to users
      </Link>
      <div className={styles.header}>
        <h1>Edit user</h1>
      </div>
      {id === null ? <UserNotFound /> : <EditUser id={id} />}
    </section>
  )
}

function UserNotFound() {
  return (
    <ErrorState title="User not found" message="This user doesn't exist or has been deleted." action={backToList} />
  )
}

// A separate component so the hooks always run with a valid id.
function EditUser({ id }: { id: number }) {
  const navigate = useNavigate()
  const { data: user, isPending, isError, error, refetch, isRefetching } = useUser(id)
  const updateUser = useUpdateUser(id)

  async function handleSubmit(payload: UserPayload) {
    await updateUser.mutateAsync(payload)
    await navigate('/users')
  }

  if (isPending) {
    return <Spinner label="Loading user…" />
  }

  if (isError) {
    if (error instanceof ApiError && error.isNotFound) {
      return <UserNotFound />
    }
    return (
      <ErrorState
        title="Couldn't load this user"
        message={error.message}
        onRetry={() => void refetch()}
        isRetrying={isRefetching}
      />
    )
  }

  return (
    <UserForm
      key={user.id}
      defaultValues={toFormValues(user)}
      submitLabel="Save changes"
      submittingLabel="Saving…"
      onSubmit={handleSubmit}
    />
  )
}

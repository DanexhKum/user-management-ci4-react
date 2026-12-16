import { ButtonLink } from '../components/ui/Button'
import { EmptyState } from '../components/ui/EmptyState'
import { ErrorState } from '../components/ui/ErrorState'
import { Spinner } from '../components/ui/Spinner'
import { UserTable } from '../features/users/components/UserTable'
import { useUsers } from '../features/users/hooks'
import styles from './Page.module.css'

export function UsersListPage() {
  const { data: users, isPending, isError, error, refetch, isRefetching } = useUsers()

  function renderContent() {
    if (isPending) {
      return <Spinner label="Loading users…" />
    }
    if (isError) {
      return (
        <ErrorState
          title="Couldn't load users"
          message={error.message}
          onRetry={() => void refetch()}
          isRetrying={isRefetching}
        />
      )
    }
    if (users.length === 0) {
      return (
        <EmptyState
          title="No users yet"
          message="Add the first user to get started."
          action={<ButtonLink to="/users/new">Add user</ButtonLink>}
        />
      )
    }
    return <UserTable users={users} />
  }

  return (
    <section>
      <title>Users · User Management</title>
      <div className={styles.header}>
        <h1>Users</h1>
        <ButtonLink to="/users/new">Add user</ButtonLink>
      </div>
      {renderContent()}
    </section>
  )
}

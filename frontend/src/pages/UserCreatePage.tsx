import { Link, useNavigate } from 'react-router'
import { UserForm } from '../features/users/components/UserForm'
import { useCreateUser } from '../features/users/hooks'
import type { UserPayload } from '../features/users/types'
import styles from './Page.module.css'

export function UserCreatePage() {
  const navigate = useNavigate()
  const createUser = useCreateUser()

  async function handleSubmit(payload: UserPayload) {
    await createUser.mutateAsync(payload)
    await navigate('/users')
  }

  return (
    <section>
      <title>Add user · User Management</title>
      <Link to="/users" className={styles.back}>
        ← Back to users
      </Link>
      <div className={styles.header}>
        <h1>Add user</h1>
      </div>
      <UserForm submitLabel="Create user" submittingLabel="Creating…" onSubmit={handleSubmit} />
    </section>
  )
}

import { ButtonLink } from '../../../components/ui/Button'
import { GENDER_LABELS, type User } from '../types'
import { DeleteUserButton } from './DeleteUserButton'
import styles from './UserTable.module.css'

interface UserTableProps {
  users: User[]
}

export function UserTable({ users }: UserTableProps) {
  return (
    // A focusable, labelled scroll region so keyboard users can scroll the table on small screens.
    <div className={styles.scroll} role="region" aria-label="Users" tabIndex={0}>
      <table className={styles.table}>
        <caption className="visually-hidden">Users, {users.length} in total</caption>
        <thead>
          <tr>
            <th scope="col">Name</th>
            <th scope="col">Email</th>
            <th scope="col">Gender</th>
            <th scope="col">Telephone</th>
            <th scope="col">Age</th>
            <th scope="col">
              <span className="visually-hidden">Actions</span>
            </th>
          </tr>
        </thead>
        <tbody>
          {users.map((user) => {
            const fullName = `${user.first_name} ${user.last_name}`

            return (
              <tr key={user.id}>
                <td>{fullName}</td>
                <td>{user.email}</td>
                <td>{GENDER_LABELS[user.gender] ?? user.gender}</td>
                <td>{user.telephone ?? <span className={styles.muted}>Not provided</span>}</td>
                <td>{user.age}</td>
                <td>
                  <div className={styles.actions}>
                    <ButtonLink variant="secondary" to={`/users/${user.id}/edit`} aria-label={`Edit ${fullName}`}>
                      Edit
                    </ButtonLink>
                    <DeleteUserButton user={user} />
                  </div>
                </td>
              </tr>
            )
          })}
        </tbody>
      </table>
    </div>
  )
}

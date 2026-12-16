import { Link, Outlet } from 'react-router'
import styles from './Layout.module.css'

export function Layout() {
  return (
    <>
      <header className={styles.header}>
        <div className={styles.inner}>
          <Link to="/users" className={styles.brand}>
            User Management
          </Link>
        </div>
      </header>
      <main className={styles.main}>
        <Outlet />
      </main>
    </>
  )
}

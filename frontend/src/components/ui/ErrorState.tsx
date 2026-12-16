import type { ReactNode } from 'react'
import { Button } from './Button'
import styles from './State.module.css'

interface ErrorStateProps {
  title: string
  message: string
  onRetry?: () => void
  isRetrying?: boolean
  action?: ReactNode
}

export function ErrorState({ title, message, onRetry, isRetrying = false, action }: ErrorStateProps) {
  return (
    <div role="alert" className={`${styles.box} ${styles.error}`}>
      <h2 className={styles.title}>{title}</h2>
      <p className={styles.message}>{message}</p>
      {onRetry && (
        <Button onClick={onRetry} disabled={isRetrying}>
          {isRetrying ? 'Retrying…' : 'Retry'}
        </Button>
      )}
      {action}
    </div>
  )
}

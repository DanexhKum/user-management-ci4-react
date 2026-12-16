import { useEffect, useId, useRef, type ReactNode, type SyntheticEvent } from 'react'
import { Button } from './Button'
import styles from './ConfirmDialog.module.css'

interface ConfirmDialogProps {
  open: boolean
  title: string
  children: ReactNode
  confirmLabel: string
  confirmingLabel: string
  isConfirming: boolean
  error: string | null
  onConfirm: () => void
  onCancel: () => void
}

/**
 * Built on the native <dialog> element: showModal() gives a real modal with
 * focus trapping, Escape to close, an inert background, and focus returned to
 * the opening button afterwards, without a library.
 */
export function ConfirmDialog({
  open,
  title,
  children,
  confirmLabel,
  confirmingLabel,
  isConfirming,
  error,
  onConfirm,
  onCancel,
}: ConfirmDialogProps) {
  const dialogRef = useRef<HTMLDialogElement>(null)
  const titleId = useId()
  const messageId = useId()

  useEffect(() => {
    const dialog = dialogRef.current
    if (dialog === null) {
      return
    }
    if (open && !dialog.open) {
      dialog.showModal()
    } else if (!open && dialog.open) {
      dialog.close()
    }
  }, [open])

  // Escape fires "cancel"; keep the dialog open while the request is in flight.
  function handleCancel(event: SyntheticEvent<HTMLDialogElement>) {
    event.preventDefault()
    if (!isConfirming) {
      onCancel()
    }
  }

  return (
    <dialog
      ref={dialogRef}
      className={styles.dialog}
      aria-labelledby={titleId}
      aria-describedby={messageId}
      onCancel={handleCancel}
    >
      <h2 id={titleId} className={styles.title}>
        {title}
      </h2>
      <div id={messageId}>{children}</div>
      {error && (
        <p role="alert" className={styles.error}>
          {error}
        </p>
      )}
      <div className={styles.actions}>
        {/* Focus starts on the safe choice for a destructive action. */}
        <Button variant="secondary" onClick={onCancel} disabled={isConfirming} autoFocus>
          Cancel
        </Button>
        <Button variant="danger" onClick={onConfirm} disabled={isConfirming}>
          {isConfirming ? confirmingLabel : confirmLabel}
        </Button>
      </div>
    </dialog>
  )
}

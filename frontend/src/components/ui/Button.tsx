import type { ButtonHTMLAttributes } from 'react'
import { Link, type LinkProps } from 'react-router'
import styles from './Button.module.css'

type Variant = 'primary' | 'secondary' | 'danger'

function classNames(variant: Variant, extra: string | undefined): string {
  return [styles.button, styles[variant], extra].filter(Boolean).join(' ')
}

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: Variant
}

export function Button({ variant = 'primary', className, type = 'button', ...props }: ButtonProps) {
  // type defaults to "button" so a button inside a form never submits by accident.
  return <button type={type} className={classNames(variant, className)} {...props} />
}

interface ButtonLinkProps extends LinkProps {
  variant?: Variant
}

/** Navigation styled as a button: still a real link, so it opens in a new tab etc. */
export function ButtonLink({ variant = 'primary', className, ...props }: ButtonLinkProps) {
  return <Link className={classNames(variant, className)} {...props} />
}

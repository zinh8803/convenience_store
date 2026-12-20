import type { ButtonHTMLAttributes, InputHTMLAttributes } from "react";
import { formatVnd } from "../format";
export function Button({
  className = "",
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement>) {
  return <button className={`button ${className}`} {...props} />;
}
export function Input(props: InputHTMLAttributes<HTMLInputElement>) {
  return <input className="input" {...props} />;
}
export function Price({ amount }: { amount: number }) {
  return <span className="price">{formatVnd(amount)}</span>;
}

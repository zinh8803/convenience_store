import { useState, type ReactNode } from "react";
import { Button, Input } from "./atoms";
export function SearchBox({ onSearch }: { onSearch: (value: string) => void }) {
  const [value, setValue] = useState("");
  return (
    <form
      className="search"
      role="search"
      onSubmit={(event) => {
        event.preventDefault();
        onSearch(value.trim());
      }}
    >
      <label className="sr-only" htmlFor="search">
        Tìm sản phẩm
      </label>
      <Input
        id="search"
        placeholder="Hôm nay bạn cần gì?"
        value={value}
        onChange={(event) => setValue(event.target.value)}
      />
      <Button type="submit">Tìm kiếm</Button>
    </form>
  );
}
export function EmptyState({
  title,
  children,
}: {
  title: string;
  children: ReactNode;
}) {
  return (
    <div className="empty-state">
      <span className="empty-symbol" aria-hidden="true">
        ✳
      </span>
      <h2>{title}</h2>
      <p>{children}</p>
    </div>
  );
}

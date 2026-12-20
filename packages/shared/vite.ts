import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";

export function webConfig(port: number) {
  return defineConfig({
    plugins: [react()],
    server: {
      host: "127.0.0.1",
      port,
      strictPort: true,
      allowedHosts: ["shop.localhost", "admin.localhost"],
      proxy: {
        "/api": { target: "http://127.0.0.1:8000", changeOrigin: false },
        "/sanctum": { target: "http://127.0.0.1:8000", changeOrigin: false },
      },
    },
  });
}

import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import { bunny } from "laravel-vite-plugin/fonts";
import tailwindcss from "@tailwindcss/vite";
import inertia from "@inertiajs/vite";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
  plugins: [
    laravel({
      input: ["resources/css/app.css", "resources/js/app.js"],
      refresh: true,
      fonts: [
        bunny("Instrument Sans", {
          weights: [400, 500, 600],
        }),
      ],
    }),
    tailwindcss(),
    vue(),
    inertia(),
  ],
  server: {
    host: "0.0.0.0",
    port: 5173,
    hmr: {
      host: "localhost",
    },
    watch: {
      usePolling: process.env.VITE_USE_POLLING === "true",
      interval: 500,
      ignored: [
        "**/.git/**",
        "**/node_modules/**",
        "**/vendor/**",
        "**/storage/**",
        "**/database/**",
        "**/databases/**",
        "**/data/**",
        "**/public/*.csv",
        "**/public/build/**",
      ],
    },
  },
});

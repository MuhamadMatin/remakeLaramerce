import { createInertiaApp } from "@inertiajs/vue3";
import { initTheme } from "./useTheme.js";

// Theme init
initTheme();

createInertiaApp({
  progress: {
    color: "#EFB100",
    showSpinner: false,
  },
});

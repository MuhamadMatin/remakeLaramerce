import { ref } from "vue";

const storageKey = "laramerce_theme";
const validThemes = ["light", "dark", "oled", "system"];

const themeOptions = [
  { value: "light", label: "Light", icon: "lucide:sun" },
  { value: "dark", label: "Dark", icon: "lucide:moon" },
  { value: "oled", label: "OLED", icon: "lucide:contrast" },
  { value: "system", label: "System", icon: "lucide:monitor" },
];

// State
const themePreference = ref("system");
const resolvedTheme = ref("light");
let isInitialized = false;

// Helpers
function isValidTheme(themeValue) {
  return validThemes.includes(themeValue);
}

function getSystemTheme() {
  if (typeof window === "undefined" || !window.matchMedia) return "light";
  return window.matchMedia("(prefers-color-scheme: dark)").matches
    ? "dark"
    : "light";
}

function resolveThemeValue(preference) {
  return preference === "system" ? getSystemTheme() : preference;
}

function readStoredTheme() {
  if (typeof window === "undefined") return "system";
  try {
    const storedValue = window.localStorage.getItem(storageKey);
    return isValidTheme(storedValue) ? storedValue : "system";
  } catch (storageError) {
    console.warn("[Theme] Gagal membaca tema dari localStorage:", storageError);
    return "system";
  }
}

function applyTheme(preference) {
  const normalizedPreference = isValidTheme(preference) ? preference : "system";
  const nextResolved = resolveThemeValue(normalizedPreference);

  themePreference.value = normalizedPreference;
  resolvedTheme.value = nextResolved;

  if (typeof document !== "undefined") {
    document.documentElement.dataset.theme = nextResolved;
  }
}

// Actions
export function setTheme(nextTheme) {
  if (!isValidTheme(nextTheme)) {
    console.warn("[Theme] Mode tema tidak valid:", nextTheme);
    return;
  }

  if (typeof window !== "undefined") {
    try {
      window.localStorage.setItem(storageKey, nextTheme);
    } catch (storageError) {
      console.warn(
        "[Theme] Gagal menyimpan tema ke localStorage:",
        storageError,
      );
    }
  }

  applyTheme(nextTheme);
}

export function initTheme() {
  if (isInitialized) return;
  isInitialized = true;

  applyTheme(readStoredTheme());

  if (typeof window === "undefined") return;

  if (window.matchMedia) {
    const mediaQuery = window.matchMedia("(prefers-color-scheme: dark)");
    const handleSystemChange = () => {
      if (themePreference.value === "system") {
        applyTheme("system");
      }
    };
    mediaQuery.addEventListener("change", handleSystemChange);
  }

  window.addEventListener("storage", (storageEvent) => {
    if (storageEvent.key === storageKey) {
      applyTheme(readStoredTheme());
    }
  });
}

// Composable
export function useTheme() {
  if (!isInitialized) {
    initTheme();
  }

  return {
    themePreference,
    resolvedTheme,
    themeOptions,
    setTheme,
    initTheme,
  };
}

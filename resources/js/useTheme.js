import { computed, ref } from "vue";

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

// Computed
const currentThemeOption = computed(() => {
  return (
    themeOptions.find((option) => option.value === themePreference.value) ??
    themeOptions[3]
  );
});

const nextThemeOption = computed(() => {
  const currentIndex = themeOptions.findIndex(
    (option) => option.value === themePreference.value,
  );
  const nextIndex = (currentIndex + 1) % themeOptions.length;
  return themeOptions[nextIndex];
});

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

export function cycleTheme() {
  const currentIndex = validThemes.indexOf(themePreference.value);
  const nextIndex = (currentIndex + 1) % validThemes.length;
  setTheme(validThemes[nextIndex]);
}

export function getThemeVar(variableName, fallback = "") {
  if (typeof window === "undefined" || typeof document === "undefined") {
    return fallback;
  }

  const value = window
    .getComputedStyle(document.documentElement)
    .getPropertyValue(variableName)
    .trim();

  return value || fallback;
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
    currentThemeOption,
    nextThemeOption,
    setTheme,
    cycleTheme,
    getThemeVar,
    initTheme,
  };
}

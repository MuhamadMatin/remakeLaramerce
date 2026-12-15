export function resolveImageUrl(rawPath) {
  if (!rawPath || typeof rawPath !== "string") {
    return "";
  }

  const trimmedPath = rawPath.trim();
  if (!trimmedPath) {
    return "";
  }

  if (
    /^(https?:)?\/\//.test(trimmedPath) ||
    trimmedPath.startsWith("/") ||
    trimmedPath.startsWith("data:")
  ) {
    return trimmedPath;
  }

  const cleanPath = trimmedPath.replace(/^storage\//, "");
  return `/storage/${cleanPath}`;
}

import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

// Permission composable
export function usePermission() {
  const page = usePage();

  const authUser = computed(() => page.props.auth?.user ?? null);

  const roleSlug = computed(() => {
    const user = authUser.value;
    if (!user) return null;
    return user.role ?? user.roles?.[0] ?? null;
  });

  const roleName = computed(() => authUser.value?.role_name ?? roleSlug.value ?? "");

  const permissions = computed(() => {
    const shared = page.props.auth?.permissions;
    if (Array.isArray(shared)) return shared;
    const userPerms = authUser.value?.permissions;
    return Array.isArray(userPerms) ? userPerms : [];
  });

  const isAdmin = computed(
    () => authUser.value?.is_admin === true || roleSlug.value === "admin",
  );

  // Check single permission
  function can(permissionSlug) {
    if (!authUser.value || !permissionSlug) return false;
    return permissions.value.includes(permissionSlug);
  }

  // Check any permission
  function canAny(permissionSlugs = []) {
    if (!authUser.value || !Array.isArray(permissionSlugs) || !permissionSlugs.length) {
      return false;
    }
    return permissionSlugs.some((slug) => permissions.value.includes(slug));
  }

  // Check all permissions
  function canAll(permissionSlugs = []) {
    if (!authUser.value || !Array.isArray(permissionSlugs) || !permissionSlugs.length) {
      return false;
    }
    return permissionSlugs.every((slug) => permissions.value.includes(slug));
  }

  // Check role
  function hasRole(roleSlugs) {
    if (!roleSlug.value) return false;
    const targets = Array.isArray(roleSlugs) ? roleSlugs : [roleSlugs];
    return targets.includes(roleSlug.value);
  }

  const canAccessDashboard = computed(() => can("dashboard.view"));

  const isCustomer = computed(
    () => Boolean(authUser.value) && (roleSlug.value === "customer" || !canAccessDashboard.value),
  );

  return {
    authUser,
    roleSlug,
    roleName,
    permissions,
    isAdmin,
    isCustomer,
    canAccessDashboard,
    can,
    canAny,
    canAll,
    hasRole,
  };
}

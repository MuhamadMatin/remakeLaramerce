<template>
  <!-- Mobile navbar -->
  <header
    class="sticky top-0 z-30 bg-surface border-b border-strong h-14 px-4 flex items-center justify-between w-full lg:hidden"
  >
    <!-- Logo -->
    <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
      <Icon icon="lucide:store" class="w-8 h-8 text-ink" />
      <p class="text-ink font-bold text-lg md:text-xl tracking-tight">
        Store
      </p>
    </Link>
    <div class="flex items-center gap-3">
      <button
        type="button"
        class="p-2 -ml-2 text-ink-secondary hover:text-ink rounded-lg hover:bg-hover transition-colors cursor-pointer"
        @click="isSidebarOpen = !isSidebarOpen"
        aria-label="Toggle Menu"
      >
        <Icon icon="lucide:menu" class="w-5 h-5" />
      </button>
    </div>
  </header>

  <!-- Backdrop -->
  <div
    v-if="isSidebarOpen"
    class="fixed inset-0 bg-backdrop z-40 transition-opacity lg:hidden"
    @click="isSidebarOpen = false"
  ></div>

  <!-- Sidebar -->
  <aside
    class="w-64 bg-surface border-r border-strong flex flex-col transition-transform duration-200 fixed inset-y-0 left-0 z-50 lg:sticky lg:top-0 lg:inset-auto lg:h-screen lg:shrink-0 lg:z-30 lg:translate-x-0"
    :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
  >
    <!-- Brand -->
    <div
      class="h-16 px-6 border-b border-strong flex items-center justify-between shrink-0"
    >
      <!-- Logo -->
      <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
        <Icon icon="lucide:store" class="w-8 h-8 text-ink" />
        <p class="text-ink font-bold text-lg md:text-xl tracking-tight">
          Store
        </p>
      </Link>
      <!-- Mobile close -->
      <button
        type="button"
        class="p-1.5 text-ink-muted hover:text-ink rounded-lg hover:bg-hover lg:hidden cursor-pointer"
        @click="isSidebarOpen = false"
        aria-label="Close Menu"
      >
        <Icon icon="lucide:x" class="w-5 h-5" />
      </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto p-3 flex flex-col gap-6">
      <div
        v-for="group in visibleNavigationGroups"
        :key="group.key"
        class="flex flex-col gap-1"
      >
        <!-- Group header -->
        <button
          v-if="group.collapsible"
          type="button"
          class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-ink-muted uppercase tracking-wider hover:text-ink-secondary transition-colors cursor-pointer"
          @click="toggleGroup(group.key)"
        >
          <span>{{ group.title }}</span>
          <Icon
            icon="lucide:chevron-down"
            class="w-4 h-4 transition-transform duration-200"
            :class="openGroups[group.key] ? 'rotate-0' : '-rotate-90'"
          />
        </button>

        <!-- Group items -->
        <div
          v-show="!group.collapsible || openGroups[group.key]"
          class="flex flex-col gap-1"
          :class="{ 'mt-1': group.collapsible }"
        >
          <Link
            v-for="item in group.items"
            :key="item.href"
            :href="item.href"
            class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors"
            :class="
              isLinkActive(item.href)
                ? 'bg-elevated text-ink font-semibold'
                : 'text-ink-secondary hover:text-ink hover:bg-hover'
            "
          >
            <div class="flex items-center gap-3">
              <Icon
                :icon="item.icon"
                class="w-5 h-5"
                :class="
                  isLinkActive(item.href) ? 'text-ink' : 'text-ink-subtle'
                "
              />
              <span>{{ item.label }}</span>
            </div>
            <span
              v-if="item.badge"
              class="text-xs font-semibold px-2 py-0.5 rounded-full"
              :class="
                isLinkActive(item.href)
                  ? 'bg-hover text-ink'
                  : 'bg-elevated text-ink-label'
              "
            >
              {{ item.badge }}
            </span>
          </Link>
        </div>
      </div>
    </nav>

    <!-- Profile -->
    <div v-if="authUser" class="p-3 border-t border-strong shrink-0">
      <Link
        href="/dashboard/profile"
        class="flex items-center gap-3 p-2 rounded-lg transition-colors group"
        :class="
          $page.url === '/dashboard/profile'
            ? 'bg-elevated text-ink font-semibold'
            : 'text-ink-secondary hover:text-ink hover:bg-hover'
        "
      >
        <!-- Icon -->
        <div
          class="w-9 h-9 shrink-0 rounded-full bg-elevated text-ink-label flex items-center justify-center"
        >
          <Icon icon="lucide:user" class="w-5 h-5" />
        </div>

        <div class="flex-1 min-w-0">
          <p
            class="text-sm font-semibold text-ink truncate group-hover:text-ink-label transition-colors"
          >
            {{ authUser.name }}
          </p>
          <p v-if="roleName" class="text-xs font-medium text-ink-muted truncate">
            {{ roleName }}
          </p>
        </div>

        <Icon
          icon="lucide:chevron-right"
          class="w-4 h-4 text-ink-subtle group-hover:text-ink-secondary transition-colors shrink-0"
        />
      </Link>
    </div>

    <!-- Sign out -->
    <div class="p-3 shrink-0">
      <Link
        href="/logout"
        method="post"
        as="button"
        class="w-full flex justify-center items-center gap-3 p-2 border border-danger-border text-danger rounded-lg hover:bg-danger-solid hover:text-danger-ink transition-colors hover:cursor-pointer"
      >
        <Icon icon="lucide:log-out" class="w-4 h-4 shrink-0" />
        <p class="text-sm font-medium">Sign-out</p>
      </Link>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import { ref, reactive, computed } from "vue";
import { usePermission } from "../../usePermission.js";

// State
const isSidebarOpen = ref(false);
const prefix = "/dashboard";
const openGroups = reactive({
  catalog: true,
  transactions: true,
  users: true,
  system: true,
});

// User & permissions
const page = usePage();
const { authUser, roleName, can, canAny } = usePermission();

// Toggle group
function toggleGroup(groupKey: string) {
  openGroups[groupKey] = !openGroups[groupKey];
}

// Active link check
function isLinkActive(href: string) {
  const currentPath = page.url.split("?")[0];
  if (href === "/dashboard") {
    return currentPath === "/dashboard";
  }
  return currentPath === href || currentPath.startsWith(`${href}/`);
}

// Navigation groups filtered by permissions
const visibleNavigationGroups = computed(() => {
  const groups = [
    {
      key: "home",
      collapsible: false,
      items: [
        {
          label: "Home",
          href: "/dashboard",
          icon: "lucide:home",
          visible: can("dashboard.view"),
        },
      ],
    },
    {
      key: "catalog",
      title: "Catalog",
      collapsible: true,
      items: [
        {
          label: "Products",
          href: `${prefix}/products`,
          icon: "lucide:package",
          visible: can("products.view"),
        },
        {
          label: "Brands",
          href: `${prefix}/brands`,
          icon: "lucide:tag",
          visible: canAny(["brands.manage", "brands.view"]),
        },
        {
          label: "Categories",
          href: `${prefix}/categories`,
          icon: "lucide:folder",
          visible: canAny(["categories.manage", "categories.view"]),
        },
      ],
    },
    {
      key: "transactions",
      title: "Transactions",
      collapsible: true,
      items: [
        {
          label: "Checkouts",
          href: `${prefix}/checkouts`,
          icon: "lucide:shopping-bag",
          visible: can("checkouts.view"),
        },
      ],
    },
    {
      key: "users",
      title: "Users",
      collapsible: true,
      items: [
        {
          label: "Users",
          href: `${prefix}/users`,
          icon: "lucide:users",
          visible: can("users.view"),
        },
        {
          label: "Customers",
          href: `${prefix}/customers`,
          icon: "lucide:user-round",
          visible: can("customers.view"),
        },
        {
          label: "Staff",
          href: `${prefix}/staff`,
          icon: "lucide:user-cog",
          visible: can("staff.view"),
        },
      ],
    },
    {
      key: "system",
      title: "Access & System",
      collapsible: true,
      items: [
        {
          label: "Stores",
          href: `${prefix}/stores`,
          icon: "lucide:store",
          visible: canAny(["stores.create", "stores.update"]),
        },
        {
          label: "Roles",
          href: `${prefix}/roles`,
          icon: "lucide:shield",
          visible: can("roles.view"),
        },
        {
          label: "Permissions",
          href: `${prefix}/permissions`,
          icon: "lucide:key-round",
          visible: can("permissions.view"),
        },
        {
          label: "Settings",
          href: `${prefix}/settings`,
          icon: "lucide:settings",
          visible: can("settings.view"),
        },
      ],
    },
  ];

  return groups
    .map((group) => ({
      ...group,
      items: group.items.filter((item) => item.visible),
    }))
    .filter((group) => group.items.length > 0);
});
</script>

<template>
  <!-- Mobile navbar -->
  <header
    class="sticky top-0 z-30 bg-white border-b border-gray-200 h-14 px-4 flex items-center justify-between w-full lg:hidden"
  >
    <!-- Logo -->
    <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
      <Icon icon="lucide:store" class="w-8 h-8 text-gray-900" />
      <p class="text-gray-900 font-bold text-lg md:text-xl tracking-tight">
        Store
      </p>
    </Link>
    <div class="flex items-center gap-3">
      <button
        type="button"
        class="p-2 -ml-2 text-gray-600 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer"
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
    class="fixed inset-0 bg-gray-900/50 z-40 transition-opacity lg:hidden"
    @click="isSidebarOpen = false"
  ></div>

  <!-- Sidebar -->
  <aside
    class="w-64 bg-white border-r border-gray-200 flex flex-col transition-transform duration-200 fixed inset-y-0 left-0 z-50 lg:sticky lg:top-0 lg:inset-auto lg:h-screen lg:shrink-0 lg:z-30 lg:translate-x-0"
    :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
  >
    <!-- Brand -->
    <div
      class="h-16 px-6 border-b border-gray-200 flex items-center justify-between shrink-0"
    >
      <!-- Logo -->
      <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
        <Icon icon="lucide:store" class="w-8 h-8 text-gray-900" />
        <p class="text-gray-900 font-bold text-lg md:text-xl tracking-tight">
          Store
        </p>
      </Link>
      <!-- Mobile close -->
      <button
        type="button"
        class="p-1.5 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 lg:hidden cursor-pointer"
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
          class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-gray-400 uppercase tracking-wider hover:text-gray-600 transition-colors cursor-pointer"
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
                ? 'bg-gray-100 text-gray-900 font-semibold'
                : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
            "
          >
            <div class="flex items-center gap-3">
              <Icon
                :icon="item.icon"
                class="w-5 h-5"
                :class="
                  isLinkActive(item.href) ? 'text-gray-900' : 'text-gray-400'
                "
              />
              <span>{{ item.label }}</span>
            </div>
            <span
              v-if="item.badge"
              class="text-xs font-semibold px-2 py-0.5 rounded-full"
              :class="
                isLinkActive(item.href)
                  ? 'bg-gray-200 text-gray-900'
                  : 'bg-gray-100 text-gray-700'
              "
            >
              {{ item.badge }}
            </span>
          </Link>
        </div>
      </div>
    </nav>

    <!-- Profile -->
    <div v-if="authUser" class="p-3 border-t border-gray-200 shrink-0">
      <Link
        href="/dashboard/profile"
        class="flex items-center gap-3 p-2 rounded-lg transition-colors group"
        :class="
          $page.url === '/dashboard/profile'
            ? 'bg-gray-100 text-gray-900 font-semibold'
            : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'
        "
      >
        <!-- Icon -->
        <div
          class="w-9 h-9 shrink-0 rounded-full bg-gray-100 text-gray-700 flex items-center justify-center"
        >
          <Icon icon="lucide:user" class="w-5 h-5" />
        </div>

        <div class="flex-1 min-w-0">
          <p
            class="text-sm font-semibold text-gray-900 truncate group-hover:text-gray-700 transition-colors"
          >
            {{ authUser.name }}
          </p>
          <p v-if="roleName" class="text-xs font-medium text-gray-500 truncate">
            {{ roleName }}
          </p>
        </div>

        <Icon
          icon="lucide:chevron-right"
          class="w-4 h-4 text-gray-400 group-hover:text-gray-600 transition-colors shrink-0"
        />
      </Link>
    </div>

    <!-- Sign out -->
    <div class="p-3 shrink-0">
      <Link
        href="/logout"
        method="post"
        as="button"
        class="w-full flex justify-center items-center gap-3 p-2 border-2 border-red-400 text-red-400 rounded-lg hover:bg-red-400 transition-colors hover:cursor-pointer group"
      >
        <Icon
          icon="lucide:log-out"
          class="w-4 h-4 group-hover:text-gray-900 transition-colors shrink-0"
        />
        <p class="group-hover:text-gray-900">Sign-out</p>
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
  products: true,
  users: true,
  settings: true,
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
      key: "products",
      title: "Products",
      collapsible: true,
      items: [
        {
          label: "Products",
          href: `${prefix}/products`,
          icon: "lucide:zap",
          visible: can("products.view"),
        },
        {
          label: "Customers",
          href: `${prefix}/customers`,
          icon: "lucide:users",
          visible: can("users.view"),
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
        {
          label: "Orders",
          href: `${prefix}/orders`,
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
          label: "Staff",
          href: `${prefix}/staff`,
          icon: "lucide:user-cog",
          visible: can("staff.view"),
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
          label: "Store",
          href: `${prefix}/stores`,
          icon: "lucide:store",
          visible: canAny(["stores.create", "stores.update"]),
        },
        {
          label: "Store Owner",
          href: `${prefix}/owners`,
          icon: "lucide:user-check",
          visible: can("owners.manage"),
        },
      ],
    },
    {
      key: "settings",
      title: "Settings",
      collapsible: true,
      items: [
        {
          label: "Setting",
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

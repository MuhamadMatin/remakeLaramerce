import { ref, computed } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import Swal from "sweetalert2";

// State
const localCart = ref([]);
const localVouchers = ref([]);
const isInitialized = ref(false);

// Load local
const loadLocalCart = () => {
  if (typeof window === "undefined") return;
  try {
    const data = localStorage.getItem("laramerce_cart");
    localCart.value = data ? JSON.parse(data) : [];
  } catch (error) {
    localCart.value = [];
  }
};

const loadLocalVouchers = () => {
  if (typeof window === "undefined") return;
  try {
    const data = localStorage.getItem("laramerce_vouchers");
    const parsed = data ? JSON.parse(data) : [];
    localVouchers.value = Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    localVouchers.value = [];
  }
};

// Save local
const saveLocalCart = () => {
  if (typeof window === "undefined") return;
  try {
    localStorage.setItem("laramerce_cart", JSON.stringify(localCart.value));
  } catch (error) {}
};

const saveLocalVouchers = () => {
  if (typeof window === "undefined") return;
  try {
    localStorage.setItem("laramerce_vouchers", JSON.stringify(localVouchers.value));
  } catch (error) {}
};

// CSRF cookie
const getXsrfToken = () => {
  if (typeof document === "undefined") return "";
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
};

// Toast
export function showCartToast(icon, title) {
  Swal.fire({
    toast: true,
    position: "top",
    icon,
    title,
    timer: 2000,
    timerProgressBar: true,
    showConfirmButton: false,
  });
}

// Error parser
function extractFirstError(errors, fallback) {
  if (!errors) return fallback;
  if (typeof errors === "string") return errors;
  const firstValue = Object.values(errors)[0];
  if (Array.isArray(firstValue)) return String(firstValue[0] || fallback);
  return String(firstValue || fallback);
}

// Redirect origin
function resolveCurrentRedirectPayload() {
  if (typeof window === "undefined") {
    return { redirect_to: "cart" };
  }

  const normalizedPath = window.location.pathname.replace(/\/+$/, "") || "/";

  if (normalizedPath === "/") {
    return { redirect_to: "index" };
  }

  if (normalizedPath === "/products") {
    return {
      redirect_to: "products.index",
      redirect_query: Object.fromEntries(new URLSearchParams(window.location.search)),
    };
  }

  if (normalizedPath.startsWith("/products/")) {
    const productSlug = decodeURIComponent(normalizedPath.slice("/products/".length));
    if (productSlug && !productSlug.includes("/")) {
      return {
        redirect_to: "products.show",
        product_slug: productSlug,
      };
    }
  }

  if (normalizedPath === "/checkout") {
    const sourceParam = new URLSearchParams(window.location.search).get("source");
    return {
      redirect_to: "checkout.index",
      ...(sourceParam ? { source: sourceParam } : {}),
    };
  }

  if (normalizedPath === "/checkout/history") {
    return { redirect_to: "checkout.history.index" };
  }

  if (normalizedPath.startsWith("/checkout/history/")) {
    const checkoutId = decodeURIComponent(
      normalizedPath.slice("/checkout/history/".length),
    );
    if (checkoutId && !checkoutId.includes("/")) {
      return {
        redirect_to: "checkout.history.show",
        checkout_id: checkoutId,
      };
    }
  }

  return { redirect_to: "cart" };
}

export function useCart() {
  const page = usePage();

  // Init
  if (!isInitialized.value) {
    loadLocalCart();
    loadLocalVouchers();
    isInitialized.value = true;
  }

  // Auth
  const isAuthenticated = computed(() => !!page.props.auth?.user);

  // Count
  const cartCount = computed(() => {
    if (isAuthenticated.value) {
      return Number(page.props.cart_count ?? 0);
    }
    return localCart.value.reduce((total, item) => total + (Number(item.qty) || 1), 0);
  });

  // Apply guest
  const applyGuestCart = async (candidateCode = null) => {
    const items = localCart.value.map((item) => ({
      product_variant_id: item.product_variant_id,
      qty: Number(item.qty || 1),
      is_selected: item.is_selected !== false,
    }));

    if (items.length === 0 && !candidateCode) {
      return {
        ok: true,
        data: {
          items: [],
          applied_vouchers: [],
          summary: {
            selected_count: 0,
            subtotal_before_discount: 0,
            product_discount_total: 0,
            subtotal_after_product_discount: 0,
            voucher_discount_total: 0,
            total_discount: 0,
            grand_total: 0,
          },
          applied_codes: [],
        },
        error: "",
      };
    }

    try {
      const response = await fetch("/cart/apply", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
          "X-XSRF-TOKEN": getXsrfToken(),
        },
        body: JSON.stringify({
          items,
          voucher_codes: localVouchers.value,
          candidate_code: candidateCode,
        }),
      });

      const payload = await response.json();

      if (!response.ok) {
        const message =
          payload?.errors?.code ||
          payload?.message ||
          "Gagal memproses diskon dan voucher.";
        return { ok: false, data: null, error: String(message) };
      }

      if (Array.isArray(payload.applied_codes)) {
        const nextCodes = payload.applied_codes;
        const isSame =
          nextCodes.length === localVouchers.value.length &&
          nextCodes.every((code, index) => code === localVouchers.value[index]);

        if (!isSame) {
          localVouchers.value = nextCodes;
          saveLocalVouchers();
        }
      }

      return { ok: true, data: payload, error: "" };
    } catch (error) {
      return { ok: false, data: null, error: "Gagal menghitung harga dan diskon." };
    }
  };

  // Sync
  const syncCart = () => {
    loadLocalCart();
    loadLocalVouchers();

    if (!isAuthenticated.value || (localCart.value.length === 0 && localVouchers.value.length === 0)) {
      return;
    }

    const items = localCart.value.map((item) => ({
      product_variant_id: item.product_variant_id,
      qty: item.qty || 1,
      is_selected: item.is_selected ?? true,
    }));

    router.post(
      "/cart/sync",
      {
        items,
        voucher_codes: localVouchers.value,
        ...resolveCurrentRedirectPayload(),
      },
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          localCart.value = [];
          localVouchers.value = [];
          if (typeof window !== "undefined") {
            localStorage.removeItem("laramerce_cart");
            localStorage.removeItem("laramerce_vouchers");
          }
        },
      }
    );
  };

  // Add
  const addToCart = (product, variant = null, qty = 1) => {
    const targetVariant = variant || product.variants?.[0];
    if (!targetVariant) {
      showCartToast("warning", "Product variant is not available.");
      return;
    }

    const priceUnit = targetVariant.price ?? product.price ?? 0;
    const primaryImg =
      targetVariant.images?.find((img) => img.is_primary)?.image_path ??
      targetVariant.images?.[0]?.image_path ??
      targetVariant.image_path ??
      product.variants?.[0]?.images?.[0]?.image_path ??
      "";

    if (!isAuthenticated.value) {
      loadLocalCart();
      const existingIndex = localCart.value.findIndex(
        (item) => item.product_variant_id === targetVariant.id_product_variant
      );

      if (existingIndex > -1) {
        localCart.value[existingIndex].qty += qty;
        localCart.value[existingIndex].quantity = localCart.value[existingIndex].qty;
      } else {
        localCart.value.push({
          id: targetVariant.id_product_variant,
          id_cart_item: null,
          product_id: product.id_product,
          product_variant_id: targetVariant.id_product_variant,
          name: product.name,
          variant_name: targetVariant.name,
          slug: product.slug,
          price: priceUnit,
          price_unit: priceUnit,
          qty,
          quantity: qty,
          image: primaryImg,
          is_selected: true,
          stock: targetVariant.stock,
        });
      }

      saveLocalCart();
      showCartToast("success", "Product added to cart!");
    } else {
      router.post(
        "/cart/add",
        {
          product_variant_id: targetVariant.id_product_variant,
          qty,
          ...resolveCurrentRedirectPayload(),
        },
        {
          preserveScroll: true,
          preserveState: true,
          onSuccess: () => {
            showCartToast("success", "Product added to cart!");
          },
          onError: (errors) => {
            showCartToast("error", extractFirstError(errors, "Failed to add product to cart."));
          },
        }
      );
    }
  };

  // Update qty
  const updateQty = (item, newQty) => {
    if (newQty < 1) return;

    if (!isAuthenticated.value) {
      loadLocalCart();
      const targetVariantId = item.productVariantId ?? item.product_variant_id;
      const target = localCart.value.find(
        (entry) => entry.product_variant_id === targetVariantId || entry.id === item.id
      );
      if (target) {
        target.qty = newQty;
        target.quantity = newQty;
        saveLocalCart();
        showCartToast("success", "Cart updated!");
      }
    } else {
      router.put(
        "/cart/update",
        {
          id_cart_item: item.idCartItem ?? item.id_cart_item,
          qty: newQty,
        },
        {
          preserveScroll: true,
          preserveState: true,
          onSuccess: () => {
            showCartToast("success", "Cart updated!");
          },
          onError: (errors) => {
            showCartToast("error", extractFirstError(errors, "Failed to update cart."));
          },
        }
      );
    }
  };

  // Toggle selection
  const toggleSelect = (item) => {
    const currentSelected = item.isSelected ?? item.is_selected ?? true;
    const nextSelected = !currentSelected;

    if (!isAuthenticated.value) {
      loadLocalCart();
      const targetVariantId = item.productVariantId ?? item.product_variant_id;
      const target = localCart.value.find(
        (entry) => entry.product_variant_id === targetVariantId || entry.id === item.id
      );
      if (target) {
        target.is_selected = nextSelected;
        saveLocalCart();
      }
    } else {
      router.put(
        "/cart/update",
        {
          id_cart_item: item.idCartItem ?? item.id_cart_item,
          is_selected: nextSelected,
        },
        {
          preserveScroll: true,
          preserveState: true,
          onError: (errors) => {
            showCartToast("error", extractFirstError(errors, "Failed to update selection."));
          },
        }
      );
    }
  };

  // Select all
  const setAllSelected = (items, selected) => {
    if (!isAuthenticated.value) {
      loadLocalCart();
      localCart.value.forEach((entry) => {
        entry.is_selected = selected;
      });
      saveLocalCart();
    } else {
      items.forEach((item) => {
        router.put(
          "/cart/update",
          {
            id_cart_item: item.idCartItem ?? item.id_cart_item,
            is_selected: selected,
          },
          {
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
              showCartToast("error", extractFirstError(errors, "Failed to update selection."));
            },
          }
        );
      });
    }
  };

  // Remove item
  const removeItem = (item) => {
    if (!isAuthenticated.value) {
      loadLocalCart();
      const targetVariantId = item.productVariantId ?? item.product_variant_id;
      localCart.value = localCart.value.filter(
        (entry) => entry.product_variant_id !== targetVariantId && entry.id !== item.id
      );
      if (localCart.value.length === 0) {
        localVouchers.value = [];
        saveLocalVouchers();
      }
      saveLocalCart();
      showCartToast("success", "Item removed from cart!");
    } else {
      router.delete("/cart/remove", {
        data: { id_cart_item: item.idCartItem ?? item.id_cart_item },
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          showCartToast("success", "Item removed from cart!");
        },
        onError: (errors) => {
          showCartToast("error", extractFirstError(errors, "Failed to remove item from cart."));
        },
      });
    }
  };

  // Clear
  const clearCart = () => {
    if (!isAuthenticated.value) {
      localCart.value = [];
      localVouchers.value = [];
      saveLocalCart();
      saveLocalVouchers();
      showCartToast("success", "Cart cleared!");
    } else {
      router.delete("/cart/clear", {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          showCartToast("success", "Cart cleared!");
        },
        onError: (errors) => {
          showCartToast("error", extractFirstError(errors, "Failed to clear cart."));
        },
      });
    }
  };

  // Apply voucher
  const applyVoucher = async (code, callbacks = {}) => {
    if (!isAuthenticated.value) {
      const normalizedCode = code && String(code).trim() !== "" ? String(code).trim() : null;
      const result = await applyGuestCart(normalizedCode);
      if (result.ok) {
        if (normalizedCode) {
          showCartToast("success", "Voucher applied!");
        }
        callbacks.onSuccess?.(result.data);
      } else {
        showCartToast("error", result.error || "Failed to apply voucher.");
        callbacks.onError?.(result.error);
      }
      callbacks.onFinish?.();
      return;
    }

    const { onSuccess, onError, ...restCallbacks } = callbacks;

    router.post(
      "/cart/vouchers/apply",
      {
        code,
        ...resolveCurrentRedirectPayload(),
      },
      {
        preserveScroll: true,
        preserveState: true,
        ...restCallbacks,
        onSuccess: (page) => {
          showCartToast("success", "Voucher applied!");
          onSuccess?.(page);
        },
        onError: (errors) => {
          showCartToast("error", extractFirstError(errors, "Failed to apply voucher."));
          onError?.(errors);
        },
      }
    );
  };

  // Remove voucher
  const removeVoucher = async (voucherRef, callbacks = {}) => {
    if (!isAuthenticated.value) {
      const targetCode = String(
        typeof voucherRef === "object" ? voucherRef?.code ?? "" : voucherRef ?? ""
      ).toUpperCase();

      localVouchers.value = localVouchers.value.filter(
        (code) => String(code).toUpperCase() !== targetCode
      );
      saveLocalVouchers();

      const result = await applyGuestCart(null);
      if (result.ok) {
        showCartToast("success", "Voucher removed!");
        callbacks.onSuccess?.(result.data);
      } else {
        showCartToast("error", result.error || "Failed to remove voucher.");
        callbacks.onError?.(result.error);
      }
      callbacks.onFinish?.();
      return;
    }

    const voucherId =
      typeof voucherRef === "object" ? voucherRef?.id_voucher : voucherRef;
    const { onSuccess, onError, ...restCallbacks } = callbacks;

    router.delete("/cart/vouchers/remove", {
      data: {
        voucher_id: voucherId,
        ...resolveCurrentRedirectPayload(),
      },
      preserveScroll: true,
      preserveState: true,
      ...restCallbacks,
      onSuccess: (page) => {
        showCartToast("success", "Voucher removed!");
        onSuccess?.(page);
      },
      onError: (errors) => {
        showCartToast("error", extractFirstError(errors, "Failed to remove voucher."));
        onError?.(errors);
      },
    });
  };

  return {
    localCart,
    localVouchers,
    cartCount,
    isAuthenticated,
    loadLocalCart,
    loadLocalVouchers,
    applyGuestCart,
    syncCart,
    addToCart,
    updateQty,
    toggleSelect,
    setAllSelected,
    removeItem,
    clearCart,
    applyVoucher,
    removeVoucher,
  };
}

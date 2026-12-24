// Currency
const currencyFormatter = new Intl.NumberFormat("en-US", {
  style: "currency",
  currency: "USD",
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});

export function formatCurrency(value) {
  return currencyFormatter.format(Number(value) || 0);
}

// Discount badge
export function formatDiscountBadge(discount, unitAmount) {
  if (discount?.discount_type === "percentage") {
    return `-${Number(discount.discount_value)}%`;
  }
  return `-${formatCurrency(unitAmount ?? discount?.discount_value ?? 0)}`;
}

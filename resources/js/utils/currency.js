export const formatCurrencyBRL = (value) => {
  const numeric = Number(value || 0);

  return new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(Number.isFinite(numeric) ? numeric : 0);
};

export const normalizeDecimalInput = (value, scale = 2) => {
  if (value === null || value === undefined || value === "") {
    return null;
  }

  let normalized = String(value).trim();
  normalized = normalized.replace(/R\$/g, "").replace(/\s+/g, "");

  if (normalized.includes(",") && normalized.includes(".")) {
    normalized = normalized.replace(/\./g, "").replace(",", ".");
  } else if (normalized.includes(",")) {
    normalized = normalized.replace(",", ".");
  }

  const parsed = Number(normalized);
  if (!Number.isFinite(parsed)) {
    return null;
  }

  return Number(parsed.toFixed(scale));
};

export const toMoneyPayload = (value) => normalizeDecimalInput(value, 2);

export const toStockPayload = (value) => normalizeDecimalInput(value, 3);

export const parseNullableInteger = (value) => {
  if (value === null || value === undefined || value === "") {
    return null;
  }

  const parsed = Number(value);
  return Number.isFinite(parsed) ? Math.trunc(parsed) : null;
};

// Stored values are neutral; these tables turn them into Bootstrap 5 classes.
// The Twig templates in templates/shop/block hold the same tables: change both (the parity test checks it).
export const ALIGN_CLASSES = { center: 'text-center', right: 'text-end' };
export const PADDING_CLASSES = { small: 'p-2', normal: 'p-3', large: 'p-5' };
export const GAP_CLASSES = { none: 'g-0', small: 'g-2', normal: 'g-3', large: 'g-5' };
export const HEADING_LEVELS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
export const IMAGE_WIDTHS = [100, 75, 50, 33, 25];

export const classes = (...names) => names.filter(Boolean).join(' ') || undefined;

export const color = (value) => (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value || '') ? value : undefined);

// http(s), mailto, tel, or a path of the site: never "javascript:" and the like
export const url = (value) => {
  const trimmed = String(value || '').trim();
  return /^(https?:\/\/|mailto:|tel:|\/|#)/i.test(trimmed) ? trimmed : '';
};

export const clamp = (value, min, max, fallback) => {
  const number = Number.parseInt(value, 10);
  return Number.isNaN(number) ? fallback : Math.min(max, Math.max(min, number));
};

/** An amount stays on one line with its sign: "< 49 €" never breaks before "€". Same as puck_nowrap in Twig. */
export const nowrap = (value) => String(value ?? '').replace(/(?<=\d) (?=[€%£$])|(?<=[<>≤≥]) (?=\d)/g, '\u00a0');

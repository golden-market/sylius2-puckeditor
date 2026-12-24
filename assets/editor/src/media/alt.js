/** Alternative texts of the images picked in the library during this session, by address. */
const picked = new Map();

export const rememberAlt = (url, alt) => picked.set(url, alt || '');

// The alternative text follows the image, unless the editor wrote their own.
const follow = (props, last) => {
  const own = props.alt && props.alt !== picked.get(last?.src);
  return !picked.has(props.src) && !picked.has(last?.src) ? props : { ...props, alt: own ? props.alt : picked.get(props.src) || '' };
};

/** resolveData of a block with `src` and `alt`. */
export const altFromLibrary = (data, { changed, lastData }) =>
  changed.src ? { ...data, props: follow(data.props, lastData?.props) } : data;

/** The same for a list of `{ src, alt }` items. */
export const itemAltFromLibrary = (data, { changed, lastData }) => {
  if (!changed.items) return data;
  const items = (data.props.items || []).map((item, index) => {
    const last = lastData?.props.items?.[index];
    return item.src !== last?.src ? follow(item, last) : item;
  });
  return { ...data, props: { ...data.props, items } };
};

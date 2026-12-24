import { useEffect, useState } from 'react';
import { request } from '../api';

/** Results of the search of products, categories or pages, a moment after the typing stops. */
export const useSearch = (env, type, term, active) => {
  const [results, setResults] = useState([]);

  useEffect(() => {
    if (!env || !active) return undefined;
    let outdated = false;
    const timer = setTimeout(() => {
      request(`${env.options.searchUrl}?${new URLSearchParams({ type, q: term })}`)
        .then((body) => !outdated && setResults(body.results))
        .catch(() => !outdated && setResults([]));
    }, 300);
    return () => {
      outdated = true;
      clearTimeout(timer);
    };
  }, [type, term, active]);

  return results;
};

import { normalizeItem } from './SpotlightItemNormalizer.js';

export async function fetchSpotlightItems(query, backdrop, signal) {
  const hasAdmin = backdrop.dataset.hasAdmin === 'true';
  const adminEndpoint = backdrop.dataset.endpointAdmin || '';
  const searchEndpoint = backdrop.dataset.endpointSearch || '';
  const baseEndpoint = (hasAdmin && adminEndpoint) ? adminEndpoint : searchEndpoint;
  const endpoint = `${baseEndpoint}?q=${encodeURIComponent(query)}`;

  const res = await fetch(endpoint, {
    headers: { Accept: 'application/json' },
    signal: signal,
  });

  if (!res.ok) {
    return [];
  }

  const data = await res.json();
  const rawResults = (data && data.data && Array.isArray(data.data.results))
    ? data.data.results
    : (Array.isArray(data.results) ? data.results : (Array.isArray(data.data) ? data.data : []));

  return rawResults.map((item) => normalizeItem(item, backdrop));
}

/* global window, localStorage */

// The selected range is shared by all analytics fields. The key is kept from
// the former hits-only selection, so existing user choices survive the update.
const STORAGE_KEY = 'AnalyticsHitsField.daysShown';
const CHANGE_EVENT = 'analytics:daysshownchange';
const DEFAULT_DAYS = 30;
// Dedupe requests: all fields ask for the same range at the same time
const CACHE_TTL = 10000;

const cache = {};

// [days, label], 0 = all data
export const RANGES = [[7, '7D'], [30, '1M'], [90, '3M'], [365, '1Y'], [0, 'All']];

export const getDaysShown = () => {
  const stored = localStorage.getItem(STORAGE_KEY);
  if (stored === null) {
    return DEFAULT_DAYS;
  }
  const days = parseInt(stored, 10);
  return Number.isNaN(days) || days < 0 ? DEFAULT_DAYS : days;
};

export const setDaysShown = (days) => {
  localStorage.setItem(STORAGE_KEY, days);
  window.dispatchEvent(new CustomEvent(CHANGE_EVENT, { detail: { days } }));
};

export const onDaysShownChange = (callback) => {
  const handler = (event) => callback(event.detail.days);
  window.addEventListener(CHANGE_EVENT, handler);
  return () => window.removeEventListener(CHANGE_EVENT, handler);
};

export const fetchChartData = (url, days) => {
  const key = `${url}|${days}`;
  if (!cache[key]) {
    const separator = url.indexOf('?') === -1 ? '?' : '&';
    cache[key] = window.fetch(`${url}${separator}days=${days}`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`Analytics data request failed with status ${response.status}`);
        }
        return response.json();
      })
      .finally(() => {
        setTimeout(() => { delete cache[key]; }, CACHE_TTL);
      });
  }
  return cache[key];
};

import { useEffect, useState } from 'react';

/**
 * The value, once it stops changing for `delayMs`. Use it for search boxes so the panel
 * API is queried after the user pauses typing, not on every key.
 */
export function useDebouncedValue<T>(value: T, delayMs = 300): T {
    const [debounced, setDebounced] = useState(value);

    useEffect(() => {
        const timeout = window.setTimeout(() => setDebounced(value), delayMs);

        return () => window.clearTimeout(timeout);
    }, [value, delayMs]);

    return debounced;
}

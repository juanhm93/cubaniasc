import { isAxiosError } from 'axios';
import { useCallback, useEffect, useState } from 'react';
import apiClient from '@/services/apiClient';

type QueryResult = {
    key: string;
    error: PanelQueryError | null;
};

export type PanelQueryError = {
    status: number | null;
    message: string | null;
};

export type PanelQuery<T> = {
    /** Last successful response; kept while a new one loads so tables don't flash empty. */
    data: T | null;
    error: PanelQueryError | null;
    /** True until the first response (or error) for the current URL arrives. */
    isLoading: boolean;
    /** True while any request is in flight, including refetches. */
    isFetching: boolean;
    refetch: () => void;
    /** Replace the cached data locally, e.g. after a write that returns the updated row. */
    setData: (updater: (current: T | null) => T | null) => void;
};

/**
 * Reads JSON from the panel API (`/api/panel/v1`) with the web session cookie.
 *
 * Pass a Wayfinder URL (`places.url()`, `index.url({ query: { page } })`); changing it
 * refetches and aborts the previous request. Pass `null` to wait (e.g. until a filter is set).
 *
 * Reads use this hook; writes that need validation errors or optimistic updates can use
 * Inertia's `useHttp` against the same endpoints.
 */
export function usePanelQuery<T>(url: string | null): PanelQuery<T> {
    const [reloadToken, setReloadToken] = useState(0);
    const [result, setResult] = useState<QueryResult | null>(null);
    const [lastData, setLastData] = useState<T | null>(null);

    const key = url === null ? null : `${url}#${reloadToken}`;

    useEffect(() => {
        if (url === null || key === null) {
            return;
        }

        const controller = new AbortController();

        apiClient
            .get<T>(url, { signal: controller.signal })
            .then((response) => {
                setLastData(response.data);
                setResult({ key, error: null });
            })
            .catch((error: unknown) => {
                if (controller.signal.aborted) {
                    return;
                }

                setResult({ key, error: toQueryError(error) });
            });

        return () => controller.abort();
    }, [url, key]);

    const refetch = useCallback(() => setReloadToken((token) => token + 1), []);

    const setData = useCallback(
        (updater: (current: T | null) => T | null) => setLastData(updater),
        [],
    );

    const isFetching = key !== null && result?.key !== key;

    return {
        data: lastData,
        error: isFetching ? null : (result?.error ?? null),
        isLoading: isFetching && lastData === null,
        isFetching,
        refetch,
        setData,
    };
}

function toQueryError(error: unknown): PanelQueryError {
    if (isAxiosError(error)) {
        const message = (
            error.response?.data as { message?: unknown } | undefined
        )?.message;

        return {
            status: error.response?.status ?? null,
            message: typeof message === 'string' ? message : null,
        };
    }

    return { status: null, message: null };
}

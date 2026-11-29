/**
 * Response shapes of the internal panel API (`/api/panel/v1`).
 * Contract: docs/api/panel/v1/openapi.yaml
 */

/** A single resource: `{ data: T }`. */
export type PanelResource<T> = {
    data: T;
};

/** A non-paginated list: `{ data: T[] }`. */
export type PanelCollection<T> = {
    data: T[];
};

/** A paginated list, as Laravel API Resources serialize a paginator. */
export type PanelPaginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        path: string;
        per_page: number;
        to: number | null;
        total: number;
    };
};

export type PanelUser = {
    id: number;
    name: string;
    email: string;
    company_id: number | null;
    is_owner: boolean;
    role: { slug: string; name: string } | null;
    abilities: Record<string, boolean>;
};

export type PanelOption = {
    id: number;
    name: string;
};

export type PanelLevelOption = {
    id: number;
    name: string;
    label: string;
    dance_type: { id: number; name: string } | null;
};

export type PanelCourseOption = {
    id: number;
    label: string;
    level_id: number | null;
    is_active: boolean;
};

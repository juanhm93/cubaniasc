import {
    destroy as destroyDanceTypeRoute,
    reorder as reorderDanceTypesRoute,
    store as storeDanceTypeRoute,
    update as updateDanceTypeRoute,
} from '@/routes/panel/v1/dance-types';
import { reorder as reorderLevelsRoute } from '@/routes/panel/v1/dance-types/levels';
import {
    destroy as destroyLevelContentRoute,
    update as updateLevelContentRoute,
} from '@/routes/panel/v1/level-contents';
import {
    destroy as destroyLevelRoute,
    store as storeLevelRoute,
} from '@/routes/panel/v1/levels';
import {
    reorder as reorderLevelContentsRoute,
    store as storeLevelContentRoute,
} from '@/routes/panel/v1/levels/contents';
import apiClient from '@/services/apiClient';
import type { PanelResource } from '@/types/panel';

/**
 * Writes of the content catalog against the panel API (`/api/panel/v1`). Reads go
 * through `usePanelQuery`. Each write resolves with the resource the API returns.
 */

type DanceTypePayload = {
    name: string;
    description: string | null;
};

type LevelPayload = DanceTypePayload & {
    dance_type_id: number;
};

type LevelContentPayload = {
    name?: string;
    description?: string | null;
    video_url?: string | null;
};

export const createDanceType = async (
    payload: DanceTypePayload,
): Promise<unknown> => {
    const response = await apiClient.post<PanelResource<unknown>>(
        storeDanceTypeRoute.url(),
        payload,
    );

    return response.data.data;
};

export const updateDanceType = async (
    id: number,
    payload: DanceTypePayload,
): Promise<unknown> => {
    const response = await apiClient.patch<PanelResource<unknown>>(
        updateDanceTypeRoute.url(id),
        payload,
    );

    return response.data.data;
};

export const deleteDanceType = async (id: number): Promise<void> => {
    await apiClient.delete(destroyDanceTypeRoute.url(id));
};

export const reorderDanceTypes = async (ids: number[]): Promise<void> => {
    await apiClient.post(reorderDanceTypesRoute.url(), { ids });
};

export const createLevel = async (payload: LevelPayload): Promise<unknown> => {
    const response = await apiClient.post<PanelResource<unknown>>(
        storeLevelRoute.url(),
        payload,
    );

    return response.data.data;
};

export const deleteLevel = async (id: number): Promise<void> => {
    await apiClient.delete(destroyLevelRoute.url(id));
};

export const reorderLevels = async (
    danceTypeId: number,
    ids: number[],
): Promise<void> => {
    await apiClient.post(reorderLevelsRoute.url(danceTypeId), { ids });
};

export const createLevelContent = async (
    levelId: number,
    payload: LevelContentPayload,
): Promise<unknown> => {
    const response = await apiClient.post<PanelResource<unknown>>(
        storeLevelContentRoute.url(levelId),
        payload,
    );

    return response.data.data;
};

export const updateLevelContent = async (
    id: number,
    payload: LevelContentPayload,
): Promise<unknown> => {
    const response = await apiClient.patch<PanelResource<unknown>>(
        updateLevelContentRoute.url(id),
        payload,
    );

    return response.data.data;
};

export const deleteLevelContent = async (id: number): Promise<void> => {
    await apiClient.delete(destroyLevelContentRoute.url(id));
};

export const reorderLevelContents = async (
    levelId: number,
    ids: number[],
): Promise<void> => {
    await apiClient.post(reorderLevelContentsRoute.url(levelId), { ids });
};

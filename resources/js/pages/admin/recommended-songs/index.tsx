import { Head, router, useForm } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import type { FormEventHandler } from 'react';
import ConfirmDeleteDialog from '@/components/content/confirm-delete-dialog';
import SongLibraryDialog from '@/components/content/song-library-dialog';
import type { ChosenSongFile } from '@/components/content/song-library-dialog';
import InputError from '@/components/input-error';
import PanelPagination from '@/components/panel-pagination';
import PanelQueryState from '@/components/panel-query-state';
import { SongPlayer } from '@/components/song-player';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { usePanelQuery } from '@/hooks/use-panel-query';
import { useTranslation } from '@/i18n/use-translation';
import { readableFileName, suggestSongFields } from '@/lib/song-file-name';
import { cn } from '@/lib/utils';
import admin from '@/routes/admin';
import { levels as levelOptionsRoute } from '@/routes/panel/v1/options';
import { index as recommendedSongsIndex } from '@/routes/panel/v1/recommended-songs';
import {
    getSongPreviewUrl,
    getSongStreamUrl,
    songDownloadUrl,
} from '@/services/songLibraryService';
import type {
    PanelCollection,
    PanelLevelOption,
    PanelOption,
    PanelPaginated,
    RecommendedSongRow,
} from '@/types/panel';

type DanceTypeLevels = {
    id: number;
    name: string;
    levels: PanelOption[];
};

type ActiveFilter = '' | '1' | '0';

type RecommendedSongsIndexProps = {
    filters: {
        search?: string | null;
        level_id?: string | null;
        is_active?: string | null;
    };
};

type Filters = {
    search: string;
    level_id: string;
    is_active: ActiveFilter;
};

type SongFormData = {
    title: string;
    artist: string;
    audio_file_path: string | null;
    duration_seconds: number | null;
    is_active: boolean;
    level_ids: number[];
};

const emptyForm: SongFormData = {
    title: '',
    artist: '',
    audio_file_path: null,
    duration_seconds: null,
    is_active: true,
    level_ids: [],
};

function toActiveFilter(value: string | null | undefined): ActiveFilter {
    return value === '1' || value === '0' ? value : '';
}

function withoutEmpty(
    query: Record<string, string | number>,
): Record<string, string | number> {
    return Object.fromEntries(
        Object.entries(query).filter((entry) => entry[1] !== ''),
    );
}

/**
 * The form's level checkboxes, grouped by dance type in catalog order.
 */
function groupByDanceType(levels: PanelLevelOption[]): DanceTypeLevels[] {
    const groups = new Map<number, DanceTypeLevels>();

    for (const level of levels) {
        if (level.dance_type === null) {
            continue;
        }

        const group = groups.get(level.dance_type.id) ?? {
            id: level.dance_type.id,
            name: level.dance_type.name,
            levels: [],
        };

        group.levels.push({ id: level.id, name: level.name });
        groups.set(level.dance_type.id, group);
    }

    return [...groups.values()];
}

function fileNameOf(key: string): string {
    return readableFileName(key.split('/').pop() ?? key);
}

function SongRowPlayer({ song }: { song: RecommendedSongRow }) {
    const { t } = useTranslation();
    const loadUrl = useCallback(() => getSongStreamUrl(song.id), [song.id]);

    if (!song.audio.available) {
        return (
            <div className="grid gap-1">
                <span className="truncate text-sm font-medium">
                    {song.title}
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    {song.artist}
                </span>
                <Badge variant="outline" className="w-fit">
                    {t('admin.recommendedSongs.noFile')}
                </Badge>
            </div>
        );
    }

    return (
        <SongPlayer
            title={song.title}
            artist={song.artist}
            loadUrl={loadUrl}
            durationSeconds={song.audio.duration_seconds}
            downloadHref={songDownloadUrl(song.id)}
            compact
        />
    );
}

function ChosenFilePlayer({ fileKey }: { fileKey: string }) {
    const loadUrl = useCallback(() => getSongPreviewUrl(fileKey), [fileKey]);

    return (
        <SongPlayer title={fileNameOf(fileKey)} loadUrl={loadUrl} autoLoad />
    );
}

export default function AdminRecommendedSongsIndex({
    filters: initialFilters,
}: RecommendedSongsIndexProps) {
    const { t } = useTranslation();
    const [filters, setFilters] = useState<Filters>({
        search: initialFilters.search ?? '',
        level_id: initialFilters.level_id ?? '',
        is_active: toActiveFilter(initialFilters.is_active),
    });
    const [page, setPage] = useState(1);
    const [formDialogOpen, setFormDialogOpen] = useState(false);
    const [libraryOpen, setLibraryOpen] = useState(false);
    const [editingSong, setEditingSong] = useState<RecommendedSongRow | null>(
        null,
    );
    const [songToDelete, setSongToDelete] = useState<RecommendedSongRow | null>(
        null,
    );
    const [deletingSong, setDeletingSong] = useState(false);

    const form = useForm<SongFormData>(emptyForm);

    const debouncedSearch = useDebouncedValue(filters.search.trim());

    const songsQuery = usePanelQuery<PanelPaginated<RecommendedSongRow>>(
        recommendedSongsIndex.url({
            query: withoutEmpty({
                search: debouncedSearch,
                level_id: filters.level_id,
                is_active: filters.is_active,
                page,
            }),
        }),
    );
    const levelOptionsQuery = usePanelQuery<PanelCollection<PanelLevelOption>>(
        levelOptionsRoute.url(),
    );

    const levelOptions = levelOptionsQuery.data?.data ?? [];
    const danceTypes = groupByDanceType(levelOptions);

    const hasFilters =
        filters.search.trim() !== '' ||
        filters.level_id !== '' ||
        filters.is_active !== '';

    /** Keep the filters in the address bar so a reload or a shared link opens the same list. */
    function syncUrl(next: Filters): void {
        router.replace({
            url: admin.recommendedSongs.index.url({
                query: withoutEmpty({
                    search: next.search.trim(),
                    level_id: next.level_id,
                    is_active: next.is_active,
                }),
            }),
            preserveScroll: true,
            preserveState: true,
        });
    }

    function updateFilters(changes: Partial<Filters>): void {
        const next = { ...filters, ...changes };

        setFilters(next);
        setPage(1);
        syncUrl(next);
    }

    function clearFilters(): void {
        updateFilters({ search: '', level_id: '', is_active: '' });
    }

    const openCreateDialog = (): void => {
        setEditingSong(null);
        form.clearErrors();
        form.setData(emptyForm);
        setFormDialogOpen(true);
    };

    const openEditDialog = (song: RecommendedSongRow): void => {
        setEditingSong(song);
        form.clearErrors();
        form.setData({
            title: song.title,
            artist: song.artist,
            audio_file_path: song.audio_file_path,
            duration_seconds: song.audio.duration_seconds,
            is_active: song.is_active,
            level_ids: song.levels.map((level) => level.id),
        });
        setFormDialogOpen(true);
    };

    /**
     * Prefills from the file name what staff has not written yet.
     */
    const chooseFile = (file: ChosenSongFile): void => {
        const suggestion = suggestSongFields(file.name);

        form.clearErrors('audio_file_path');
        form.setData({
            ...form.data,
            title: form.data.title || suggestion.title,
            artist: form.data.artist || suggestion.artist,
            audio_file_path: file.key,
            duration_seconds: file.durationSeconds,
        });
    };

    const toggleLevel = (levelId: number, checked: boolean): void => {
        form.setData(
            'level_ids',
            checked
                ? [...form.data.level_ids, levelId]
                : form.data.level_ids.filter((id) => id !== levelId),
        );
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        const options = {
            preserveScroll: true,
            preserveState: true,
            preserveUrl: true,
            onSuccess: () => {
                setFormDialogOpen(false);
                songsQuery.refetch();
            },
        };

        if (editingSong === null) {
            form.post(admin.recommendedSongs.store.url(), options);

            return;
        }

        form.patch(admin.recommendedSongs.update.url(editingSong.id), options);
    };

    const confirmDeleteSong = (): void => {
        if (songToDelete === null) {
            return;
        }

        const wasLastRowOfPage = page > 1 && songsQuery.data?.data.length === 1;

        router.delete(admin.recommendedSongs.destroy.url(songToDelete.id), {
            preserveScroll: true,
            preserveState: true,
            preserveUrl: true,
            onStart: () => setDeletingSong(true),
            onSuccess: () => {
                setSongToDelete(null);

                if (wasLastRowOfPage) {
                    setPage(page - 1);

                    return;
                }

                songsQuery.refetch();
            },
            onFinish: () => setDeletingSong(false),
        });
    };

    const levelErrors = Object.entries(form.errors)
        .filter(([key]) => key.startsWith('level_ids'))
        .map(([, message]) => message);

    return (
        <>
            <Head title={t('admin.recommendedSongs.title')} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative flex min-h-[100vh] flex-1 flex-col gap-4 overflow-hidden rounded-xl border border-sidebar-border/70 p-4 md:min-h-min dark:border-sidebar-border">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold">
                                {t('admin.recommendedSongs.title')}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {t('admin.recommendedSongs.description')}
                            </p>
                        </div>
                        <Button type="button" onClick={openCreateDialog}>
                            {t('admin.recommendedSongs.createSong')}
                        </Button>
                    </div>

                    <form
                        onSubmit={(event) => event.preventDefault()}
                        className="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-2 lg:grid-cols-4 dark:border-sidebar-border"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-search">
                                {t('admin.recommendedSongs.song')}
                            </Label>
                            <Input
                                id="filter-search"
                                type="search"
                                value={filters.search}
                                onChange={(event) =>
                                    updateFilters({
                                        search: event.target.value,
                                    })
                                }
                                placeholder={t(
                                    'admin.recommendedSongs.searchPlaceholder',
                                )}
                                className="h-9"
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-level">
                                {t('common.level')}
                            </Label>
                            <select
                                id="filter-level"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.level_id}
                                onChange={(event) =>
                                    updateFilters({
                                        level_id: event.target.value,
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                {levelOptions.map((level) => (
                                    <option key={level.id} value={level.id}>
                                        {level.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-status">
                                {t('common.status')}
                            </Label>
                            <select
                                id="filter-status"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={filters.is_active}
                                onChange={(event) =>
                                    updateFilters({
                                        is_active: toActiveFilter(
                                            event.target.value,
                                        ),
                                    })
                                }
                            >
                                <option value="">{t('common.all')}</option>
                                <option value="1">
                                    {t('common.activeFemale')}
                                </option>
                                <option value="0">
                                    {t('common.inactiveFemale')}
                                </option>
                            </select>
                        </div>
                        <div className="flex items-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9"
                                onClick={clearFilters}
                                disabled={!hasFilters}
                            >
                                {t('admin.recommendedSongs.clearFilters')}
                            </Button>
                        </div>
                    </form>

                    <PanelQueryState
                        query={songsQuery}
                        skeletonRows={8}
                        isEmpty={(result) => result.data.length === 0}
                        empty={
                            <p className="px-3 py-8 text-center text-sm text-muted-foreground">
                                {hasFilters
                                    ? t(
                                          'admin.recommendedSongs.noSongsWithFilters',
                                      )
                                    : t('admin.recommendedSongs.noSongs')}
                            </p>
                        }
                    >
                        {(result) => (
                            <>
                                <div
                                    className={cn(
                                        '-mx-4 overflow-x-auto px-4 transition-opacity md:mx-0 md:px-0',
                                        songsQuery.isFetching && 'opacity-60',
                                    )}
                                    aria-busy={songsQuery.isFetching}
                                >
                                    <table className="w-full min-w-[720px] caption-bottom border-collapse text-sm">
                                        <thead>
                                            <tr className="border-b border-sidebar-border/70">
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t(
                                                        'admin.recommendedSongs.song',
                                                    )}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('navigation.levels')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-left align-middle font-medium text-muted-foreground">
                                                    {t('common.status')}
                                                </th>
                                                <th className="h-11 px-3 py-2 text-right align-middle font-medium text-muted-foreground">
                                                    {t('common.actions')}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {result.data.map((song) => (
                                                <tr
                                                    key={song.id}
                                                    className="border-b border-sidebar-border/70 last:border-0"
                                                >
                                                    <td className="w-1/2 max-w-0 min-w-72 px-3 py-3 align-middle">
                                                        <SongRowPlayer
                                                            song={song}
                                                        />
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        <div className="flex flex-wrap gap-1">
                                                            {song.levels.map(
                                                                (level) => (
                                                                    <Badge
                                                                        key={
                                                                            level.id
                                                                        }
                                                                        variant="secondary"
                                                                    >
                                                                        {
                                                                            level.name
                                                                        }
                                                                    </Badge>
                                                                ),
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-3 align-middle">
                                                        <Badge
                                                            variant={
                                                                song.is_active
                                                                    ? 'default'
                                                                    : 'outline'
                                                            }
                                                        >
                                                            {song.is_active
                                                                ? t(
                                                                      'common.activeFemale',
                                                                  )
                                                                : t(
                                                                      'common.inactiveFemale',
                                                                  )}
                                                        </Badge>
                                                    </td>
                                                    <td className="px-3 py-3 text-right align-middle">
                                                        <div className="flex items-center justify-end gap-3">
                                                            <button
                                                                type="button"
                                                                className="text-sm text-primary underline-offset-4 hover:underline"
                                                                onClick={() =>
                                                                    openEditDialog(
                                                                        song,
                                                                    )
                                                                }
                                                            >
                                                                {t(
                                                                    'common.edit',
                                                                )}
                                                            </button>
                                                            <button
                                                                type="button"
                                                                className="text-sm text-destructive underline-offset-4 hover:underline"
                                                                onClick={() =>
                                                                    setSongToDelete(
                                                                        song,
                                                                    )
                                                                }
                                                            >
                                                                {t(
                                                                    'common.delete',
                                                                )}
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <PanelPagination
                                    meta={result.meta}
                                    onPageChange={setPage}
                                    disabled={songsQuery.isFetching}
                                />
                            </>
                        )}
                    </PanelQueryState>
                </div>
            </div>

            <Dialog open={formDialogOpen} onOpenChange={setFormDialogOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto">
                    <form onSubmit={submit} className="grid gap-4">
                        <DialogHeader>
                            <DialogTitle>
                                {editingSong === null
                                    ? t('admin.recommendedSongs.newSong')
                                    : t('admin.recommendedSongs.editSong')}
                            </DialogTitle>
                            <DialogDescription>
                                {t('admin.recommendedSongs.formDescription')}
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-2">
                            <Label>{t('admin.recommendedSongs.file')}</Label>
                            {form.data.audio_file_path ? (
                                <ChosenFilePlayer
                                    key={form.data.audio_file_path}
                                    fileKey={form.data.audio_file_path}
                                />
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    {t('admin.recommendedSongs.fileHint')}
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                className="w-fit"
                                onClick={() => setLibraryOpen(true)}
                            >
                                {form.data.audio_file_path
                                    ? t('admin.recommendedSongs.changeFile')
                                    : t('admin.recommendedSongs.chooseFile')}
                            </Button>
                            <InputError message={form.errors.audio_file_path} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="song-title">
                                {t('admin.recommendedSongs.songTitle')}
                            </Label>
                            <Input
                                id="song-title"
                                name="title"
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="song-artist">
                                {t('admin.recommendedSongs.artist')}
                            </Label>
                            <Input
                                id="song-artist"
                                name="artist"
                                value={form.data.artist}
                                onChange={(e) =>
                                    form.setData('artist', e.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.artist} />
                        </div>

                        <fieldset className="grid gap-3">
                            <legend className="mb-1 text-sm font-medium">
                                {t('navigation.levels')}
                            </legend>
                            {levelOptionsQuery.isLoading ? (
                                <div className="grid grid-cols-2 gap-2">
                                    {Array.from({ length: 4 }, (_, index) => (
                                        <Skeleton key={index} className="h-5" />
                                    ))}
                                </div>
                            ) : levelOptionsQuery.error !== null ? (
                                <div className="flex flex-wrap items-center gap-3 text-sm text-destructive">
                                    {t('common.loadError')}
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={levelOptionsQuery.refetch}
                                    >
                                        {t('common.retry')}
                                    </Button>
                                </div>
                            ) : danceTypes.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('admin.recommendedSongs.noLevels')}
                                </p>
                            ) : (
                                danceTypes.map((danceType) => (
                                    <div
                                        key={danceType.id}
                                        className="grid gap-2"
                                    >
                                        <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                            {danceType.name}
                                        </p>
                                        <div className="grid grid-cols-2 gap-2">
                                            {danceType.levels.map((level) => (
                                                <label
                                                    key={level.id}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <Checkbox
                                                        checked={form.data.level_ids.includes(
                                                            level.id,
                                                        )}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            toggleLevel(
                                                                level.id,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                    {level.name}
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                ))
                            )}
                            <InputError message={levelErrors[0]} />
                        </fieldset>

                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={form.data.is_active}
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', checked === true)
                                }
                            />
                            {t('admin.recommendedSongs.activeLabel')}
                        </label>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => setFormDialogOpen(false)}
                            >
                                {t('common.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing
                                    ? t('common.saving')
                                    : t('common.save')}
                            </Button>
                        </DialogFooter>
                    </form>

                    <SongLibraryDialog
                        songId={editingSong?.id ?? null}
                        open={libraryOpen}
                        onOpenChange={setLibraryOpen}
                        onChoose={chooseFile}
                    />
                </DialogContent>
            </Dialog>

            <ConfirmDeleteDialog
                open={songToDelete !== null}
                title={t('admin.recommendedSongs.deleteSong')}
                description={t('admin.recommendedSongs.deleteConfirm', {
                    name: songToDelete?.title ?? '',
                })}
                confirming={deletingSong}
                onOpenChange={(open) => {
                    if (!open && !deletingSong) {
                        setSongToDelete(null);
                    }
                }}
                onConfirm={confirmDeleteSong}
            />
        </>
    );
}

AdminRecommendedSongsIndex.layout = {
    breadcrumbs: [
        {
            title: 'navigation.recommendedSongs',
            href: admin.recommendedSongs.index.url(),
        },
    ],
};

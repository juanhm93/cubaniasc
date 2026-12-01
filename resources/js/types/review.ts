export type ReviewStudent = {
    id: number;
    name: string;
};

export type ReviewLevel = {
    id: number;
    name: string;
    slug: string;
    review_duration_seconds: number;
};

export type ReviewAuth = {
    token: string;
    student: ReviewStudent;
    level: ReviewLevel;
};

export type ReviewLevelContent = {
    id: number;
    level_id: number;
    level_name?: string | null;
    name: string;
    description: string | null;
    video_url: string | null;
    video: ReviewFigureVideo;
    sort_order: number;
};

export type ReviewFigureVideo = {
    available: boolean;
    size_bytes: number | null;
    duration_seconds: number | null;
    version: number;
};

export type ReviewSession = {
    id: number;
    level_id: number;
    started_at: string;
    expires_at: string;
    completed: boolean;
    completed_at: string | null;
    duration_seconds: number;
    remaining_seconds: number;
    expired: boolean;
    quiz_max: number;
    /** Figures offered and to choose, set by the student's course. */
    figure_options_count?: number;
    figure_selection_count?: number;
    /** Each review level offers its own figures, shown in one tab per level. */
    figure_options_by_level?: boolean;
    quiz_answered_count?: number;
    selected_figures?: ReviewLevelContent[];
    level?: ReviewLevel;
};

export type ReviewSong = {
    id: number;
    title: string;
    artist: string;
    audio: {
        available: boolean;
        format: string | null;
        size_bytes: number | null;
        duration_seconds: number | null;
        version: number;
    };
};

export type ReviewQuizOption = {
    id: number;
    description: string;
};

export type ReviewQuizItem = {
    id: number;
    type: 'figure' | 'fun_fact';
    prompt: string;
    options: ReviewQuizOption[];
};

export type ReviewStreakDay = {
    date: string;
    completed: boolean;
};

export type ReviewStreak = {
    current_streak: number;
    last_review_at: string | null;
    recent_days: ReviewStreakDay[];
    next_day_starts_at: string;
};

export type ReviewStep =
    | 'identify'
    | 'dashboard'
    | 'figures-select'
    | 'figures-review'
    | 'quiz-prompt'
    | 'quiz'
    | 'songs'
    | 'complete'
    | 'locked'
    | 'expired';

export type QuizFeedback = {
    is_correct: boolean;
    correct_option_id: number | null;
    answered_at: string;
};

export type CurrentSessionResult =
    | { status: 'active'; session: ReviewSession }
    | { status: 'none' }
    | { status: 'locked' };

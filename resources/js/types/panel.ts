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

export type PaymentStudentRow = {
    enrollment_id: number;
    student_id: number;
    course_id: number;
    student_name: string;
    student_email: string;
    course_label: string;
    last_payment_at: string | null;
    last_payment_in_selected_month_at: string | null;
};

export type PreRegistrationRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    country_label: string | null;
};

export type EnrollmentStatus = 'active' | 'completed' | 'withdrawn';

export type StudentEnrollmentRow = {
    id: number;
    student_id: number;
    student_name: string;
    student_email: string;
    course_id: number;
    course_label: string;
    level_name: string | null;
    status: EnrollmentStatus;
};

export type PanelStudent = {
    id: number;
    name: string;
    email: string;
    dni: string | null;
    birthday: string | null;
    phone: string | null;
    address: string | null;
    city: string | null;
    state: string | null;
    zip: string | null;
    country: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    enrollments: {
        id: number;
        course_id: number;
        course_label: string;
        status: EnrollmentStatus;
    }[];
};

export type OneTimeSessionType = 'workshop' | 'private_class' | 'event';

export type OneTimeSessionRow = {
    id: number;
    name: string;
    type: OneTimeSessionType;
    starts_at: string | null;
    ends_at: string | null;
    price: string | null;
    capacity: number | null;
    is_active: boolean;
    place_name: string | null;
    teacher_name: string | null;
    attendees_count: number;
};

export type CourseRow = {
    id: number;
    is_active: boolean;
    price: string;
    level_name: string | null;
    place_name: string | null;
    teacher_name: string | null;
    schedule_summary: string;
};

export type PanelCourse = {
    id: number;
    is_active: boolean;
    price: string;
    level: { id: number; name: string; slug: string } | null;
    place: PanelOption | null;
    teacher: PanelOption | null;
    schedule_slots: {
        weekday: number;
        weekday_label: string;
        starts_at: string;
        ends_at: string;
    }[];
    schedule_summary: string;
    levels_path: { level_id: number; name: string; sort_order: number }[];
    next_level: PanelOption | null;
    /** Class to open first: the latest one held up to today, or the latest one. */
    current_session_id: number | null;
};

export type CourseRosterStudent = {
    enrollment_id: number;
    student_id: number;
    student_name: string;
    student_email: string;
};

export type CourseSession = {
    id: number;
    session_date: string;
    starts_at: string | null;
    ends_at: string | null;
};

export type AttendanceStatus = 'present' | 'absent' | 'late' | 'excused';

export type StudentAttendance = {
    student_id: number;
    status: AttendanceStatus | null;
};

/** Attendance of one class day; `session` is null until someone is marked that day. */
export type CourseAttendanceOfDay = {
    date: string;
    session: CourseSession | null;
    students: StudentAttendance[];
};

export type StudentSessionAttendance = CourseSession & {
    status: AttendanceStatus | null;
};

export type CourseFigure = {
    id: number;
    name: string;
    sort_order: number;
    video_url: string | null;
    covered: boolean;
};

export type RecommendedSongRow = {
    id: number;
    title: string;
    artist: string;
    /** Key of the file in the bucket; the edit form sends it back to keep the same file. */
    audio_file_path: string | null;
    audio: {
        available: boolean;
        format: string | null;
        size_bytes: number | null;
        duration_seconds: number | null;
        version: number;
    };
    is_active: boolean;
    levels: PanelOption[];
};

export type EventItem = {
    id: number;
    title: string;
    description: string | null;
    location: string | null;
    category: string;
    source: 'local' | 'google';
    editable: boolean;
    all_day: boolean;
    starts_at: string;
    ends_at: string | null;
    start_date: string;
    end_date: string;
    form: {
        start_date: string;
        start_time: string | null;
        end_date: string | null;
        end_time: string | null;
    };
    html_link: string | null;
};

export type TaskRelated = {
    type: string;
    id: number;
    label: string;
};

export type TaskItem = {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    due_time: string | null;
    priority: 'low' | 'normal' | 'high';
    category: string;
    completed: boolean;
    completed_at: string | null;
    overdue: boolean;
    related: TaskRelated | null;
};

export type TaskOptions = {
    priorities: string[];
    categories: string[];
    related: Record<string, { id: number; label: string }[]>;
};

export type AlertSeverity = 'info' | 'warning' | 'danger';

export type TodayAlert = {
    type: string;
    severity: AlertSeverity;
    title: string;
    description: string | null;
    date: string | null;
    href: string | null;
};

export type UpcomingItem = {
    type: string;
    title: string;
    date: string;
    time: string | null;
    category?: string;
    href: string | null;
};

export type Workout = {
    id: number;
    workout_date: string;
    type: string;
    title: string;
    distance_km: number | null;
    duration_seconds: number | null;
    calories: number | null;
    rpe: number | null;
    notes: string | null;
};

export type HealthGoal = {
    id: number;
    title: string;
    description: string | null;
    type: string;
    status: string;
    target_value: number | null;
    current_value: number | null;
    unit: string | null;
    target_date: string | null;
    progress: number | null;
};

export type HabitDay = {
    date: string;
    done: boolean;
    future: boolean;
};

export type HabitWeek = {
    id: number;
    name: string;
    description: string | null;
    frequency: 'daily' | 'weekly';
    target_per_week: number | null;
    weekly_target: number;
    completed_this_week: number;
    done_today: boolean;
    days: HabitDay[];
};

export type HabitSummary = {
    id: number;
    name: string;
    description: string | null;
    frequency: 'daily' | 'weekly';
    target_per_week: number | null;
};

export type WeekSummary = {
    start: string;
    end: string;
    sessions: number;
    target: number | null;
    distance_km: number;
    duration_seconds: number;
    by_type: Record<string, number>;
};

export type HealthOptions = {
    workoutTypes: string[];
    distanceTypes: string[];
    goalTypes: string[];
    goalStatuses: string[];
};

export type TodayHealth = {
    sessions: number;
    target: number | null;
    distance_km: number;
    habits: { id: number; name: string; done_today: boolean }[];
    next_goal: {
        title: string;
        target_date: string | null;
        type: string;
    } | null;
};

export type Trip = {
    id: number;
    name: string;
    destination: string;
    starts_on: string;
    ends_on: string;
    description: string | null;
    status: string;
    phase: 'upcoming' | 'ongoing' | 'past' | 'cancelled';
    days: number;
    items_count?: number;
};

export type TripItem = {
    id: number;
    type: string;
    title: string;
    start_date: string | null;
    start_time: string | null;
    end_date: string | null;
    end_time: string | null;
    location: string | null;
    booking_reference: string | null;
    url: string | null;
    notes: string | null;
};

export type Person = {
    id: number;
    name: string;
    relationship: string | null;
    birthday_month: number | null;
    birthday_day: number | null;
    birth_year: number | null;
    phone: string | null;
    email: string | null;
    notes: string | null;
    last_seen_on: string | null;
    next_birthday: string | null;
    turning: number | null;
};

export type PersonalDocument = {
    id: number;
    name: string;
    type: string;
    identifier_masked: string | null;
    identifier_url: string | null;
    issued_on: string | null;
    expires_on: string | null;
    reminder_days_before: number | null;
    notes: string | null;
    status: 'none' | 'valid' | 'expiring' | 'expired';
    days_until_expiry: number | null;
    file: { name: string; size: number; mime: string; url: string } | null;
};

export type Memory = {
    id: number;
    title: string | null;
    content: string;
    category: string | null;
    happened_on: string | null;
    created_at: string;
    tags: { name: string; slug: string }[];
};

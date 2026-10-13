export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
};

export type Preferences = {
    timezone: string;
    locale: 'en' | 'es';
    date_format: 'd/m/Y' | 'm/d/Y' | 'Y-m-d';
    week_starts_on: number;
    units: 'metric' | 'imperial';
};

export type Auth = {
    user: User;
    preferences: Preferences;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};

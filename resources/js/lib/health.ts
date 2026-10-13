import {
    Bike,
    Dumbbell,
    Footprints,
    PersonStanding,
    Sparkles,
    Waves,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';

/** English label keys and icons for workout types. */
export const workoutTypes: Record<string, { label: string; icon: Component }> =
    {
        running: { label: 'Running', icon: Zap },
        strength: { label: 'Strength', icon: Dumbbell },
        cycling: { label: 'Cycling', icon: Bike },
        walking: { label: 'Walking', icon: Footprints },
        swimming: { label: 'Swimming', icon: Waves },
        mobility: { label: 'Mobility', icon: PersonStanding },
        other: { label: 'Other', icon: Sparkles },
    };

export const goalTypeLabels: Record<string, string> = {
    running: 'Running',
    strength: 'Strength',
    habit: 'Habit',
    race: 'Race',
    health: 'Health',
    other: 'Other',
};

export const goalStatusLabels: Record<string, string> = {
    active: 'Active',
    achieved: 'Achieved',
    abandoned: 'Abandoned',
};

export const KM_PER_MILE = 1.609344;

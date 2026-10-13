import {
    BedDouble,
    Bus,
    Car,
    MapPin,
    Plane,
    Ticket,
    TrainFront,
    Utensils,
    Sparkles,
} from '@lucide/vue';
import type { Component } from 'vue';

/** English label keys and icons for trip item types. */
export const tripItemTypes: Record<string, { label: string; icon: Component }> =
    {
        flight: { label: 'Flight', icon: Plane },
        train: { label: 'Train', icon: TrainFront },
        bus: { label: 'Bus', icon: Bus },
        hotel: { label: 'Accommodation', icon: BedDouble },
        restaurant: { label: 'Restaurant', icon: Utensils },
        activity: { label: 'Activity', icon: Sparkles },
        ticket: { label: 'Ticket', icon: Ticket },
        transport: { label: 'Transport', icon: Car },
        other: { label: 'Other', icon: MapPin },
    };

export const tripStatusLabels: Record<string, string> = {
    planned: 'Planned',
    booked: 'Booked',
    active: 'In progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

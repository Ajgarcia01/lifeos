import {
    Car,
    CreditCard,
    FileText,
    HeartPulse,
    House,
    IdCard,
    BookUser,
    ShieldCheck,
} from '@lucide/vue';
import type { Component } from 'vue';

/** English label keys and icons for document types. */
export const documentTypes: Record<string, { label: string; icon: Component }> =
    {
        dni: { label: 'ID card', icon: IdCard },
        passport: { label: 'Passport', icon: BookUser },
        driving_license: { label: 'Driving licence', icon: CreditCard },
        insurance: { label: 'Insurance', icon: ShieldCheck },
        vehicle: { label: 'Vehicle', icon: Car },
        home: { label: 'Home', icon: House },
        medical: { label: 'Medical', icon: HeartPulse },
        other: { label: 'Other', icon: FileText },
    };

export function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

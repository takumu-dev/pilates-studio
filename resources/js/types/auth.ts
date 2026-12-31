import type { Access } from '@/modules/people/types';

export type User = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    home_location_id: number | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = Access & {
    user: User;
};

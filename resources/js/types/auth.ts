import type { AvatarChoices } from './avatar';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar: AvatarChoices;
    email_verified_at: string | null;
    theme: string | null;
    background_design: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

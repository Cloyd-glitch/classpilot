export interface User {
    id: number;
    name: string;
    email: string;
    role: string | null;
}

export interface School {
    id: number;
    name: string;
}

export interface FlashMessages {
    status?: string | null;
}

export interface SharedData {
    auth: {
        user: User | null;
    };
    school: School | null;
    flash: FlashMessages;
    [key: string]: unknown;
}

declare module '@inertiajs/core' {
    // eslint-disable-next-line @typescript-eslint/no-empty-object-type -- Inertia requires interface merging for shared props
    interface PageProps extends SharedData {}
}

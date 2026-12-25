export type AuthUser = {
    id: number;
    name: string;
    email: string;
};

export type AuthOrganization = {
    id: number;
    name: string;
    slug?: string;
    role?: string;
};

export type AuthModule = {
    id: number;
    code: string;
    name: string;
    title: string;
};

export type AuthPermissions = {
    update: boolean;
    manageMembers: boolean;
    manageModules: boolean;
    audit: boolean;
    settings: boolean;
    manageDocuments: boolean;
    manageTasks: boolean;
};

export type SharedPageProps = {
    name: string;
    locale: 'hy' | 'en';
    translations: Record<string, unknown>;
    auth: {
        user: AuthUser | null;
        organization: AuthOrganization | null;
        role: string | null;
        can: AuthPermissions | null;
        modules: AuthModule[];
        organizations: AuthOrganization[];
        unreadNotifications: number;
    };
};

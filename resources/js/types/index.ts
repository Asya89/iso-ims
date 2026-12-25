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

export type SharedPageProps = {
    name: string;
    auth: {
        user: AuthUser | null;
        organization: AuthOrganization | null;
        role: string | null;
        modules: AuthModule[];
        organizations: AuthOrganization[];
    };
};

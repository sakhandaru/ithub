export type WorkspaceSummary = {
    id: string;
    name: string;
    timezone: string;
    role: string;
    can_manage: boolean;
};

export type WorkspaceContext = {
    active: WorkspaceSummary | null;
    available: Array<Pick<WorkspaceSummary, 'id' | 'name' | 'role'>>;
};

export type WorkspaceMember = {
    id: string;
    user: {
        id: number;
        name: string;
        email: string;
        avatar?: string | null;
    };
    role: string;
    role_label: string;
    joined_at: string;
};

export type UnitMember = {
    id: string;
    user: WorkspaceMember['user'];
};

export type WorkspaceUnit = {
    id: string;
    name: string;
    memberships: UnitMember[];
};

export type WorkspaceRoleOption = {
    value: string;
    label: string;
};

export type UnitContext = {
    active: {
        id: string;
        workspace_id: string;
        name: string;
        role: string | null;
        role_label: string | null;
        can_manage: boolean;
        can_view_analytics: boolean;
    } | null;
    available: Array<{ id: string; workspace_id: string; name: string }>;
};

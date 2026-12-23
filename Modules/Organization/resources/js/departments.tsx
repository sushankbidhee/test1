import {
    StatusBadge,
    type Column,
    type Field,
    type ResourceRecord,
} from '@core';

export interface Department extends ResourceRecord {
    code: string;
    name: string;
    name_ne: string | null;
    description: string | null;
    parent_id: string | null;
    parent?: { id: string; name: string } | null;
    status: 'active' | 'inactive';
}

export const departmentsColumns: Column<Department>[] = [
    { key: 'code', label: 'organization.code', sortable: true },
    { key: 'name', label: 'organization.name', sortable: true, primary: true },
    {
        key: 'parent',
        label: 'organization.parent',
        render: (row) => row.parent?.name ?? '—',
    },
    {
        key: 'status',
        label: 'organization.status',
        sortable: true,
        render: (row) => <StatusBadge status={row.status} />,
    },
];

export const departmentsFields: Field[] = [
    {
        name: 'code',
        type: 'text',
        label: 'organization.code',
        required: true,
        uppercase: true,
    },
    { name: 'name', type: 'text', label: 'organization.name', required: true },
    {
        name: 'name_ne',
        type: 'text',
        label: 'organization.name_ne',
        lang: 'ne',
    },
    {
        name: 'parent_id',
        type: 'select',
        label: 'organization.parent',
        source: 'departments/options',
    },
    {
        name: 'status',
        type: 'select',
        label: 'organization.status',
        required: true,
        default: 'active',
        options: [
            { value: 'active', label: 'core.status.active' },
            { value: 'inactive', label: 'core.status.inactive' },
        ],
    },
    {
        name: 'description',
        type: 'textarea',
        label: 'organization.description',
    },
];

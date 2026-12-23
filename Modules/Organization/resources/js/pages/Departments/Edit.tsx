import { ResourceForm } from '@core';
import { departmentsFields } from '../../departments';

export default function Edit({ id }: { id: string }) {
    return (
        <ResourceForm
            resource="departments"
            id={id}
            title="organization.edit_department"
            fields={departmentsFields}
        />
    );
}

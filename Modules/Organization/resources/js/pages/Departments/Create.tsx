import { ResourceForm } from '@core';
import { departmentsFields } from '../../departments';

export default function Create() {
    return (
        <ResourceForm
            resource="departments"
            title="organization.create_department"
            fields={departmentsFields}
        />
    );
}

import { ResourceList } from '@core';
import { departmentsColumns, type Department } from '../../departments';

export default function Index() {
    return (
        <ResourceList<Department>
            resource="departments"
            title="organization.departments"
            columns={departmentsColumns}
            include="parent"
        />
    );
}

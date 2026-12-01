import { Form } from '@inertiajs/react';
import MonitorApplicationController from '@/actions/App/Http/Controllers/Professor/MonitorApplicationController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

export function ApproveApplicationButton({
    applicationId,
}: {
    applicationId: number;
}) {
    return (
        <Form
            {...MonitorApplicationController.update.form(applicationId)}
            options={{ preserveScroll: true }}
        >
            {({ processing, errors }) => (
                <>
                    <Button
                        type="submit"
                        name="status"
                        value="approved"
                        size="sm"
                        className="h-11 w-full"
                        disabled={processing}
                    >
                        Aprovar
                    </Button>
                    <InputError message={errors.application} />
                </>
            )}
        </Form>
    );
}

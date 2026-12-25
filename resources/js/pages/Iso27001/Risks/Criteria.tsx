import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type ScaleOption = { value: string; label: string };

type CriteriaProps = {
    organization: { id: number; name: string };
    criteria: {
        methodology_name: string;
        methodology_description: string | null;
        likelihood_scale: ScaleOption[];
        consequence_scale: ScaleOption[];
        cia_scale: ScaleOption[];
        acceptance_criteria: string | null;
    };
    can: { configure: boolean };
};

export default function Criteria({ organization, criteria, can }: CriteriaProps) {
    const form = useForm({
        methodology_name: criteria.methodology_name,
        methodology_description: criteria.methodology_description ?? '',
        likelihood_scale: criteria.likelihood_scale,
        consequence_scale: criteria.consequence_scale,
        cia_scale: criteria.cia_scale,
        acceptance_criteria: criteria.acceptance_criteria ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put('/iso-27001/risks/criteria');
    }

    return (
        <AppLayout>
            <Head title="ISO/IEC 27001 risk criteria" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Information security risk criteria</h1>
                <p className="mt-2 text-sm text-slate-600">These scales belong only to ISO/IEC 27001 and are independent of ISO 22000 hazard evaluation.</p>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <label className="block text-sm">
                        <span className="text-slate-700">Methodology name</span>
                        <input
                            value={form.data.methodology_name}
                            onChange={(event) => form.setData('methodology_name', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            disabled={!can.configure}
                        />
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">Methodology description</span>
                        <textarea
                            value={form.data.methodology_description}
                            onChange={(event) => form.setData('methodology_description', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            rows={3}
                            disabled={!can.configure}
                        />
                    </label>
                    <ScaleEditor
                        title="Likelihood scale"
                        values={form.data.likelihood_scale}
                        disabled={!can.configure}
                        onChange={(likelihood_scale) => form.setData('likelihood_scale', likelihood_scale)}
                    />
                    <ScaleEditor
                        title="Consequence scale"
                        values={form.data.consequence_scale}
                        disabled={!can.configure}
                        onChange={(consequence_scale) => form.setData('consequence_scale', consequence_scale)}
                    />
                    <ScaleEditor
                        title="CIA impact scale"
                        values={form.data.cia_scale}
                        disabled={!can.configure}
                        onChange={(cia_scale) => form.setData('cia_scale', cia_scale)}
                    />
                    <label className="block text-sm">
                        <span className="text-slate-700">Acceptance criteria</span>
                        <textarea
                            value={form.data.acceptance_criteria}
                            onChange={(event) => form.setData('acceptance_criteria', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            rows={3}
                            disabled={!can.configure}
                        />
                    </label>
                    <div className="flex flex-wrap gap-3">
                        {can.configure ? (
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                Save criteria
                            </button>
                        ) : null}
                        <Link href="/iso-27001/risks" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            Back to risks
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}

function ScaleEditor({
    title,
    values,
    disabled,
    onChange,
}: {
    title: string;
    values: ScaleOption[];
    disabled: boolean;
    onChange: (values: ScaleOption[]) => void;
}) {
    return (
        <div>
            <h2 className="text-sm font-semibold text-slate-800">{title}</h2>
            <div className="mt-2 space-y-2">
                {values.map((option, index) => (
                    <div key={`${option.value}-${index}`} className="grid gap-2 md:grid-cols-2">
                        <input
                            value={option.value}
                            disabled={disabled}
                            onChange={(event) => {
                                const next = [...values];
                                next[index] = { ...option, value: event.target.value };
                                onChange(next);
                            }}
                            className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                        />
                        <input
                            value={option.label}
                            disabled={disabled}
                            onChange={(event) => {
                                const next = [...values];
                                next[index] = { ...option, label: event.target.value };
                                onChange(next);
                            }}
                            className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                ))}
            </div>
        </div>
    );
}

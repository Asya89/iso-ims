import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type ScaleOption = { value: string; label: string };

type CriteriaProps = {
    organization: { id: number; name: string };
    criteria: {
        methodology_name: string;
        methodology_description: string | null;
        severity_scale: ScaleOption[];
        likelihood_scale: ScaleOption[];
        evaluation_guidance: string | null;
    };
    can: { configure: boolean };
};

export default function Criteria({ organization, criteria, can }: CriteriaProps) {
    const form = useForm({
        methodology_name: criteria.methodology_name,
        methodology_description: criteria.methodology_description ?? '',
        severity_scale: criteria.severity_scale,
        likelihood_scale: criteria.likelihood_scale,
        evaluation_guidance: criteria.evaluation_guidance ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put('/iso-22000/hazards/criteria');
    }

    return (
        <AppLayout>
            <Head title="ISO 22000 hazard criteria" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Hazard evaluation criteria</h1>
                <p className="mt-2 text-sm text-slate-600">
                    These scales belong only to ISO 22000. They do not classify hazards as CCP or OPRP.
                </p>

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
                        title="Severity scale"
                        values={form.data.severity_scale}
                        disabled={!can.configure}
                        onChange={(severity_scale) => form.setData('severity_scale', severity_scale)}
                    />
                    <ScaleEditor
                        title="Likelihood scale"
                        values={form.data.likelihood_scale}
                        disabled={!can.configure}
                        onChange={(likelihood_scale) => form.setData('likelihood_scale', likelihood_scale)}
                    />
                    <label className="block text-sm">
                        <span className="text-slate-700">Evaluation guidance</span>
                        <textarea
                            value={form.data.evaluation_guidance}
                            onChange={(event) => form.setData('evaluation_guidance', event.target.value)}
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
                        <Link href="/iso-22000/hazards" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            Back to hazards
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

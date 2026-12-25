type EmptyStateProps = {
    title: string;
    description: string;
};

export default function EmptyState({ title, description }: EmptyStateProps) {
    return (
        <div className="rounded-md border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
            <p className="text-base font-semibold text-slate-800">{title}</p>
            <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">{description}</p>
        </div>
    );
}

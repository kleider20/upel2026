import { Head } from '@inertiajs/react';
import { CheckCircle2, ShieldAlert, ShieldCheck } from 'lucide-react';

type Props = {
    valid: boolean;
    code: string;
    procedure: {
        tracking_code: string;
        type_label: string;
        student_name: string | null;
        identity_document: string | null;
        career: string | null;
        campus: string | null;
        signed_by: string | null;
        signed_at: string | null;
        issued_at: string | null;
        document_hash_prefix: string | null;
    } | null;
};

export default function VerifyProcedure({ valid, code, procedure }: Props) {
    return (
        <>
            <Head title="Verificación de constancia" />
            <div className="min-h-screen bg-slate-50 px-4 py-10 text-slate-800">
                <div className="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                    <div className="mb-6 flex items-center gap-3">
                        <div className={`rounded-xl p-3 ${valid ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}`}>
                            {valid ? <ShieldCheck className="h-6 w-6" /> : <ShieldAlert className="h-6 w-6" />}
                        </div>
                        <div>
                            <p className="text-xs font-bold tracking-wide text-slate-500 uppercase">UPEL-IMPM</p>
                            <h1 className="text-xl font-bold text-slate-900">Verificación de constancia</h1>
                        </div>
                    </div>

                    <div className={`rounded-xl px-4 py-3 text-sm font-semibold ${valid ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : 'bg-red-50 text-red-800 ring-1 ring-red-200'}`}>
                        {valid ? 'Documento válido. La constancia fue emitida y firmada electrónicamente por la institución.' : 'No se encontró una constancia válida para este código de verificación.'}
                    </div>

                    <div className="mt-6 grid gap-3 text-sm">
                        <Row label="Código de verificación" value={code} mono />
                        {procedure && (
                            <>
                                <Row label="Código de trámite" value={procedure.tracking_code} mono />
                                <Row label="Tipo de documento" value={procedure.type_label} />
                                <Row label="Estudiante" value={procedure.student_name ?? 'N/A'} />
                                <Row label="Cédula" value={procedure.identity_document ?? 'N/A'} />
                                <Row label="Carrera" value={procedure.career ?? 'N/A'} />
                                <Row label="Núcleo" value={procedure.campus ?? 'N/A'} />
                                <Row label="Firmado por" value={procedure.signed_by ?? 'N/A'} />
                                <Row label="Fecha de firma" value={procedure.signed_at ?? 'N/A'} />
                                <Row label="Fecha de emisión" value={procedure.issued_at ?? 'N/A'} />
                                <Row label="Huella (prefijo SHA-256)" value={procedure.document_hash_prefix ? `${procedure.document_hash_prefix}…` : 'N/A'} mono />
                            </>
                        )}
                    </div>

                    {valid && (
                        <p className="mt-6 flex items-center gap-2 text-xs text-slate-500">
                            <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                            Esta verificación confirma la emisión institucional del documento, sin exponer datos sensibles.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}

function Row({ label, value, mono }: { label: string; value: string; mono?: boolean }) {
    return (
        <div className="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:items-start sm:justify-between">
            <span className="text-slate-500">{label}</span>
            <span className={`font-semibold text-slate-900 ${mono ? 'font-mono text-xs' : ''}`}>{value}</span>
        </div>
    );
}

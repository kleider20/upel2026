import { cn } from '@/lib/utils';

type RichTextToolbarProps = {
    id: string;
    className?: string;
};

/**
 * EN: Shared Quill toolbar with the full PrimeReact Editor toolset used across the system.
 * ES: Barra Quill compartida con el conjunto completo de herramientas del Editor de PrimeReact usado en todo el sistema.
 */
export function RichTextToolbar({ id, className }: RichTextToolbarProps) {
    return (
        <div
            id={id}
            className={cn(
                'ql-toolbar ql-snow rounded-t-xl border border-border bg-muted',
                className,
            )}
        >
            <span className="ql-formats">
                <select className="ql-header" defaultValue="" aria-label="Encabezado">
                    <option value="1">Título 1</option>
                    <option value="2">Título 2</option>
                    <option value="3">Subtítulo</option>
                    <option value="">Normal</option>
                </select>
                <select className="ql-font" defaultValue="sans-serif" aria-label="Fuente">
                    <option value="sans-serif">Sans Serif</option>
                    <option value="serif">Serif</option>
                    <option value="monospace">Monospace</option>
                </select>
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-bold" aria-label="Negrita" />
                <button type="button" className="ql-italic" aria-label="Cursiva" />
                <button type="button" className="ql-underline" aria-label="Subrayado" />
            </span>
            <span className="ql-formats">
                <select className="ql-color" aria-label="Color de texto" />
                <select className="ql-background" aria-label="Color de fondo" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-list" value="ordered" aria-label="Lista numerada" />
                <button type="button" className="ql-list" value="bullet" aria-label="Lista con viñetas" />
                <select className="ql-align" aria-label="Alineación" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-link" aria-label="Enlace" />
                <button type="button" className="ql-image" aria-label="Insertar imagen" />
                <button type="button" className="ql-code-block" aria-label="Bloque de código" />
                <button type="button" className="ql-clean" aria-label="Limpiar formato" />
            </span>
        </div>
    );
}

<?php

namespace App\Enums;

/**
 * Documents the applicant/student record can contain.
 * Documentos que puede contener el expediente del aspirante/estudiante.
 */
enum AdmissionDocumentType: string
{
    case TituloBachiller = 'titulo_bachiller';
    case NotasCertificadas = 'notas_certificadas';
    case Cedula = 'cedula';
    case Foto = 'foto';
    case PartidaNacimiento = 'partida_nacimiento';
    case RegistroSni = 'registro_sni';
    case ConstanciaAdmision = 'constancia_admision';

    /**
     * Human-readable label for the interface.
     * Etiqueta legible para la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::TituloBachiller => 'Título de bachiller',
            self::NotasCertificadas => 'Notas certificadas',
            self::Cedula => 'Cédula de identidad',
            self::Foto => 'Fotografía tipo carnet',
            self::PartidaNacimiento => 'Partida de nacimiento',
            self::RegistroSni => 'Registro Único del Sistema Nacional de Ingreso de Educación Universitaria',
            self::ConstanciaAdmision => 'Constancia de admisión',
        };
    }

    /**
     * Instructions for the applicant.
     * Indicaciones para el aspirante.
     */
    public function description(): string
    {
        return match ($this) {
            self::TituloBachiller => 'Fondo negro o título provisional emitido por el plantel (PDF).',
            self::NotasCertificadas => 'Constancia de notas de 1.º a 5.º año, firmada y sellada (PDF).',
            self::Cedula => 'Cédula de identidad vigente, ambas caras en un solo archivo (PDF).',
            self::Foto => 'Foto reciente, fondo blanco, sin gorra ni lentes oscuros.',
            self::PartidaNacimiento => 'Partida de nacimiento original o copia legible (PDF).',
            self::RegistroSni => 'Fotocopia del Registro Único del Sistema Nacional de Ingreso de Educación Universitaria (opcional en admisión, obligatoria para graduación).',
            self::ConstanciaAdmision => 'Constancia de admisión generada por el sistema.',
        };
    }

    /**
     * Indicates whether the document is required to approve the application.
     * Indica si el documento es obligatorio para aprobar la solicitud.
     */
    public function isRequired(): bool
    {
        return $this->requiredForAdmission();
    }

    /**
     * Required when the applicant submits the admission form.
     * Obligatorio al enviar la preinscripción.
     */
    public function requiredForAdmission(): bool
    {
        return in_array($this, [
            self::TituloBachiller,
            self::NotasCertificadas,
            self::Cedula,
            self::Foto,
            self::PartidaNacimiento,
        ], true);
    }

    /**
     * Required to close/grant graduation.
     * Obligatorio para cerrar/aprobar la graduación.
     */
    public function requiredForGraduation(): bool
    {
        return $this->requiredForAdmission() || $this === self::RegistroSni;
    }

    /**
     * Whether the applicant can upload this document during admission.
     * Si el aspirante puede subir este documento durante la admisión.
     */
    public function isUploadableByApplicant(): bool
    {
        return $this !== self::ConstanciaAdmision;
    }

    /**
     * Accepted formats per document type.
     * Formatos aceptados por tipo de documento.
     *
     * @return array<int, string>
     */
    public function acceptedMimes(): array
    {
        return match ($this) {
            self::Foto, self::RegistroSni => ['jpg', 'jpeg', 'png', 'pdf'],
            default => ['pdf'],
        };
    }

    /**
     * All admission-upload options for forms.
     * Opciones de carga para el formulario de admisión.
     *
     * @return array<int, array{value: string, label: string, description: string, required: bool, accept: string}>
     */
    public static function options(): array
    {
        return array_values(array_map(static fn (self $type): array => [
            'value' => $type->value,
            'label' => $type->label(),
            'description' => $type->description(),
            'required' => $type->requiredForAdmission(),
            'accept' => '.'.implode(',.', $type->acceptedMimes()),
        ], array_filter(self::cases(), static fn (self $type): bool => $type->isUploadableByApplicant())));
    }

    /**
     * Options for the public admission form (required + optional SNI).
     * Opciones para el formulario público (obligatorios + SNI opcional).
     *
     * @return array<int, array{value: string, label: string, description: string, required: bool, accept: string}>
     */
    public static function admissionOptions(): array
    {
        return self::options();
    }
}

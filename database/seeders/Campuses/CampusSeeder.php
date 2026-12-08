<?php

namespace Database\Seeders\Campuses;

use Database\Seeders\Concerns\ManagesCampuses;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds official UPEL campuses used by the system (idempotent).
 * ES: Siembra las sedes oficiales de la UPEL usadas por el sistema (idempotente).
 */
class CampusSeeder extends Seeder
{
    use ManagesCampuses;

    public function run(): void
    {
        // EN: LG-01 is the principal campus for La Guaira state.
        // ES: LG-01 es la sede principal del estado La Guaira.
        $this->seedCampus([
            'code' => 'LG-01',
            'name' => 'Extensión Académica Macuto',
            'full_name' => 'UPEL-IMPM · Extensión Académica La Guaira (Macuto)',
            'slug' => 'la-guaira-macuto',
            'state' => 'La Guaira',
            'municipality' => 'Vargas',
            'parish' => 'Macuto',
            'phone' => '+58 (212) 337-4510',
            'contact_email' => 'ea.laguaira@upel.edu.ve',
            'address' => 'Av. Álamo, Sector El Teleférico, Parroquia Macuto, Estado La Guaira',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m. / Sabatino 7:30 a.m. – 3:30 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPC-01',
            'name' => 'Instituto Pedagógico de Caracas',
            'full_name' => 'UPEL · Instituto Pedagógico de Caracas (IPC)',
            'slug' => 'caracas-ipc',
            'state' => 'Distrito Capital',
            'municipality' => 'Libertador',
            'parish' => 'El Paraíso',
            'phone' => '+58 (212) 443-1370',
            'contact_email' => 'ipc@upel.edu.ve',
            'address' => 'Av. Páez, El Paraíso, Caracas, Distrito Capital',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IMPM-01',
            'name' => 'Instituto de Mejoramiento Profesional del Magisterio',
            'full_name' => 'UPEL · Instituto de Mejoramiento Profesional del Magisterio (IMPM)',
            'slug' => 'caracas-impm',
            'state' => 'Miranda',
            'municipality' => 'Sucre',
            'parish' => 'Leoncio Martínez',
            'phone' => '+58 (212) 284-0222',
            'contact_email' => 'impm@upel.edu.ve',
            'address' => 'Av. Rómulo Gallegos, Edificio UPEL-IMPM, Dos Caminos, Municipio Sucre, Estado Miranda',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: false);

        $this->seedCampus([
            'code' => 'IPB-01',
            'name' => 'Instituto Pedagógico de Barquisimeto',
            'full_name' => 'UPEL · Instituto Pedagógico de Barquisimeto «Luis Beltrán Prieto Figueroa»',
            'slug' => 'barquisimeto-ipb',
            'state' => 'Lara',
            'municipality' => 'Iribarren',
            'parish' => 'Catedral',
            'phone' => '+58 (251) 251-3911',
            'contact_email' => 'ipb@upel.edu.ve',
            'address' => 'Av. La Salle, esquina Av. Morán, Barquisimeto, Estado Lara',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPMAR-01',
            'name' => 'Instituto Pedagógico de Maracay',
            'full_name' => 'UPEL · Instituto Pedagógico de Maracay «Rafael Alberto Escobar Lara»',
            'slug' => 'maracay-ipmar',
            'state' => 'Aragua',
            'municipality' => 'Girardot',
            'parish' => 'Las Delicias',
            'phone' => '+58 (243) 245-2270',
            'contact_email' => 'ipmar@upel.edu.ve',
            'address' => 'Av. Las Delicias, Sector El Limón, Maracay, Estado Aragua',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPM-01',
            'name' => 'Instituto Pedagógico de Maturín',
            'full_name' => 'UPEL · Instituto Pedagógico de Maturín «Antonio Lira Alcalá»',
            'slug' => 'maturin-ipm',
            'state' => 'Monagas',
            'municipality' => 'Maturín',
            'parish' => 'Maturín',
            'phone' => '+58 (291) 641-1545',
            'contact_email' => 'ipm@upel.edu.ve',
            'address' => 'Av. Bolívar, Sector Las Cocuizas, Maturín, Estado Monagas',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPMJMSM-01',
            'name' => 'Instituto Pedagógico de Miranda',
            'full_name' => 'UPEL · Instituto Pedagógico de Miranda «José Manuel Siso Martínez»',
            'slug' => 'miranda-ipmjmsm',
            'state' => 'Miranda',
            'municipality' => 'Sucre',
            'parish' => 'Petare',
            'phone' => '+58 (212) 241-6546',
            'contact_email' => 'ipmjmsm@upel.edu.ve',
            'address' => 'Av. Principal de La Urbina, sector El Símbolo, Petare, Estado Miranda',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPRM-01',
            'name' => 'Instituto Pedagógico Rural El Mácaro',
            'full_name' => 'UPEL · Instituto Pedagógico Rural El Mácaro «Luis Fermín»',
            'slug' => 'el-macaro-iprm',
            'state' => 'Aragua',
            'municipality' => 'Santiago Mariño',
            'parish' => 'Samán de Güere',
            'phone' => '+58 (244) 661-0140',
            'contact_email' => 'iprm@upel.edu.ve',
            'address' => 'Carretera Nacional Turmero–La Victoria, Sector El Mácaro, Turmero, Estado Aragua',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: false);

        $this->seedCampus([
            'code' => 'IPRGR-01',
            'name' => 'Instituto Pedagógico Rural Gervasio Rubio',
            'full_name' => 'UPEL · Instituto Pedagógico Rural «Gervasio Rubio»',
            'slug' => 'rubio-iprgr',
            'state' => 'Táchira',
            'municipality' => 'Junín',
            'parish' => 'Junín',
            'phone' => '+58 (276) 762-0332',
            'contact_email' => 'iprgr@upel.edu.ve',
            'address' => 'Avenida Principal de Rubio, Municipio Junín, Estado Táchira',
            'schedule' => 'Lunes a Viernes 8:00 a.m. – 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        // EN: Institutional master campus (Rectorado) used by the general landing contact block.
        // ES: Sede maestra institucional (Rectorado) usada por el contacto de la vista general.
        $this->seedCampus([
            'code' => 'RECT-00',
            'name' => 'Rectorado UPEL',
            'full_name' => 'Universidad Pedagógica Experimental Libertador · Rectorado',
            'slug' => 'rectorado-upel',
            'state' => 'Distrito Capital',
            'municipality' => 'Libertador',
            'parish' => 'Sucre',
            'phone' => '+58 (212) 860-5000',
            'contact_email' => 'admision@upel.edu.ve',
            'address' => 'Av. Sucre, Parque del Oeste, Catia, Caracas, Distrito Capital, Venezuela',
            'schedule' => 'Lunes a viernes · 8:00 AM - 4:00 PM',
            'is_active' => true,
            'is_master' => true,
        ], isPrincipalForState: false);
    }
}

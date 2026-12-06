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
            'name' => 'Extensi?n Acad?mica Macuto',
            'full_name' => 'UPEL-IMPM ? Extensi?n Acad?mica La Guaira (Macuto)',
            'slug' => 'la-guaira-macuto',
            'state' => 'La Guaira',
            'municipality' => 'Vargas',
            'parish' => 'Macuto',
            'phone' => '+58 (212) 337-4510',
            'contact_email' => 'ea.laguaira@upel.edu.ve',
            'address' => 'Av. ?lamo, Sector El Telef?rico, Parroquia Macuto, Estado La Guaira',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m. / Sabatino 7:30 a.m. ? 3:30 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPC-01',
            'name' => 'Instituto Pedag?gico de Caracas',
            'full_name' => 'UPEL ? Instituto Pedag?gico de Caracas (IPC)',
            'slug' => 'caracas-ipc',
            'state' => 'Distrito Capital',
            'municipality' => 'Libertador',
            'parish' => 'El Para?so',
            'phone' => '+58 (212) 443-1370',
            'contact_email' => 'ipc@upel.edu.ve',
            'address' => 'Av. P?ez, El Para?so, Caracas, Distrito Capital',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IMPM-01',
            'name' => 'Instituto de Mejoramiento Profesional del Magisterio',
            'full_name' => 'UPEL ? Instituto de Mejoramiento Profesional del Magisterio (IMPM)',
            'slug' => 'caracas-impm',
            'state' => 'Miranda',
            'municipality' => 'Sucre',
            'parish' => 'Leoncio Mart?nez',
            'phone' => '+58 (212) 284-0222',
            'contact_email' => 'impm@upel.edu.ve',
            'address' => 'Av. R?mulo Gallegos, Edificio UPEL-IMPM, Dos Caminos, Municipio Sucre, Estado Miranda',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: false);

        $this->seedCampus([
            'code' => 'IPB-01',
            'name' => 'Instituto Pedag?gico de Barquisimeto',
            'full_name' => 'UPEL ? Instituto Pedag?gico de Barquisimeto ?Luis Beltr?n Prieto Figueroa?',
            'slug' => 'barquisimeto-ipb',
            'state' => 'Lara',
            'municipality' => 'Iribarren',
            'parish' => 'Catedral',
            'phone' => '+58 (251) 251-3911',
            'contact_email' => 'ipb@upel.edu.ve',
            'address' => 'Av. La Salle, esquina Av. Mor?n, Barquisimeto, Estado Lara',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPMAR-01',
            'name' => 'Instituto Pedag?gico de Maracay',
            'full_name' => 'UPEL ? Instituto Pedag?gico de Maracay ?Rafael Alberto Escobar Lara?',
            'slug' => 'maracay-ipmar',
            'state' => 'Aragua',
            'municipality' => 'Girardot',
            'parish' => 'Las Delicias',
            'phone' => '+58 (243) 245-2270',
            'contact_email' => 'ipmar@upel.edu.ve',
            'address' => 'Av. Las Delicias, Sector El Lim?n, Maracay, Estado Aragua',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPM-01',
            'name' => 'Instituto Pedag?gico de Matur?n',
            'full_name' => 'UPEL ? Instituto Pedag?gico de Matur?n ?Antonio Lira Alcal??',
            'slug' => 'maturin-ipm',
            'state' => 'Monagas',
            'municipality' => 'Matur?n',
            'parish' => 'Matur?n',
            'phone' => '+58 (291) 641-1545',
            'contact_email' => 'ipm@upel.edu.ve',
            'address' => 'Av. Bol?var, Sector Las Cocuizas, Matur?n, Estado Monagas',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPMJMSM-01',
            'name' => 'Instituto Pedag?gico de Miranda',
            'full_name' => 'UPEL ? Instituto Pedag?gico de Miranda ?Jos? Manuel Siso Mart?nez?',
            'slug' => 'miranda-ipmjmsm',
            'state' => 'Miranda',
            'municipality' => 'Sucre',
            'parish' => 'Petare',
            'phone' => '+58 (212) 241-6546',
            'contact_email' => 'ipmjmsm@upel.edu.ve',
            'address' => 'Av. Principal de La Urbina, sector El S?mbolo, Petare, Estado Miranda',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);

        $this->seedCampus([
            'code' => 'IPRM-01',
            'name' => 'Instituto Pedag?gico Rural El M?caro',
            'full_name' => 'UPEL ? Instituto Pedag?gico Rural El M?caro ?Luis Ferm?n?',
            'slug' => 'el-macaro-iprm',
            'state' => 'Aragua',
            'municipality' => 'Santiago Mari?o',
            'parish' => 'Sam?n de G?ere',
            'phone' => '+58 (244) 661-0140',
            'contact_email' => 'iprm@upel.edu.ve',
            'address' => 'Carretera Nacional Turmero?La Victoria, Sector El M?caro, Turmero, Estado Aragua',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: false);

        $this->seedCampus([
            'code' => 'IPRGR-01',
            'name' => 'Instituto Pedag?gico Rural Gervasio Rubio',
            'full_name' => 'UPEL ? Instituto Pedag?gico Rural ?Gervasio Rubio?',
            'slug' => 'rubio-iprgr',
            'state' => 'T?chira',
            'municipality' => 'Jun?n',
            'parish' => 'Jun?n',
            'phone' => '+58 (276) 762-0332',
            'contact_email' => 'iprgr@upel.edu.ve',
            'address' => 'Avenida Principal de Rubio, Municipio Jun?n, Estado T?chira',
            'schedule' => 'Lunes a Viernes 8:00 a.m. ? 4:00 p.m.',
            'is_active' => true,
        ], isPrincipalForState: true);
    }
}

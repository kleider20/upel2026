<?php

use App\Services\DocumentDirectoryService;
use App\Support\AdmissionRecordStorage;

it('configures the b2 filesystem disk', function (): void {
    $disk = config('filesystems.disks.b2');

    expect($disk)->toBeArray()
        ->and($disk['driver'])->toBe('s3')
        ->and($disk['bucket'])->toBeString()
        ->and($disk['use_path_style_endpoint'])->toBeFalse()
        ->and($disk['throw'])->toBeFalse();
});

it('uses local document roots when documents disk is local', function (): void {
    config()->set('admissions.documents.disk', 'local');
    config()->set('admissions.documents.path', 'admisiones/sede');
    config()->set('admissions.documents.students_path', 'estudiantes/sede');

    expect(AdmissionRecordStorage::usesCloudDisk())->toBeFalse()
        ->and(AdmissionRecordStorage::admissionRoot())->toBe('admisiones/sede')
        ->and(AdmissionRecordStorage::studentRoot())->toBe('estudiantes/sede')
        ->and(AdmissionRecordStorage::publicRoot())->toBe('public');
});

it('prefixes private roots when documents disk is b2', function (): void {
    config()->set('admissions.documents.disk', 'b2');
    config()->set('admissions.documents.path', 'admisiones/sede');
    config()->set('admissions.documents.students_path', 'estudiantes/sede');

    expect(AdmissionRecordStorage::usesCloudDisk())->toBeTrue()
        ->and(AdmissionRecordStorage::admissionRoot())->toBe('private/admisiones/sede')
        ->and(AdmissionRecordStorage::studentRoot())->toBe('private/estudiantes/sede')
        ->and(AdmissionRecordStorage::publicRoot())->toBe('public');
});

it('exposes private and public storage roots in the document directory service', function (): void {
    config()->set('admissions.documents.disk', 'local');

    $roots = app(DocumentDirectoryService::class)->storageRoots();

    expect($roots)->toHaveCount(2)
        ->and($roots[0]['name'])->toBe('private')
        ->and($roots[0]['label'])->toBe('private/')
        ->and($roots[1]['name'])->toBe('public')
        ->and($roots[1]['label'])->toBe('public/');
});

# 09 - Arquitectura, archivos, controladores y rutas

> Generado por auditoría de código real el 2026-12-06. Fuente: Árbol real del repositorio, `app/`, `routes/`, `php artisan route:list --json`.

## 1. Árbol completo de carpetas y archivos

```text
app/Actions/
app/Actions/Fortify/
app/Actions/Fortify/CreateNewUser.php
app/Actions/Fortify/ResetUserPassword.php
app/Actions/Schedules/
app/Actions/Schedules/NotifyMatchingStudents.php
app/Concerns/
app/Concerns/PasswordValidationRules.php
app/Concerns/ProfileValidationRules.php
app/Console/
app/Console/Commands/
app/Console/Commands/BackupDatabase.php
app/Console/Commands/CreateSuperAdmin.php
app/Console/Commands/DatabaseHealthCheck.php
app/Console/Commands/PruneOldNews.php
app/Console/Commands/PurgeTrash.php
app/Console/Commands/ResetUserPassword.php
app/Console/Commands/RestoreDatabase.php
app/Enums/
app/Enums/AdmissionDocumentStatus.php
app/Enums/AdmissionDocumentType.php
app/Enums/AdmissionStatus.php
app/Enums/Permission.php
app/Enums/ProcedureRequestStatus.php
app/Enums/ProcedureRequestType.php
app/Enums/ProgramType.php
app/Enums/Role.php
app/Enums/SuspensionResolution.php
app/Http/
app/Http/Controllers/
app/Http/Controllers/Admin/
app/Http/Controllers/Admin/AdminCampusController.php
app/Http/Controllers/Admin/AdminProcedureController.php
app/Http/Controllers/Admin/BackupController.php
app/Http/Controllers/Admin/DatabaseManagerController.php
app/Http/Controllers/Admin/EmailTemplateController.php
app/Http/Controllers/AdminAdmissionController.php
app/Http/Controllers/AdminAdmissionWindowController.php
app/Http/Controllers/AdminBannerController.php
app/Http/Controllers/AdminCampusMoveOperationController.php
app/Http/Controllers/AdminCareerController.php
app/Http/Controllers/AdminClassroomController.php
app/Http/Controllers/AdminCourseController.php
app/Http/Controllers/AdminCurriculumController.php
app/Http/Controllers/AdminDashboardController.php
app/Http/Controllers/AdminDocumentDirectoryController.php
app/Http/Controllers/AdminEntryController.php
app/Http/Controllers/AdminHonorRollController.php
app/Http/Controllers/AdminLoginController.php
app/Http/Controllers/AdminModuleController.php
app/Http/Controllers/AdminNewsController.php
app/Http/Controllers/AdminProfessorController.php
app/Http/Controllers/AdminRoleController.php
app/Http/Controllers/AdminScheduleController.php
app/Http/Controllers/AdminStudentProfileController.php
app/Http/Controllers/AdminStudentSuspensionController.php
app/Http/Controllers/AdminSubjectController.php
app/Http/Controllers/AdminUserCampusController.php
app/Http/Controllers/AdminUserPasswordController.php
app/Http/Controllers/AdmissionController.php
app/Http/Controllers/AdmissionLookupController.php
app/Http/Controllers/Auth/
app/Http/Controllers/Auth/PasswordDefinitionController.php
app/Http/Controllers/Controller.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/EvaluationPlanItemController.php
app/Http/Controllers/EvaluationPlanScoreController.php
app/Http/Controllers/LandingController.php
app/Http/Controllers/NewsletterSubscriptionController.php
app/Http/Controllers/ProfessorEvaluationPlanController.php
app/Http/Controllers/ProfessorGradeController.php
app/Http/Controllers/ProfessorProfileController.php
app/Http/Controllers/ProfessorStudentController.php
app/Http/Controllers/ProfessorWorkspaceController.php
app/Http/Controllers/Settings/
app/Http/Controllers/Settings/ProfileController.php
app/Http/Controllers/Settings/SecurityController.php
app/Http/Controllers/Student/
app/Http/Controllers/Student/DashboardController.php
app/Http/Controllers/Student/StudentProcedureController.php
app/Http/Controllers/Student/StudentAvatarController.php
app/Http/Controllers/Student/StudentDocumentController.php
app/Http/Controllers/Student/StudentEnrollmentController.php
app/Http/Controllers/Student/StudentNotificationController.php
app/Http/Controllers/Student/StudentPhotoController.php
app/Http/Controllers/Student/StudentProfessorController.php
app/Http/Controllers/Student/StudentScheduleController.php
app/Http/Controllers/Student/StudentSecurityController.php
app/Http/Middleware/
app/Http/Middleware/DatabaseFallbackMiddleware.php
app/Http/Middleware/EnsureAdminPortal.php
app/Http/Middleware/EnsurePasswordIsDefined.php
app/Http/Middleware/HandleAppearance.php
app/Http/Middleware/HandleInertiaRequests.php
app/Http/Middleware/ResolveCampusContext.php
app/Http/Requests/
app/Http/Requests/ApplyDocumentRequest.php
app/Http/Requests/BannerRequest.php
app/Http/Requests/CampusRequest.php
app/Http/Requests/CareerRequest.php
app/Http/Requests/CheckAdmissionIdentityRequest.php
app/Http/Requests/ClassroomRequest.php
app/Http/Requests/CorrectNationalIdRequest.php
app/Http/Requests/CourseRequest.php
app/Http/Requests/DiscardDocumentRequest.php
app/Http/Requests/EvaluationPlanItemRequest.php
app/Http/Requests/EvaluationPlanScoresRequest.php
app/Http/Requests/LookupAdmissionRequest.php
app/Http/Requests/ManualEnrollmentRequest.php
app/Http/Requests/MoveAdmissionCampusRequest.php
app/Http/Requests/MoveDocumentRequest.php
app/Http/Requests/MoveDocumentsRequest.php
app/Http/Requests/MoveUserCampusRequest.php
app/Http/Requests/NewsPostRequest.php
app/Http/Requests/ProfessorRequest.php
app/Http/Requests/RejectDocumentRevisionRequest.php
app/Http/Requests/ReviewAdmissionDocumentRequest.php
app/Http/Requests/RollbackCampusMoveRequest.php
app/Http/Requests/ScheduleRequest.php
app/Http/Requests/Settings/
app/Http/Requests/Settings/PasswordUpdateRequest.php
app/Http/Requests/Settings/ProfileDeleteRequest.php
app/Http/Requests/Settings/ProfileUpdateRequest.php
app/Http/Requests/Settings/TwoFactorAuthenticationRequest.php
app/Http/Requests/StoreAdmissionDocumentRequest.php
app/Http/Requests/StoreAdmissionRequest.php
app/Http/Requests/StoreEvaluationPlanRequest.php
app/Http/Requests/StoreProcedureRequest.php
app/Http/Requests/StudentEnrollmentRequest.php
app/Http/Requests/SubjectRequest.php
app/Http/Requests/SwitchDatabaseRequest.php
app/Http/Requests/UpdateAdmissionRequest.php
app/Http/Requests/UpdateAdmissionStatusRequest.php
app/Http/Requests/UpdateAdmissionWindowRequest.php
app/Http/Requests/UpdateCampusConfigRequest.php
app/Http/Requests/UpdateDatabaseConnectionRequest.php
app/Http/Requests/UpdateEnrollmentWindowRequest.php
app/Http/Requests/UpdateGradeRequest.php
app/Http/Requests/UpdateOwnStudentProfileRequest.php
app/Http/Requests/UpdateProcedureRequestRequest.php
app/Http/Requests/UpdateProfessorProfileRequest.php
app/Http/Requests/UpdateStudentAvatarRequest.php
app/Http/Requests/UpdateStudentProfileRequest.php
app/Http/Requests/UpdateStudentSuspensionRequest.php
app/Http/Responses/
app/Http/Responses/LoginResponse.php
app/Mail/
app/Mail/AdmissionConverted.php
app/Mail/AdmissionReceived.php
app/Mail/AdmissionStatusChanged.php
app/Mail/PasswordResetByAdmin.php
app/Mail/ProcedureRequestStatusChanged.php
app/Models/
app/Models/AcademicPeriod.php
app/Models/Admission.php
app/Models/AdmissionDocument.php
app/Models/AdmissionDocumentRevision.php
app/Models/AdmissionStatusHistory.php
app/Models/AdmissionWindowSetting.php
app/Models/BannerSlide.php
app/Models/Campus.php
app/Models/CampusMoveOperation.php
app/Models/Career.php
app/Models/CareerOffering.php
app/Models/Classroom.php
app/Models/Concerns/
app/Models/Concerns/BelongsToCampus.php
app/Models/Concerns/HasImageGallery.php
app/Models/Course.php
app/Models/DatabaseConnection.php
app/Models/Enrollment.php
app/Models/EnrollmentWindowSetting.php
app/Models/EvaluationPlan.php
app/Models/EvaluationPlanItem.php
app/Models/EvaluationPlanScore.php
app/Models/HighSchool.php
app/Models/Municipality.php
app/Models/NewsletterSubscriber.php
app/Models/NewsPost.php
app/Models/NewsPostImage.php
app/Models/Parish.php
app/Models/Payment.php
app/Models/ProfessorProfile.php
app/Models/ProcedureRequest.php
app/Models/Program.php
app/Models/Schedule.php
app/Models/State.php
app/Models/StudentProfile.php
app/Models/StudentSuspension.php
app/Models/Subject.php
app/Models/SystemSetting.php
app/Models/User.php
app/Notifications/
app/Notifications/SchedulePublishedNotification.php
app/Notifications/StudentSuspendedNotification.php
app/Providers/
app/Providers/AppServiceProvider.php
app/Providers/FortifyServiceProvider.php
app/Services/
app/Services/AuditLogger.php
app/Services/BackupService.php
app/Services/CampusCodeGenerator.php
app/Services/CampusContextResolver.php
app/Services/CampusService.php
app/Services/DatabaseManagerService.php
app/Services/DocumentDirectoryService.php
app/Services/InitialPasswordService.php
app/Services/StudentSuspensionService.php
app/Support/
app/Support/AcademicOptions.php
app/Support/AdminModuleCatalog.php
app/Support/AdmissionIdentity.php
app/Support/AdmissionTimeline.php
app/Support/AdmissionWindow.php
app/Support/CalendarExport.php
app/Support/CurriculumPdf.php
app/Support/ElectiveSlotCatalog.php
app/Support/EvaluationPlanDates.php
app/Support/EvaluationPlanGrading.php
app/Support/EvaluationPlanSheet.php
app/Support/ProfessorAssignments.php
app/Support/ProfessorSchedule.php
app/Support/ProfessorWorkspace.php
app/Support/ProcedureRecordStorage.php
app/Support/ScheduleCalendar.php
app/Support/ScheduleConflictDetector.php
app/Support/StudentCodeGenerator.php
app/Support/StudentEnrollment.php
app/Support/StudentEnrollmentSheetPdf.php
app/Support/StudentGrades.php
app/Support/StudentProfilePrivacy.php
app/Support/StudentReviewRequests.php
app/Support/StudentSchedule.php
app/Support/StudentSchedulePdf.php
app/Support/SubjectCode.php
bootstrap/app.php
bootstrap/cache/
bootstrap/cache/.gitignore
bootstrap/cache/pacBA8E.tmp
bootstrap/cache/packages.php
bootstrap/cache/services.php
bootstrap/providers.php
config/admissions.php
config/app.php
config/auth.php
config/backup.php
config/cache.php
config/database.php
config/filesystems.php
config/fortify.php
config/inertia.php
config/logging.php
config/mail.php
config/permission.php
config/queue.php
config/services.php
config/session.php
database/.gitignore
database/data/
database/database.sqlite
database/factories/
database/factories/AcademicPeriodFactory.php
database/factories/AdmissionDocumentFactory.php
database/factories/AdmissionDocumentRevisionFactory.php
database/factories/AdmissionFactory.php
database/factories/AdmissionStatusHistoryFactory.php
database/factories/BannerSlideFactory.php
database/factories/CareerFactory.php
database/factories/CareerOfferingFactory.php
database/factories/ClassroomFactory.php
database/factories/CourseFactory.php
database/factories/EnrollmentFactory.php
database/factories/EvaluationPlanFactory.php
database/factories/EvaluationPlanItemFactory.php
database/factories/EvaluationPlanScoreFactory.php
database/factories/HighSchoolFactory.php
database/factories/NewsPostFactory.php
database/factories/PaymentFactory.php
database/factories/ProfessorProfileFactory.php
database/factories/ProcedureRequestFactory.php
database/factories/ProgramFactory.php
database/factories/ScheduleFactory.php
database/factories/StudentProfileFactory.php
database/factories/StudentSuspensionFactory.php
database/factories/SubjectFactory.php
database/factories/UserFactory.php
database/migrations/
database/migrations/0001_01_01_000000_create_users_table.php
database/migrations/0001_01_01_000001_create_cache_table.php
database/migrations/0001_01_01_000002_create_jobs_table.php
database/migrations/2024_01_01_000000_create_passkeys_table.php
database/migrations/2026_10_24_211019_create_newsletter_subscribers_table.php
database/migrations/2026_10_24_224137_create_permission_tables.php
database/migrations/2026_10_24_224520_create_careers_table.php
database/migrations/2026_10_24_224522_create_academic_periods_table.php
database/migrations/2026_10_24_224524_create_subjects_table.php
database/migrations/2026_10_24_224525_create_student_profiles_table.php
database/migrations/2026_10_24_224527_create_professor_profiles_table.php
database/migrations/2026_10_24_224529_create_enrollments_table.php
database/migrations/2026_10_24_224530_create_programs_table.php
database/migrations/2026_10_24_224532_create_payments_table.php
database/migrations/2026_10_24_224537_create_professor_subjects_table.php
database/migrations/2026_10_26_160349_create_admissions_table.php
database/migrations/2026_10_26_160350_create_admission_documents_table.php
database/migrations/2026_10_26_160352_create_admission_status_histories_table.php
database/migrations/2026_10_26_190851_create_career_offerings_table.php
database/migrations/2026_11_01_181249_create_high_schools_table.php
database/migrations/2026_11_05_011745_create_schedules_table.php
database/migrations/2026_11_05_014059_create_schedule_subjects_table.php
database/migrations/2026_11_07_183737_create_notifications_table.php
database/migrations/2026_11_07_183740_alter_schedule_uniqueness_to_include_modality_and_study_schedule.php
database/migrations/2026_11_14_000001_seed_elective_slots_into_subjects.php
database/migrations/2026_11_16_035129_create_evaluation_plans_table.php
database/migrations/2026_11_16_035130_create_evaluation_plan_items_table.php
database/migrations/2026_11_16_035131_create_evaluation_plan_scores_table.php
database/migrations/2026_11_16_235912_create_admission_window_settings_table.php
database/migrations/2026_11_19_194604_create_classrooms_table.php
database/migrations/2026_11_19_203057_create_banner_slides_table.php
database/migrations/2026_11_19_204727_create_news_posts_table.php
database/migrations/2026_11_19_230000_create_enrollment_window_settings_table.php
database/migrations/2026_11_19_233000_replace_banner_countdown_visuals.php
database/migrations/2026_11_19_240000_create_news_post_images_table.php
database/migrations/2026_11_23_000137_rename_semester_columns_to_period.php
database/migrations/2026_11_25_041324_create_courses_table.php
database/migrations/2026_11_25_050239_update_courses_for_audience_and_banner.php
database/migrations/2026_11_28_000001_create_states_table.php
database/migrations/2026_11_28_000002_create_municipalities_table.php
database/migrations/2026_11_28_000003_create_parishes_table.php
database/migrations/2026_11_28_000003_create_system_settings_table.php
database/migrations/2026_11_28_000004_create_campuses_table.php
database/migrations/2026_11_28_000004_create_database_connections_table.php
database/migrations/2026_11_28_000005_add_principal_campus_id_to_states_table.php
database/migrations/2026_11_28_000006_add_campus_id_to_core_tables.php
database/migrations/2026_11_28_000007_create_campus_transfers_table.php
database/migrations/2026_11_28_000007_create_system_logs_table.php
database/migrations/2026_11_29_000001_backfill_news_post_slugs.php
database/migrations/2026_11_30_054813_create_student_suspensions_table.php
database/migrations/2026_12_02_215114_create_admission_document_revisions_table.php
database/migrations/2026_12_02_231043_create_campus_move_operations_table.php
database/migrations/2026_12_03_014556_add_deleted_at_to_document_tables.php
database/migrations/2026_12_03_021001_add_trash_tracking_to_document_tables.php
database/migrations/2026_12_15_000000_create_procedure_requests_table.php
database/seeders/
database/seeders/Administration/
database/seeders/Administration/AdminSeeder.php
database/seeders/Admissions/
database/seeders/Admissions/AdmissionSeeder.php
database/seeders/Banners/
database/seeders/Banners/BannerSlideSeeder.php
database/seeders/Campuses/
database/seeders/Campuses/CampusSeeder.php
database/seeders/CampusesSeeder.php
database/seeders/Careers/
database/seeders/Careers/AcademicSeeder.php
database/seeders/Careers/PostgradoSeeder.php
database/seeders/Concerns/
database/seeders/Concerns/FormatsNames.php
database/seeders/Concerns/GeneratesDummyFiles.php
database/seeders/Concerns/ManagesAdmissions.php
database/seeders/Concerns/ManagesCourses.php
database/seeders/Concerns/ManagesCurricula.php
database/seeders/Concerns/ManagesEnrollments.php
database/seeders/Concerns/ManagesPayments.php
database/seeders/Concerns/ManagesPrograms.php
database/seeders/Concerns/ManagesUsersProfiles.php
database/seeders/Concerns/ManagesVenezuelaGeography.php
database/seeders/Concerns/ResolvesAcademicEntities.php
database/seeders/Concerns/SyncsRolePermissions.php
database/seeders/Core/
database/seeders/Core/RolePermissionSeeder.php
database/seeders/CoreSeeder.php
database/seeders/Courses/
database/seeders/Courses/CourseProgramSeeder.php
database/seeders/Courses/TrainingCoursesSeeder.php
database/seeders/CourseSeeder.php
database/seeders/Curricula/
database/seeders/Curricula/GeographyHistoryCurriculumSeeder.php
database/seeders/Curricula/LanguageLiteratureCurriculumSeeder.php
database/seeders/Curricula/PrimaryEducationCurriculumSeeder.php
database/seeders/Curricula/SpecialEducationCurriculumSeeder.php
database/seeders/CurriculaSeeder.php
database/seeders/Databases/
database/seeders/Databases/DatabaseConnectionSeeder.php
database/seeders/DatabaseSeeder.php
database/seeders/Diplomas/
database/seeders/Diplomas/TrainingDiplomasSeeder.php
database/seeders/HighSchools/
database/seeders/HighSchools/HighSchoolSeeder.php
database/seeders/HighSchoolsSeeder.php
database/seeders/News/
database/seeders/News/NewsPostSeeder.php
database/seeders/Professors/
database/seeders/Professors/AmadaPrimSeeder.php
database/seeders/Professors/BenildeFigueroaSeeder.php
database/seeders/Professors/ChristianAlviarezSeeder.php
database/seeders/Professors/EdiliaDiazSeeder.php
database/seeders/Professors/JosePenalozaSeeder.php
database/seeders/Professors/LeonardoDiazSeeder.php
database/seeders/Professors/MariaDeAbreuSeeder.php
database/seeders/ProfessorsSeeder.php
database/seeders/Procedures/
database/seeders/Procedures/ProcedureRequestSeeder.php
database/seeders/Schedules/
database/seeders/Schedules/ClassroomSeeder.php
database/seeders/States/
database/seeders/States/AmazonasSeeder.php
database/seeders/States/AnzoateguiSeeder.php
database/seeders/States/ApureSeeder.php
database/seeders/States/AraguaSeeder.php
database/seeders/States/BarinasSeeder.php
database/seeders/States/BolivarSeeder.php
database/seeders/States/CapitalDistrictSeeder.php
database/seeders/States/CaraboboSeeder.php
database/seeders/States/CojedesSeeder.php
database/seeders/States/DeltaAmacuroSeeder.php
database/seeders/States/FalconSeeder.php
database/seeders/States/FederalDependenciesSeeder.php
database/seeders/States/GuaricoSeeder.php
database/seeders/States/LaGuairaSeeder.php
database/seeders/States/LaraSeeder.php
database/seeders/States/MeridaSeeder.php
database/seeders/States/MirandaSeeder.php
database/seeders/States/MonagasSeeder.php
database/seeders/States/NuevaEspartaSeeder.php
database/seeders/States/PortuguesaSeeder.php
database/seeders/States/SucreSeeder.php
database/seeders/States/TachiraSeeder.php
database/seeders/States/TrujilloSeeder.php
database/seeders/States/YaracuySeeder.php
database/seeders/States/ZuliaSeeder.php
database/seeders/StatesSeeder.php
database/seeders/Students/
database/seeders/Students/GeographyHistoryStudentsSeeder.php
database/seeders/Students/LanguageLiteratureStudentsSeeder.php
database/seeders/Students/PrimaryEducationStudentsSeeder.php
database/seeders/StudentsSeeder.php
database/seeders/SuperAdmin/
database/seeders/SuperAdmin/SuperAdminSeeder.php
database/seeders/System/
database/seeders/System/SystemSettingSeeder.php
database/seeders/Workshops/
database/seeders/Workshops/TrainingWorkshopsSeeder.php
database/seeders/Workshops/WorkshopProgramSeeder.php
resources/js/actions/ (generated wayfinder)
resources/js/app.tsx
resources/js/components/
resources/js/components/admin/
resources/js/components/admin/admission-window-panel.tsx
resources/js/components/admin/banner-preview.tsx
resources/js/components/admin/document-review.tsx
resources/js/components/admin/initial-password-modal.tsx
resources/js/components/admin/module-icon.tsx
resources/js/components/admin/news-preview.tsx
resources/js/components/admin/reset-password-button.tsx
resources/js/components/admin/review-notifications.tsx
resources/js/components/admin/schedule-preview.tsx
resources/js/components/admin/student-filters.tsx
resources/js/components/alert-error.tsx
resources/js/components/app-content.tsx
resources/js/components/app-header.tsx
resources/js/components/app-logo-icon.tsx
resources/js/components/app-logo.tsx
resources/js/components/app-shell.tsx
resources/js/components/app-sidebar-header.tsx
resources/js/components/app-sidebar.tsx
resources/js/components/appearance-tabs.tsx
resources/js/components/breadcrumbs.tsx
resources/js/components/curriculum/
resources/js/components/curriculum/curriculum-table.tsx
resources/js/components/delete-user.tsx
resources/js/components/flash-messages.tsx
resources/js/components/heading.tsx
resources/js/components/input-error.tsx
resources/js/components/landing/
resources/js/components/landing/about.tsx
resources/js/components/landing/brand.tsx
resources/js/components/landing/careers.tsx
resources/js/components/landing/courses.tsx
resources/js/components/landing/cta.tsx
resources/js/components/landing/footer.tsx
resources/js/components/landing/graduations.tsx
resources/js/components/landing/hero-slider.tsx
resources/js/components/landing/landing-error-boundary.tsx
resources/js/components/landing/login-modal.tsx
resources/js/components/landing/navbar.tsx
resources/js/components/landing/news-gallery.tsx
resources/js/components/landing/news.tsx
resources/js/components/landing/online-mode.tsx
resources/js/components/landing/reveal.tsx
resources/js/components/landing/stats-band.tsx
resources/js/components/landing/teachers.tsx
resources/js/components/landing/ui/
resources/js/components/landing/ui/section-heading.tsx
resources/js/components/manage-passkeys.tsx
resources/js/components/manage-two-factor.tsx
resources/js/components/nav-footer.tsx
resources/js/components/nav-main.tsx
resources/js/components/nav-user.tsx
resources/js/components/pagination.tsx
resources/js/components/passkey-item.tsx
resources/js/components/passkey-register.tsx
resources/js/components/passkey-verify.tsx
resources/js/components/password-field.tsx
resources/js/components/password-input.tsx
resources/js/components/portal/
resources/js/components/portal/empty-state.tsx
resources/js/components/portal/grade-modal.tsx
resources/js/components/portal/page-header.tsx
resources/js/components/portal/portal-sidebar.tsx
resources/js/components/portal/portal-topbar.tsx
resources/js/components/portal/role-badge.tsx
resources/js/components/portal/stat-card.tsx
resources/js/components/portal/tone-badge.tsx
resources/js/components/professor/
resources/js/components/professor/career-picker.tsx
resources/js/components/professor/evaluation-grades-table.tsx
resources/js/components/professor/evaluation-item-scores-dialog.tsx
resources/js/components/professor/evaluation-plan-grades-panel.tsx
resources/js/components/professor/evaluation-plan-sheet.tsx
resources/js/components/professor/use-evaluation-grades.ts
resources/js/components/professor/workspace-types.ts
resources/js/components/student/
resources/js/components/student/modules/
resources/js/components/student/modules/Home.tsx
resources/js/components/student/modules/MyApplication.tsx
resources/js/components/student/modules/MyCareerCurriculum.tsx
resources/js/components/student/modules/MyEnrollments.tsx
resources/js/components/student/modules/MyGrades.tsx
resources/js/components/student/modules/MyProcedures.tsx
resources/js/components/student/modules/MyProfessors.tsx
resources/js/components/student/modules/MyProfile.tsx
resources/js/components/student/modules/MySchedule.tsx
resources/js/components/student/modules/MySecurity.tsx
resources/js/components/student/modules/MySubjects.tsx
resources/js/components/student/Sidebar.tsx
resources/js/components/student/Topbar.tsx
resources/js/components/text-link.tsx
resources/js/components/two-factor-recovery-codes.tsx
resources/js/components/two-factor-setup-modal.tsx
resources/js/components/ui/
resources/js/components/ui/alert.tsx
resources/js/components/ui/avatar.tsx
resources/js/components/ui/badge.tsx
resources/js/components/ui/breadcrumb.tsx
resources/js/components/ui/button.tsx
resources/js/components/ui/card.tsx
resources/js/components/ui/checkbox.tsx
resources/js/components/ui/collapsible.tsx
resources/js/components/ui/dialog.tsx
resources/js/components/ui/dropdown-menu.tsx
resources/js/components/ui/icon.tsx
resources/js/components/ui/input-otp.tsx
resources/js/components/ui/input.tsx
resources/js/components/ui/label.tsx
resources/js/components/ui/navigation-menu.tsx
resources/js/components/ui/placeholder-pattern.tsx
resources/js/components/ui/select.tsx
resources/js/components/ui/separator.tsx
resources/js/components/ui/sheet.tsx
resources/js/components/ui/sidebar.tsx
resources/js/components/ui/skeleton.tsx
resources/js/components/ui/sonner.tsx
resources/js/components/ui/spinner.tsx
resources/js/components/ui/toggle-group.tsx
resources/js/components/ui/toggle.tsx
resources/js/components/ui/tooltip.tsx
resources/js/components/user-info.tsx
resources/js/components/user-menu-content.tsx
resources/js/data/
resources/js/data/account-nav.ts
resources/js/data/admin-nav.ts
resources/js/data/campuses.ts
resources/js/data/careers.ts
resources/js/data/courses.ts
resources/js/data/news.ts
resources/js/data/professor-nav.ts
resources/js/data/student-nav.ts
resources/js/data/teachers.ts
resources/js/hooks/
resources/js/hooks/use-access.ts
resources/js/hooks/use-admissions.ts
resources/js/hooks/use-appearance.tsx
resources/js/hooks/use-backups.ts
resources/js/hooks/use-clipboard.ts
resources/js/hooks/use-countdown.ts
resources/js/hooks/use-counter.ts
resources/js/hooks/use-current-url.ts
resources/js/hooks/use-document-directory.ts
resources/js/hooks/use-enrollment-window.ts
resources/js/hooks/use-flash-toast.ts
resources/js/hooks/use-grades-entry.ts
resources/js/hooks/use-initials.tsx
resources/js/hooks/use-intersection-observer.ts
resources/js/hooks/use-mobile-navigation.ts
resources/js/hooks/use-mobile.tsx
resources/js/hooks/use-nav-filter.ts
resources/js/hooks/use-notifications.ts
resources/js/hooks/use-procedures.ts
resources/js/hooks/use-realtime-badges.ts
resources/js/hooks/use-review-requests.ts
resources/js/hooks/use-selected-campus.ts
resources/js/hooks/use-student-tab.ts
resources/js/hooks/use-two-factor-auth.ts
resources/js/layouts/
resources/js/layouts/admin-layout.tsx
resources/js/layouts/admissions-layout.tsx
resources/js/layouts/app/
resources/js/layouts/app/app-header-layout.tsx
resources/js/layouts/app/app-sidebar-layout.tsx
resources/js/layouts/app-layout.tsx
resources/js/layouts/auth/
resources/js/layouts/auth/auth-card-layout.tsx
resources/js/layouts/auth/auth-simple-layout.tsx
resources/js/layouts/auth/auth-split-layout.tsx
resources/js/layouts/auth-layout.tsx
resources/js/layouts/professor-layout.tsx
resources/js/layouts/settings/
resources/js/layouts/settings/layout.tsx
resources/js/layouts/student-layout.tsx
resources/js/lib/
resources/js/lib/evaluation-plan.ts
resources/js/lib/pre-enrollment.ts
resources/js/lib/schedule-calendar.ts
resources/js/lib/subject-code.ts
resources/js/lib/utils.ts
resources/js/pages/
resources/js/pages/admin/
resources/js/pages/admin/admissions/
resources/js/pages/admin/admissions/edit.tsx
resources/js/pages/admin/admissions/index.tsx
resources/js/pages/admin/admissions/show.tsx
resources/js/pages/admin/backups/
resources/js/pages/admin/backups/index.tsx
resources/js/pages/admin/banners/
resources/js/pages/admin/banners/form.tsx
resources/js/pages/admin/banners/index.tsx
resources/js/pages/admin/campuses/
resources/js/pages/admin/campuses/dean.tsx
resources/js/pages/admin/campuses/form.tsx
resources/js/pages/admin/campuses/index.tsx
resources/js/pages/admin/careers/
resources/js/pages/admin/careers/form.tsx
resources/js/pages/admin/careers/index.tsx
resources/js/pages/admin/classrooms/
resources/js/pages/admin/classrooms/form.tsx
resources/js/pages/admin/classrooms/index.tsx
resources/js/pages/admin/courses/
resources/js/pages/admin/courses/form.tsx
resources/js/pages/admin/courses/index.tsx
resources/js/pages/admin/curricula/
resources/js/pages/admin/curricula/index.tsx
resources/js/pages/admin/curricula/show.tsx
resources/js/pages/admin/dashboard/
resources/js/pages/admin/dashboard/database-manager/
resources/js/pages/admin/dashboard/database-manager/index.tsx
resources/js/pages/admin/dashboard.tsx
resources/js/pages/admin/document-directory/
resources/js/pages/admin/document-directory/index.tsx
resources/js/pages/admin/document-directory/orphans.tsx
resources/js/pages/admin/document-directory/trash.tsx
resources/js/pages/admin/enrollments/
resources/js/pages/admin/enrollments/index.tsx
resources/js/pages/admin/honor-roll.tsx
resources/js/pages/admin/login.tsx
resources/js/pages/admin/news/
resources/js/pages/admin/news/form.tsx
resources/js/pages/admin/news/index.tsx
resources/js/pages/admin/professors/
resources/js/pages/admin/professors/form.tsx
resources/js/pages/admin/professors/index.tsx
resources/js/pages/admin/professors/show.tsx
resources/js/pages/admin/procedures/
resources/js/pages/admin/procedures/index.tsx
resources/js/pages/admin/resource.tsx
resources/js/pages/admin/roles/
resources/js/pages/admin/roles/index.tsx
resources/js/pages/admin/schedules/
resources/js/pages/admin/schedules/form.tsx
resources/js/pages/admin/schedules/index.tsx
resources/js/pages/admin/schedules/show.tsx
resources/js/pages/admin/students/
resources/js/pages/admin/students/edit.tsx
resources/js/pages/admin/students/show.tsx
resources/js/pages/admin/subjects/
resources/js/pages/admin/subjects/form.tsx
resources/js/pages/admin/subjects/index.tsx
resources/js/pages/admin/suspensions/
resources/js/pages/admin/suspensions/index.tsx
resources/js/pages/admissions/
resources/js/pages/admissions/apply.tsx
resources/js/pages/admissions/closed.tsx
resources/js/pages/admissions/status.tsx
resources/js/pages/auth/
resources/js/pages/auth/confirm-password.tsx
resources/js/pages/auth/define-password.tsx
resources/js/pages/auth/forgot-password.tsx
resources/js/pages/auth/login.tsx
resources/js/pages/auth/register.tsx
resources/js/pages/auth/reset-password.tsx
resources/js/pages/auth/two-factor-challenge.tsx
resources/js/pages/auth/verify-email.tsx
resources/js/pages/campuses/
resources/js/pages/campuses/index.tsx
resources/js/pages/dashboard/
resources/js/pages/dashboard/graduate.tsx
resources/js/pages/dashboard/professor/
resources/js/pages/dashboard/professor/careers.tsx
resources/js/pages/dashboard/professor/grades.tsx
resources/js/pages/dashboard/professor/profile.tsx
resources/js/pages/dashboard/professor/schedule.tsx
resources/js/pages/dashboard/professor/students.tsx
resources/js/pages/dashboard/professor.tsx
resources/js/pages/dashboard/student.tsx
resources/js/pages/dashboard.tsx
resources/js/pages/graduate/
resources/js/pages/graduate/programs/
resources/js/pages/graduate/programs/index.tsx
resources/js/pages/graduate/record/
resources/js/pages/graduate/record/index.tsx
resources/js/pages/landing/
resources/js/pages/landing/career.tsx
resources/js/pages/landing/index.tsx
resources/js/pages/landing/news/
resources/js/pages/landing/news/index.tsx
resources/js/pages/landing/news/show.tsx
resources/js/pages/professor/
resources/js/pages/professor/plans/
resources/js/pages/professor/plans/create.tsx
resources/js/pages/professor/plans/index.tsx
resources/js/pages/professor/plans/show.tsx
resources/js/pages/professor/students/
resources/js/pages/professor/students/show.tsx
resources/js/pages/settings/
resources/js/pages/settings/appearance.tsx
resources/js/pages/settings/profile.tsx
resources/js/pages/settings/security.tsx
resources/js/pages/student/
resources/js/pages/student/application/
resources/js/pages/student/application/index.tsx
resources/js/pages/student/confirm-password/
resources/js/pages/student/confirm-password/index.tsx
resources/js/pages/student/curriculum/
resources/js/pages/student/curriculum/index.tsx
resources/js/pages/student/dashboard/
resources/js/pages/student/dashboard/index.tsx
resources/js/pages/student/enrollments/
resources/js/pages/student/enrollments/index.tsx
resources/js/pages/student/grades/
resources/js/pages/student/grades/index.tsx
resources/js/pages/student/procedures/
resources/js/pages/student/procedures/index.tsx
resources/js/pages/student/professor/
resources/js/pages/student/professor/show.tsx
resources/js/pages/student/professors/
resources/js/pages/student/professors/index.tsx
resources/js/pages/student/profile/
resources/js/pages/student/profile/index.tsx
resources/js/pages/student/schedule/
resources/js/pages/student/schedule/index.tsx
resources/js/pages/student/security/
resources/js/pages/student/security/index.tsx
resources/js/pages/student/subjects/
resources/js/pages/student/subjects/index.tsx
resources/js/pages/welcome.tsx
resources/js/routes/ (generated wayfinder)
resources/js/types/
resources/js/types/admin.ts
resources/js/types/auth.ts
resources/js/types/curriculum.ts
resources/js/types/global.d.ts
resources/js/types/graduate.ts
resources/js/types/index.ts
resources/js/types/navigation.ts
resources/js/types/student.ts
resources/js/types/ui.ts
resources/js/types/vite-env.d.ts
resources/js/wayfinder/
resources/js/wayfinder/index.ts
routes/admin.php
routes/admissions.php
routes/auth.php
routes/console.php
routes/dashboard.php
routes/graduates.php
routes/landing.php
routes/professors.php
routes/settings.php
routes/students.php
routes/web.php
tests/Feature/
tests/Feature/AcademicSeederTest.php
tests/Feature/AdminAdmissionTest.php
tests/Feature/AdminAdmissionWindowTest.php
tests/Feature/AdminBackupTest.php
tests/Feature/AdminBannerTest.php
tests/Feature/AdminCampusTest.php
tests/Feature/AdminCareerTest.php
tests/Feature/AdminCourseTest.php
tests/Feature/AdminCurriculumTest.php
tests/Feature/AdminDatabaseManagerTest.php
tests/Feature/AdminDocumentDirectoryTest.php
tests/Feature/AdminDocumentRevisionTest.php
tests/Feature/AdminDocumentTrashTest.php
tests/Feature/AdminHonorRollTest.php
tests/Feature/AdminNewsTest.php
tests/Feature/AdminPasswordResetTest.php
tests/Feature/AdminPortalTest.php
tests/Feature/AdminProfessorTest.php
tests/Feature/AdminRoleTest.php
tests/Feature/AdminScheduleTest.php
tests/Feature/AdminStudentAdmissionStatusTest.php
tests/Feature/AdminStudentReviewTest.php
tests/Feature/AdminSubjectTest.php
tests/Feature/AdmissionApplicationTest.php
tests/Feature/Auth/
tests/Feature/Auth/AuthenticationTest.php
tests/Feature/Auth/EmailVerificationTest.php
tests/Feature/Auth/PasswordConfirmationTest.php
tests/Feature/Auth/PasswordResetTest.php
tests/Feature/Auth/RegistrationTest.php
tests/Feature/Auth/TwoFactorChallengeTest.php
tests/Feature/Auth/VerificationNotificationTest.php
tests/Feature/CurriculumSeederTest.php
tests/Feature/DashboardTest.php
tests/Feature/ExampleTest.php
tests/Feature/GraduatePortalTest.php
tests/Feature/LandingPageTest.php
tests/Feature/MultiCampusTest.php
tests/Feature/NewsGalleryTest.php
tests/Feature/NewsletterSubscriptionTest.php
tests/Feature/PasswordDefinitionTest.php
tests/Feature/PermissionBasedAccessTest.php
tests/Feature/ProfessorEvaluationPlanTest.php
tests/Feature/ProfessorGradeTest.php
tests/Feature/ProfessorProfileTest.php
tests/Feature/ProfessorStudentProfileTest.php
tests/Feature/ScheduleClassroomTest.php
tests/Feature/Settings/
tests/Feature/Settings/ProfileUpdateTest.php
tests/Feature/Settings/SecurityTest.php
tests/Feature/StudentEnrollmentTest.php
tests/Feature/StudentPortalTest.php
tests/Feature/StudentSecurityTest.php
tests/Feature/StudentSuspensionTest.php
tests/Pest.php
tests/TestCase.php
tests/Unit/
tests/Unit/EvaluationPlanGradingTest.php
tests/Unit/ExampleTest.php
tests/Unit/SubjectCodeTest.php
docs/01-informacion-del-proyecto.md
docs/02-modulos-actuales.md
docs/03-modulos-pendientes.md
docs/04-correcciones-pendientes.md
docs/05-correcciones-realizadas.md
docs/06-auditoria.md
docs/07-plan-multinucleo.md
docs/08-esquema-bd-y-seeders.md
docs/09-arquitectura-archivos-y-controladores.md
docs/README.md
```

## 2. Controladores (todos los métodos públicos)

### `Admin/AdminCampusController.php`

- `__construct()`
- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`
- `createDean()`
- `storeDean()`

### `Admin/BackupController.php`

- `__construct()`
- `index()`
- `run()`
- `testConnection()`

### `Admin/DatabaseManagerController.php`

- `__construct()`
- `index()`
- `switchDatabase()`
- `checkHealth()`
- `createBackup()`
- `syncGlobalBackup()`
- `updateConnection()`

### `Admin/AdminProcedureController.php`

- `__construct()`
- `index()`
- `update()`
- `downloadAttachment()`
- `downloadResponse()`

### `AdminAdmissionController.php`

- `index()`
- `show()`
- `edit()`
- `update()`
- `destroy()`
- `updateStatus()`
- `convert()`
- `revealCredentials()`
- `regeneratePassword()`
- `downloadDocument()`
- `previewDocument()`
- `reviewDocument()`

### `AdminAdmissionWindowController.php`

- `enrollments()`
- `applications()`
- `update()`
- `updateApplications()`

### `AdminBannerController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminCampusMoveOperationController.php`

- `__construct()`
- `rollback()`

### `AdminCareerController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminClassroomController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminCourseController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminCurriculumController.php`

- `pdf()`
- `index()`
- `show()`

### `AdminDashboardController.php`

- `index()`

### `AdminDocumentDirectoryController.php`

- `__construct()`
- `index()`
- `orphans()`
- `correctNationalId()`
- `move()`
- `destinations()`
- `moveDocument()`
- `moveCampus()`
- `approveRevision()`
- `rejectRevision()`
- `retryRevision()`
- `trashAdmission()`
- `trash()`
- `restore()`
- `forceDeleteTrash()`
- `discard()`
- `apply()`
- `preview()`

### `AdminEntryController.php`

- `__invoke()`

### `AdminHonorRollController.php`

- `index()`

### `AdminLoginController.php`

- `show()`

### `AdminModuleController.php`

- `index()`

### `AdminNewsController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminProfessorController.php`

- `index()`
- `show()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminRoleController.php`

- `index()`
- `store()`
- `update()`
- `destroy()`
- `storePermission()`
- `updatePermission()`
- `destroyPermission()`
- `updateUser()`

### `AdminScheduleController.php`

- `index()`
- `create()`
- `edit()`
- `store()`
- `update()`
- `show()`
- `pdf()`
- `ics()`
- `destroy()`

### `AdminStudentProfileController.php`

- `show()`
- `photo()`
- `edit()`
- `update()`
- `destroy()`

### `AdminStudentSuspensionController.php`

- `__construct()`
- `index()`
- `update()`
- `manualEnrollment()`

### `AdminSubjectController.php`

- `index()`
- `create()`
- `store()`
- `edit()`
- `update()`
- `destroy()`

### `AdminUserCampusController.php`

- `__construct()`
- `move()`

### `AdminUserPasswordController.php`

- `store()`
- `reveal()`
- `regenerate()`

### `AdmissionController.php`

- `__construct()`
- `create()`
- `checkIdentity()`
- `store()`
- `show()`
- `storeDocument()`
- `destroyDocument()`

### `AdmissionLookupController.php`

- `index()`
- `lookup()`

### `Auth/PasswordDefinitionController.php`

- `edit()`
- `update()`

### `Controller.php`

- (sin métodos públicos detectados)

### `DashboardController.php`

- `index()`
- `graduateRecord()`
- `graduatePrograms()`

### `EvaluationPlanItemController.php`

- `store()`
- `update()`
- `destroy()`

### `EvaluationPlanScoreController.php`

- `update()`

### `LandingController.php`

- `__construct()`
- `index()`
- `campusesIndex()`
- `campusShow()`
- `news()`
- `career()`
- `showNews()`

### `NewsletterSubscriptionController.php`

- `store()`

### `ProfessorEvaluationPlanController.php`

- `index()`
- `create()`
- `store()`
- `show()`
- `destroy()`

### `ProfessorGradeController.php`

- `update()`

### `ProfessorProfileController.php`

- `edit()`
- `update()`

### `ProfessorStudentController.php`

- `show()`

### `ProfessorWorkspaceController.php`

- `students()`
- `grades()`
- `careers()`
- `schedule()`
- `scheduleIcs()`

### `Settings/ProfileController.php`

- `edit()`
- `update()`
- `destroy()`

### `Settings/SecurityController.php`

- `edit()`
- `update()`

### `Student/DashboardController.php`

- `index()`
- `application()`
- `subjects()`
- `grades()`
- `professors()`
- `curriculum()`
- `schedule()`
- `profile()`
- `updateProfile()`

### `Student/StudentProcedureController.php`

- `__construct()`
- `index()`
- `store()`
- `downloadAttachment()`
- `downloadResponse()`

### `Student/StudentAvatarController.php`

- `update()`

### `Student/StudentDocumentController.php`

- `store()`
- `preview()`
- `download()`

### `Student/StudentEnrollmentController.php`

- `__construct()`
- `index()`
- `store()`
- `sheet()`

### `Student/StudentNotificationController.php`

- `__invoke()`

### `Student/StudentPhotoController.php`

- `__invoke()`

### `Student/StudentProfessorController.php`

- `show()`

### `Student/StudentScheduleController.php`

- `download()`

### `Student/StudentSecurityController.php`

- `index()`
- `sendResetLink()`

## 3. Form Requests (`app/Http/Requests`)

- `ApplyDocumentRequest.php`
- `BannerRequest.php`
- `CampusRequest.php`
- `CareerRequest.php`
- `CheckAdmissionIdentityRequest.php`
- `ClassroomRequest.php`
- `CorrectNationalIdRequest.php`
- `CourseRequest.php`
- `DiscardDocumentRequest.php`
- `EvaluationPlanItemRequest.php`
- `EvaluationPlanScoresRequest.php`
- `LookupAdmissionRequest.php`
- `ManualEnrollmentRequest.php`
- `MoveAdmissionCampusRequest.php`
- `MoveDocumentRequest.php`
- `MoveDocumentsRequest.php`
- `MoveUserCampusRequest.php`
- `NewsPostRequest.php`
- `ProfessorRequest.php`
- `RejectDocumentRevisionRequest.php`
- `ReviewAdmissionDocumentRequest.php`
- `RollbackCampusMoveRequest.php`
- `ScheduleRequest.php`
- `Settings/PasswordUpdateRequest.php`
- `Settings/ProfileDeleteRequest.php`
- `Settings/ProfileUpdateRequest.php`
- `Settings/TwoFactorAuthenticationRequest.php`
- `StoreAdmissionDocumentRequest.php`
- `StoreAdmissionRequest.php`
- `StoreEvaluationPlanRequest.php`
- `StoreProcedureRequest.php`
- `StudentEnrollmentRequest.php`
- `SubjectRequest.php`
- `SwitchDatabaseRequest.php`
- `UpdateAdmissionRequest.php`
- `UpdateAdmissionStatusRequest.php`
- `UpdateAdmissionWindowRequest.php`
- `UpdateCampusConfigRequest.php`
- `UpdateDatabaseConnectionRequest.php`
- `UpdateEnrollmentWindowRequest.php`
- `UpdateGradeRequest.php`
- `UpdateOwnStudentProfileRequest.php`
- `UpdateProcedureRequestRequest.php`
- `UpdateProfessorProfileRequest.php`
- `UpdateStudentAvatarRequest.php`
- `UpdateStudentProfileRequest.php`
- `UpdateStudentSuspensionRequest.php`

## 4. Middleware (`app/Http/Middleware`)

- `DatabaseFallbackMiddleware.php`
- `EnsureAdminPortal.php`
- `EnsurePasswordIsDefined.php`
- `HandleAppearance.php`
- `HandleInertiaRequests.php`
- `ResolveCampusContext.php`

## 5. Services (`app/Services`)

- `AdminBadgeService.php`
- `AdmissionRecordService.php`
- `AuditLogger.php`
- `BackupService.php`
- `BackupTrashService.php`
- `CampusCodeGenerator.php`
- `CampusContextResolver.php`
- `CampusService.php`
- `DatabaseBackupService.php`
- `DatabaseManagerService.php`
- `DocumentDirectoryService.php`
- `EmailTemplateRenderer.php`
- `InitialPasswordService.php`
- `OperationalDocumentStorage.php`
- `StudentBadgeService.php`
- `StudentEnrollmentStatusService.php`
- `StudentSuspensionService.php`

## 6. Support (`app/Support`)

- `AcademicOptions.php`
- `AdminModuleCatalog.php`
- `AdmissionIdentity.php`
- `AdmissionTimeline.php`
- `AdmissionWindow.php`
- `CalendarExport.php`
- `CurriculumPdf.php`
- `ElectiveSlotCatalog.php`
- `EvaluationPlanDates.php`
- `EvaluationPlanGrading.php`
- `EvaluationPlanSheet.php`
- `ProfessorAssignments.php`
- `ProfessorSchedule.php`
- `ProfessorWorkspace.php`
- `ProcedureRecordStorage.php`
- `ScheduleCalendar.php`
- `ScheduleConflictDetector.php`
- `StudentCodeGenerator.php`
- `StudentEnrollment.php`
- `StudentEnrollmentSheetPdf.php`
- `StudentGrades.php`
- `StudentProfilePrivacy.php`
- `StudentReviewRequests.php`
- `StudentSchedule.php`
- `StudentSchedulePdf.php`
- `SubjectCode.php`

## 7. Enums (`app/Enums`)

- `AdmissionDocumentStatus.php`
- `AdmissionDocumentType.php`
- `AdmissionStatus.php`
- `Permission.php`
- `ProcedureRequestStatus.php`
- `ProcedureRequestType.php`
- `ProgramType.php`
- `Role.php`
- `SuspensionResolution.php`

## 8. Mail (`app/Mail`)

- `AdmissionConverted.php`
- `AdmissionReceived.php`
- `AdmissionStatusChanged.php`
- `PasswordResetByAdmin.php`
- `ProcedureRequestStatusChanged.php`

## 9. Notifications (`app/Notifications`)

- `SchedulePublishedNotification.php`
- `StudentSuspendedNotification.php`

## 10. Responses (`app/Http/Responses`)

- `LoginResponse.php`

## 11. Console Commands (`app/Console/Commands`)

- `BackupDatabase.php`
- `CreateSuperAdmin.php`
- `DatabaseHealthCheck.php`
- `PruneOldNews.php`
- `PurgeTrash.php`
- `ResetUserPassword.php`
- `RestoreDatabase.php`

## 12. Actions / Concerns / Traits (app)

### Actions

- `Fortify/CreateNewUser.php`
- `Fortify/ResetUserPassword.php`
- `Schedules/NotifyMatchingStudents.php`

### Concerns

- `PasswordValidationRules.php`
- `ProfileValidationRules.php`

### Traits


## 13. Rutas (método, URI, nombre, acción, middleware)

> Total: 256 rutas.

| Método | URI | Nombre | Acción | Middleware |
|---|---|---|---|---|
| `GET` | `.well-known/passkey-endpoints` | `well-known.passkeys` | `Closure` | web |
| `GET` | `/` | `landing` | `App\Http\Controllers\LandingController@index` | web |
| `POST` | `_boost/browser-logs` | `boost.browser-logs` | `Closure` |  |
| `GET` | `_inertia/devtools/entries` | `` | `Inertia\DevTools\Http\EntriesController@index` | Inertia\DevTools\Http\PreventPreviousUrlTracking, web, Inertia\DevTools\Http\PreserveFlashData, Inertia\DevTools\Http\Authorize |
| `GET` | `_inertia/devtools/entries/{id}` | `` | `Inertia\DevTools\Http\EntriesController@show` | Inertia\DevTools\Http\PreventPreviousUrlTracking, web, Inertia\DevTools\Http\PreserveFlashData, Inertia\DevTools\Http\Authorize |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `admin` | `` | `Illuminate\Routing\RedirectController` | web |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `admin/dashboard` | `` | `Illuminate\Routing\RedirectController` | web |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `admin/login` | `` | `Illuminate\Routing\RedirectController` | web |
| `GET` | `administracion` | `admin.entry` | `App\Http\Controllers\AdminEntryController` | web |
| `GET` | `administracion/iniciar-sesion` | `admin.login` | `App\Http\Controllers\AdminLoginController@show` | web |
| `GET` | `administracion/panel` | `admin.dashboard` | `App\Http\Controllers\AdminDashboardController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal |
| `GET` | `administracion/panel/admisiones` | `admin.admissions.index` | `App\Http\Controllers\AdminAdmissionController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `PUT` | `administracion/panel/admisiones/{admission:code}` | `admin.admissions.update` | `App\Http\Controllers\AdminAdmissionController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `DELETE` | `administracion/panel/admisiones/{admission:code}` | `admin.admissions.destroy` | `App\Http\Controllers\AdminAdmissionController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/admisiones/{admission:code}` | `admin.admissions.show` | `App\Http\Controllers\AdminAdmissionController@show` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `POST` | `administracion/panel/admisiones/{admission:code}/convertir` | `admin.admissions.convert` | `App\Http\Controllers\AdminAdmissionController@convert` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/admisiones/{admission:code}/credenciales` | `admin.admissions.credentials` | `App\Http\Controllers\AdminAdmissionController@revealCredentials` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `PATCH` | `administracion/panel/admisiones/{admission:code}/documentos/{document}` | `admin.admissions.documents.review` | `App\Http\Controllers\AdminAdmissionController@reviewDocument` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/admisiones/{admission:code}/documentos/{document}/descargar` | `admin.admissions.documents.download` | `App\Http\Controllers\AdminAdmissionController@downloadDocument` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/admisiones/{admission:code}/documentos/{document}/ver` | `admin.admissions.documents.preview` | `App\Http\Controllers\AdminAdmissionController@previewDocument` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/admisiones/{admission:code}/editar` | `admin.admissions.edit` | `App\Http\Controllers\AdminAdmissionController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `PATCH` | `administracion/panel/admisiones/{admission:code}/estado` | `admin.admissions.status` | `App\Http\Controllers\AdminAdmissionController@updateStatus` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `POST` | `administracion/panel/admisiones/{admission:code}/regenerar-contrasena` | `admin.admissions.regenerate-password` | `App\Http\Controllers\AdminAdmissionController@regeneratePassword` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.view |
| `GET` | `administracion/panel/aulas` | `admin.classrooms.index` | `App\Http\Controllers\AdminClassroomController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `POST` | `administracion/panel/aulas` | `admin.classrooms.store` | `App\Http\Controllers\AdminClassroomController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/aulas/crear` | `admin.classrooms.create` | `App\Http\Controllers\AdminClassroomController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `PUT` | `administracion/panel/aulas/{classroom}` | `admin.classrooms.update` | `App\Http\Controllers\AdminClassroomController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `DELETE` | `administracion/panel/aulas/{classroom}` | `admin.classrooms.destroy` | `App\Http\Controllers\AdminClassroomController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/aulas/{classroom}/editar` | `admin.classrooms.edit` | `App\Http\Controllers\AdminClassroomController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/banners` | `admin.banners.index` | `App\Http\Controllers\AdminBannerController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `POST` | `administracion/panel/banners` | `admin.banners.store` | `App\Http\Controllers\AdminBannerController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `GET` | `administracion/panel/banners/crear` | `admin.banners.create` | `App\Http\Controllers\AdminBannerController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `PUT` | `administracion/panel/banners/{banner}` | `admin.banners.update` | `App\Http\Controllers\AdminBannerController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `DELETE` | `administracion/panel/banners/{banner}` | `admin.banners.destroy` | `App\Http\Controllers\AdminBannerController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `GET` | `administracion/panel/banners/{banner}/editar` | `admin.banners.edit` | `App\Http\Controllers\AdminBannerController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:banners.view |
| `GET` | `administracion/panel/carreras` | `admin.careers.index` | `App\Http\Controllers\AdminCareerController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `POST` | `administracion/panel/carreras` | `admin.careers.store` | `App\Http\Controllers\AdminCareerController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `GET` | `administracion/panel/carreras/crear` | `admin.careers.create` | `App\Http\Controllers\AdminCareerController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `PUT` | `administracion/panel/carreras/{career}` | `admin.careers.update` | `App\Http\Controllers\AdminCareerController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `DELETE` | `administracion/panel/carreras/{career}` | `admin.careers.destroy` | `App\Http\Controllers\AdminCareerController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `GET` | `administracion/panel/carreras/{career}/editar` | `admin.careers.edit` | `App\Http\Controllers\AdminCareerController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:careers.view |
| `GET` | `administracion/panel/cuadro-de-honor` | `admin.honor-roll.index` | `App\Http\Controllers\AdminHonorRollController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:grades.view |
| `GET` | `administracion/panel/cursos` | `admin.courses.index` | `App\Http\Controllers\AdminCourseController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `POST` | `administracion/panel/cursos` | `admin.courses.store` | `App\Http\Controllers\AdminCourseController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `GET` | `administracion/panel/cursos/crear` | `admin.courses.create` | `App\Http\Controllers\AdminCourseController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `PUT` | `administracion/panel/cursos/{course}` | `admin.courses.update` | `App\Http\Controllers\AdminCourseController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `DELETE` | `administracion/panel/cursos/{course}` | `admin.courses.destroy` | `App\Http\Controllers\AdminCourseController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `GET` | `administracion/panel/cursos/{course}/editar` | `admin.courses.edit` | `App\Http\Controllers\AdminCourseController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:courses.view |
| `GET` | `administracion/panel/directorio-documental` | `admin.document-directory.index` | `App\Http\Controllers\AdminDocumentDirectoryController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/aplicar` | `admin.document-directory.apply` | `App\Http\Controllers\AdminDocumentDirectoryController@apply` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/descartar` | `admin.document-directory.discard` | `App\Http\Controllers\AdminDocumentDirectoryController@discard` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `GET` | `administracion/panel/directorio-documental/destinos` | `admin.document-directory.destinations` | `App\Http\Controllers\AdminDocumentDirectoryController@destinations` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `GET` | `administracion/panel/directorio-documental/huerfanos` | `admin.document-directory.orphans` | `App\Http\Controllers\AdminDocumentDirectoryController@orphans` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/mover` | `admin.document-directory.move` | `App\Http\Controllers\AdminDocumentDirectoryController@move` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/mover-documento` | `admin.document-directory.move-document` | `App\Http\Controllers\AdminDocumentDirectoryController@moveDocument` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/mover-sede/{admission}` | `admin.document-directory.move-campus` | `App\Http\Controllers\AdminDocumentDirectoryController@moveCampus` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `GET` | `administracion/panel/directorio-documental/papelera` | `admin.document-directory.trash.index` | `App\Http\Controllers\AdminDocumentDirectoryController@trash` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/papelera/{admission}/eliminar-definitivamente` | `admin.document-directory.trash.force-delete` | `App\Http\Controllers\AdminDocumentDirectoryController@forceDeleteTrash` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/papelera/{admission}/restaurar` | `admin.document-directory.trash.restore` | `App\Http\Controllers\AdminDocumentDirectoryController@restore` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/revisiones/{revision}/aprobar` | `admin.document-directory.revisions.approve` | `App\Http\Controllers\AdminDocumentDirectoryController@approveRevision` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/revisiones/{revision}/rechazar` | `admin.document-directory.revisions.reject` | `App\Http\Controllers\AdminDocumentDirectoryController@rejectRevision` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/revisiones/{revision}/reintentar` | `admin.document-directory.revisions.retry` | `App\Http\Controllers\AdminDocumentDirectoryController@retryRevision` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `GET` | `administracion/panel/directorio-documental/vista-previa` | `admin.document-directory.preview` | `App\Http\Controllers\AdminDocumentDirectoryController@preview` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/{admission}/corregir-cedula` | `admin.document-directory.correct-national-id` | `App\Http\Controllers\AdminDocumentDirectoryController@correctNationalId` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `POST` | `administracion/panel/directorio-documental/{admission}/papelera` | `admin.document-directory.trash` | `App\Http\Controllers\AdminDocumentDirectoryController@trashAdmission` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:documents.directory.manage |
| `GET` | `administracion/panel/estudiantes` | `admin.students.index` | `App\Http\Controllers\AdminModuleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `PUT` | `administracion/panel/estudiantes/{student:student_code}` | `admin.students.update` | `App\Http\Controllers\AdminStudentProfileController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `DELETE` | `administracion/panel/estudiantes/{student:student_code}` | `admin.students.destroy` | `App\Http\Controllers\AdminStudentProfileController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `GET` | `administracion/panel/estudiantes/{student:student_code}` | `admin.students.show` | `App\Http\Controllers\AdminStudentProfileController@show` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `GET` | `administracion/panel/estudiantes/{student:student_code}/editar` | `admin.students.edit` | `App\Http\Controllers\AdminStudentProfileController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `GET` | `administracion/panel/estudiantes/{student:student_code}/foto` | `admin.students.photo` | `App\Http\Controllers\AdminStudentProfileController@photo` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.view |
| `POST` | `administracion/panel/estudiantes/{student:student_code}/inscripcion-manual` | `admin.students.manual-enrollment` | `App\Http\Controllers\AdminStudentSuspensionController@manualEnrollment` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:enrollments.manage |
| `GET` | `administracion/panel/finanzas` | `admin.finance.index` | `App\Http\Controllers\AdminModuleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:finance.view |
| `GET` | `administracion/panel/gestor-base-datos` | `admin.database-manager.index` | `App\Http\Controllers\Admin\DatabaseManagerController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `PUT` | `administracion/panel/gestor-base-datos/cambiar` | `admin.database-manager.switch` | `App\Http\Controllers\Admin\DatabaseManagerController@switchDatabase` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `POST` | `administracion/panel/gestor-base-datos/respaldo` | `admin.database-manager.backup` | `App\Http\Controllers\Admin\DatabaseManagerController@createBackup` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `POST` | `administracion/panel/gestor-base-datos/sincronizar-global` | `admin.database-manager.sync-global` | `App\Http\Controllers\Admin\DatabaseManagerController@syncGlobalBackup` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `POST` | `administracion/panel/gestor-base-datos/verificar-salud` | `admin.database-manager.check-health` | `App\Http\Controllers\Admin\DatabaseManagerController@checkHealth` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `PUT` | `administracion/panel/gestor-base-datos/{connection}` | `admin.database-manager.update` | `App\Http\Controllers\Admin\DatabaseManagerController@updateConnection` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:settings.manage |
| `GET` | `administracion/panel/horarios` | `admin.schedules.index` | `App\Http\Controllers\AdminScheduleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `POST` | `administracion/panel/horarios` | `admin.schedules.store` | `App\Http\Controllers\AdminScheduleController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/horarios/crear` | `admin.schedules.create` | `App\Http\Controllers\AdminScheduleController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `PUT` | `administracion/panel/horarios/{schedule}` | `admin.schedules.update` | `App\Http\Controllers\AdminScheduleController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/horarios/{schedule}` | `admin.schedules.show` | `App\Http\Controllers\AdminScheduleController@show` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `DELETE` | `administracion/panel/horarios/{schedule}` | `admin.schedules.destroy` | `App\Http\Controllers\AdminScheduleController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/horarios/{schedule}/editar` | `admin.schedules.edit` | `App\Http\Controllers\AdminScheduleController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/horarios/{schedule}/ics` | `admin.schedules.ics` | `App\Http\Controllers\AdminScheduleController@ics` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/horarios/{schedule}/pdf` | `admin.schedules.pdf` | `App\Http\Controllers\AdminScheduleController@pdf` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:schedules.view |
| `GET` | `administracion/panel/inscripciones` | `admin.enrollments.index` | `App\Http\Controllers\AdminAdmissionWindowController@enrollments` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.window |
| `PUT` | `administracion/panel/inscripciones` | `admin.enrollments.update` | `App\Http\Controllers\AdminAdmissionWindowController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.window |
| `GET` | `administracion/panel/materias` | `admin.subjects.index` | `App\Http\Controllers\AdminSubjectController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `POST` | `administracion/panel/materias` | `admin.subjects.store` | `App\Http\Controllers\AdminSubjectController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `GET` | `administracion/panel/materias/crear` | `admin.subjects.create` | `App\Http\Controllers\AdminSubjectController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `PUT` | `administracion/panel/materias/{subject}` | `admin.subjects.update` | `App\Http\Controllers\AdminSubjectController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `DELETE` | `administracion/panel/materias/{subject}` | `admin.subjects.destroy` | `App\Http\Controllers\AdminSubjectController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `GET` | `administracion/panel/materias/{subject}/editar` | `admin.subjects.edit` | `App\Http\Controllers\AdminSubjectController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `GET` | `administracion/panel/notas` | `admin.grades.index` | `App\Http\Controllers\AdminModuleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:grades.view |
| `GET` | `administracion/panel/noticias` | `admin.news.index` | `App\Http\Controllers\AdminNewsController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `POST` | `administracion/panel/noticias` | `admin.news.store` | `App\Http\Controllers\AdminNewsController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `GET` | `administracion/panel/noticias/crear` | `admin.news.create` | `App\Http\Controllers\AdminNewsController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `PUT` | `administracion/panel/noticias/{newsPost}` | `admin.news.update` | `App\Http\Controllers\AdminNewsController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `DELETE` | `administracion/panel/noticias/{newsPost}` | `admin.news.destroy` | `App\Http\Controllers\AdminNewsController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `GET` | `administracion/panel/noticias/{newsPost}/editar` | `admin.news.edit` | `App\Http\Controllers\AdminNewsController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:news.view |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `administracion/panel/nucleos` | `admin.` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.view |
| `POST` | `administracion/panel/operaciones-traslado-nucleo/{operation}/revertir` | `admin.campus-move-operations.rollback` | `App\Http\Controllers\AdminCampusMoveOperationController@rollback` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal |
| `GET` | `administracion/panel/pensums` | `admin.curricula.index` | `App\Http\Controllers\AdminCurriculumController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `GET` | `administracion/panel/pensums/{career:code}` | `admin.curricula.show` | `App\Http\Controllers\AdminCurriculumController@show` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `GET` | `administracion/panel/pensums/{career:code}/pdf` | `admin.curricula.pdf` | `App\Http\Controllers\AdminCurriculumController@pdf` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:subjects.view |
| `POST` | `administracion/panel/permisos` | `admin.permissions.store` | `App\Http\Controllers\AdminRoleController@storePermission` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `PUT` | `administracion/panel/permisos/{permission}` | `admin.permissions.update` | `App\Http\Controllers\AdminRoleController@updatePermission` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `DELETE` | `administracion/panel/permisos/{permission}` | `admin.permissions.destroy` | `App\Http\Controllers\AdminRoleController@destroyPermission` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `GET` | `administracion/panel/preinscripciones` | `admin.applications.index` | `App\Http\Controllers\AdminAdmissionWindowController@applications` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.window |
| `PUT` | `administracion/panel/preinscripciones` | `admin.applications.update` | `App\Http\Controllers\AdminAdmissionWindowController@updateApplications` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.window |
| `GET` | `administracion/panel/profesores` | `admin.professors.index` | `App\Http\Controllers\AdminProfessorController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `POST` | `administracion/panel/profesores` | `admin.professors.store` | `App\Http\Controllers\AdminProfessorController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `GET` | `administracion/panel/profesores/crear` | `admin.professors.create` | `App\Http\Controllers\AdminProfessorController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `PUT` | `administracion/panel/profesores/{professor}` | `admin.professors.update` | `App\Http\Controllers\AdminProfessorController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `DELETE` | `administracion/panel/profesores/{professor}` | `admin.professors.destroy` | `App\Http\Controllers\AdminProfessorController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `GET` | `administracion/panel/profesores/{professor}` | `admin.professors.show` | `App\Http\Controllers\AdminProfessorController@show` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `GET` | `administracion/panel/profesores/{professor}/editar` | `admin.professors.edit` | `App\Http\Controllers\AdminProfessorController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:professors.view |
| `GET` | `administracion/panel/respaldos` | `admin.backups.index` | `App\Http\Controllers\Admin\BackupController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:backups.manage |
| `POST` | `administracion/panel/respaldos/ejecutar` | `admin.backups.run` | `App\Http\Controllers\Admin\BackupController@run` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:backups.manage |
| `POST` | `administracion/panel/respaldos/probar-conexion` | `admin.backups.test-connection` | `App\Http\Controllers\Admin\BackupController@testConnection` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:backups.manage |
| `GET` | `administracion/panel/roles` | `admin.roles.index` | `App\Http\Controllers\AdminRoleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `POST` | `administracion/panel/roles` | `admin.roles.store` | `App\Http\Controllers\AdminRoleController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `PUT` | `administracion/panel/roles/{role}` | `admin.roles.update` | `App\Http\Controllers\AdminRoleController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `DELETE` | `administracion/panel/roles/{role}` | `admin.roles.destroy` | `App\Http\Controllers\AdminRoleController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `GET` | `administracion/panel/sedes` | `admin.campuses.index` | `App\Http\Controllers\Admin\AdminCampusController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.view |
| `POST` | `administracion/panel/sedes` | `admin.campuses.store` | `App\Http\Controllers\Admin\AdminCampusController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `GET` | `administracion/panel/sedes/crear` | `admin.campuses.create` | `App\Http\Controllers\Admin\AdminCampusController@create` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `PUT` | `administracion/panel/sedes/{campus}` | `admin.campuses.update` | `App\Http\Controllers\Admin\AdminCampusController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `DELETE` | `administracion/panel/sedes/{campus}` | `admin.campuses.destroy` | `App\Http\Controllers\Admin\AdminCampusController@destroy` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `GET` | `administracion/panel/sedes/{campus}/decano` | `admin.campuses.dean.create` | `App\Http\Controllers\Admin\AdminCampusController@createDean` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `POST` | `administracion/panel/sedes/{campus}/decano` | `admin.campuses.dean.store` | `App\Http\Controllers\Admin\AdminCampusController@storeDean` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `GET` | `administracion/panel/sedes/{campus}/editar` | `admin.campuses.edit` | `App\Http\Controllers\Admin\AdminCampusController@edit` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:nucleos.manage |
| `GET` | `administracion/panel/suspensiones` | `admin.suspensions.index` | `App\Http\Controllers\AdminStudentSuspensionController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.suspension.manage |
| `PUT` | `administracion/panel/suspensiones/{suspension}` | `admin.suspensions.update` | `App\Http\Controllers\AdminStudentSuspensionController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:students.suspension.manage |
| `GET` | `administracion/panel/tramites` | `admin.procedures.index` | `App\Http\Controllers\Admin\AdminProcedureController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.manage |
| `GET` | `administracion/panel/tramites/{procedure}/adjunto` | `admin.procedures.attachment` | `App\Http\Controllers\Admin\AdminProcedureController@downloadAttachment` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.manage |
| `GET` | `administracion/panel/tramites/{procedure}/documento` | `admin.procedures.response` | `App\Http\Controllers\Admin\AdminProcedureController@downloadResponse` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.manage |
| `PATCH` | `administracion/panel/tramites/{procedure}` | `admin.procedures.update` | `App\Http\Controllers\Admin\AdminProcedureController@update` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:admissions.manage |
| `GET` | `administracion/panel/usuarios` | `admin.users.index` | `App\Http\Controllers\AdminModuleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:users.view |
| `PUT` | `administracion/panel/usuarios/{user}/acceso` | `admin.roles.users.update` | `App\Http\Controllers\AdminRoleController@updateUser` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:roles.manage |
| `GET` | `administracion/panel/usuarios/{user}/credenciales-contrasena` | `admin.users.password.credentials` | `App\Http\Controllers\AdminUserPasswordController@reveal` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:users.password.reset |
| `POST` | `administracion/panel/usuarios/{user}/mover-sede` | `admin.users.move-campus` | `App\Http\Controllers\AdminUserCampusController@move` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:users.manage |
| `POST` | `administracion/panel/usuarios/{user}/regenerar-contrasena` | `admin.users.password.regenerate` | `App\Http\Controllers\AdminUserPasswordController@regenerate` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:users.password.reset |
| `POST` | `administracion/panel/usuarios/{user}/restablecer-contrasena` | `admin.users.password.reset` | `App\Http\Controllers\AdminUserPasswordController@store` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal, permission:users.password.reset |
| `GET` | `administracion/panel/{module}` | `admin.module` | `App\Http\Controllers\AdminModuleController@index` | web, auth, verified, password.defined, App\Http\Middleware\EnsureAdminPortal |
| `GET` | `carreras/{career:code}` | `careers.show` | `App\Http\Controllers\LandingController@career` | web |
| `GET` | `configuracion/apariencia` | `appearance.edit` | `Inertia\Controller` | web, auth, verified, password.defined |
| `PUT` | `configuracion/contrasena` | `security.password.update` | `App\Http\Controllers\Settings\SecurityController@update` | web, auth, verified, password.defined, throttle:6,1 |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `configuracion/password` | `` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined |
| `GET` | `configuracion/perfil` | `profile.edit` | `App\Http\Controllers\Settings\ProfileController@edit` | web, auth, password.defined |
| `PATCH` | `configuracion/perfil` | `profile.update` | `App\Http\Controllers\Settings\ProfileController@update` | web, auth, password.defined |
| `DELETE` | `configuracion/perfil` | `profile.destroy` | `App\Http\Controllers\Settings\ProfileController@destroy` | web, auth, verified, password.defined |
| `GET` | `configuracion/seguridad` | `security.edit` | `App\Http\Controllers\Settings\SecurityController@edit` | web, auth, verified, password.defined, Illuminate\Auth\Middleware\RequirePassword |
| `GET` | `dashboard` | `dashboard` | `App\Http\Controllers\DashboardController@index` | web, auth, verified, password.defined |
| `POST` | `dashboard/estudiante/avatar` | `student.avatar.update` | `App\Http\Controllers\Student\StudentAvatarController@update` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/calificaciones` | `student.grades` | `App\Http\Controllers\Student\DashboardController@grades` | web, auth, verified, password.defined, permission:portal.estudiante |
| `POST` | `dashboard/estudiante/documentos` | `student.documents.store` | `App\Http\Controllers\Student\StudentDocumentController@store` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/documentos/{document}` | `student.documents.preview` | `App\Http\Controllers\Student\StudentDocumentController@preview` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/documentos/{document}/descargar` | `student.documents.download` | `App\Http\Controllers\Student\StudentDocumentController@download` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/foto` | `student.photo` | `App\Http\Controllers\Student\StudentPhotoController` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/horario` | `student.schedule` | `App\Http\Controllers\Student\DashboardController@schedule` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/horario/pdf` | `student.schedule.pdf` | `App\Http\Controllers\Student\StudentScheduleController@download` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/inscripciones` | `student.enrollment.index` | `App\Http\Controllers\Student\StudentEnrollmentController@index` | web, auth, verified, password.defined, permission:portal.estudiante |
| `POST` | `dashboard/estudiante/inscripciones` | `student.enrollment.store` | `App\Http\Controllers\Student\StudentEnrollmentController@store` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/inscripciones/planilla` | `student.enrollment.sheet` | `App\Http\Controllers\Student\StudentEnrollmentController@sheet` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/materias` | `student.subjects` | `App\Http\Controllers\Student\DashboardController@subjects` | web, auth, verified, password.defined, permission:portal.estudiante |
| `PATCH` | `dashboard/estudiante/notificaciones/{notification}/leer` | `student.notifications.read` | `App\Http\Controllers\Student\StudentNotificationController` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/pensum` | `student.curriculum` | `App\Http\Controllers\Student\DashboardController@curriculum` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/perfil` | `student.profile` | `App\Http\Controllers\Student\DashboardController@profile` | web, auth, verified, password.defined, permission:portal.estudiante |
| `PUT` | `dashboard/estudiante/perfil` | `student.profile.update` | `App\Http\Controllers\Student\DashboardController@updateProfile` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/profesores` | `student.professors` | `App\Http\Controllers\Student\DashboardController@professors` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/profesores/{professor}` | `student.professors.show` | `App\Http\Controllers\Student\StudentProfessorController@show` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/seguridad` | `student.security` | `App\Http\Controllers\Student\StudentSecurityController@index` | web, auth, verified, password.defined, permission:portal.estudiante, Illuminate\Auth\Middleware\RequirePassword |
| `POST` | `dashboard/estudiante/seguridad/solicitar-reset` | `student.security.reset` | `App\Http\Controllers\Student\StudentSecurityController@sendResetLink` | web, auth, verified, password.defined, permission:portal.estudiante, throttle:3,10 |
| `GET` | `dashboard/estudiante/solicitud` | `student.application` | `App\Http\Controllers\Student\DashboardController@application` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/tramites` | `student.procedures` | `App\Http\Controllers\Student\StudentProcedureController@index` | web, auth, verified, password.defined, permission:portal.estudiante |
| `POST` | `dashboard/estudiante/tramites` | `student.procedures.store` | `App\Http\Controllers\Student\StudentProcedureController@store` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/tramites/{procedure}/adjunto` | `student.procedures.attachment` | `App\Http\Controllers\Student\StudentProcedureController@downloadAttachment` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/estudiante/tramites/{procedure}/documento` | `student.procedures.response` | `App\Http\Controllers\Student\StudentProcedureController@downloadResponse` | web, auth, verified, password.defined, permission:portal.estudiante |
| `GET` | `dashboard/graduado/programas` | `graduate.programs` | `App\Http\Controllers\DashboardController@graduatePrograms` | web, auth, verified, password.defined, permission:portal.graduado |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `dashboard/graduado/record` | `graduate.record.legacy` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined, permission:portal.graduado |
| `GET` | `dashboard/graduado/registro` | `graduate.record` | `App\Http\Controllers\DashboardController@graduateRecord` | web, auth, verified, password.defined, permission:portal.graduado |
| `GET` | `dashboard/profesor/cargar-notas` | `professor.grades.index` | `App\Http\Controllers\ProfessorWorkspaceController@grades` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/estudiantes` | `professor.students` | `App\Http\Controllers\ProfessorWorkspaceController@students` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/estudiantes/{student:student_code}` | `professor.students.show` | `App\Http\Controllers\ProfessorStudentController@show` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/horario` | `professor.schedule` | `App\Http\Controllers\ProfessorWorkspaceController@schedule` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/horario/ics` | `professor.schedule.ics` | `App\Http\Controllers\ProfessorWorkspaceController@scheduleIcs` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/mis-carreras` | `professor.careers` | `App\Http\Controllers\ProfessorWorkspaceController@careers` | web, auth, verified, password.defined, permission:portal.profesor |
| `PUT` | `dashboard/profesor/notas/{enrollment}` | `professor.grades.update` | `App\Http\Controllers\ProfessorGradeController@update` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/perfil` | `professor.profile.edit` | `App\Http\Controllers\ProfessorProfileController@edit` | web, auth, verified, password.defined, permission:portal.profesor |
| `PUT` | `dashboard/profesor/perfil` | `professor.profile.update` | `App\Http\Controllers\ProfessorProfileController@update` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/planes-evaluacion` | `professor.plans.index` | `App\Http\Controllers\ProfessorEvaluationPlanController@index` | web, auth, verified, password.defined, permission:portal.profesor |
| `POST` | `dashboard/profesor/planes-evaluacion` | `professor.plans.store` | `App\Http\Controllers\ProfessorEvaluationPlanController@store` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/planes-evaluacion/crear` | `professor.plans.create` | `App\Http\Controllers\ProfessorEvaluationPlanController@create` | web, auth, verified, password.defined, permission:portal.profesor |
| `DELETE` | `dashboard/profesor/planes-evaluacion/{plan}` | `professor.plans.destroy` | `App\Http\Controllers\ProfessorEvaluationPlanController@destroy` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `dashboard/profesor/planes-evaluacion/{plan}` | `professor.plans.show` | `App\Http\Controllers\ProfessorEvaluationPlanController@show` | web, auth, verified, password.defined, permission:portal.profesor |
| `POST` | `dashboard/profesor/planes-evaluacion/{plan}/evaluaciones` | `professor.plans.items.store` | `App\Http\Controllers\EvaluationPlanItemController@store` | web, auth, verified, password.defined, permission:portal.profesor |
| `PUT` | `dashboard/profesor/planes-evaluacion/{plan}/evaluaciones/{item}` | `professor.plans.items.update` | `App\Http\Controllers\EvaluationPlanItemController@update` | web, auth, verified, password.defined, permission:portal.profesor |
| `DELETE` | `dashboard/profesor/planes-evaluacion/{plan}/evaluaciones/{item}` | `professor.plans.items.destroy` | `App\Http\Controllers\EvaluationPlanItemController@destroy` | web, auth, verified, password.defined, permission:portal.profesor |
| `PUT` | `dashboard/profesor/planes-evaluacion/{plan}/notas` | `professor.plans.scores.update` | `App\Http\Controllers\EvaluationPlanScoreController@update` | web, auth, verified, password.defined, permission:portal.profesor |
| `GET` | `definir-contrasena` | `password.define` | `App\Http\Controllers\Auth\PasswordDefinitionController@edit` | web, auth |
| `PUT` | `definir-contrasena` | `password.define.update` | `App\Http\Controllers\Auth\PasswordDefinitionController@update` | web, auth, throttle:6,1 |
| `POST` | `email/verification-notification` | `verification.send` | `Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController@store` | web, auth:web, throttle:6,1 |
| `GET` | `email/verify` | `verification.notice` | `Laravel\Fortify\Http\Controllers\EmailVerificationPromptController@__invoke` | web, auth:web |
| `GET` | `email/verify/{id}/{hash}` | `verification.verify` | `Laravel\Fortify\Http\Controllers\VerifyEmailController@__invoke` | web, auth:web, signed, throttle:6,1 |
| `GET` | `forgot-password` | `password.request` | `Laravel\Fortify\Http\Controllers\PasswordResetLinkController@create` | web, guest:web |
| `POST` | `forgot-password` | `password.email` | `Laravel\Fortify\Http\Controllers\PasswordResetLinkController@store` | web, guest:web |
| `GET` | `login` | `login` | `Laravel\Fortify\Http\Controllers\AuthenticatedSessionController@create` | web, guest:web |
| `POST` | `login` | `login.store` | `Laravel\Fortify\Http\Controllers\AuthenticatedSessionController@store` | web, guest:web, throttle:login |
| `POST` | `logout` | `logout` | `Laravel\Fortify\Http\Controllers\AuthenticatedSessionController@destroy` | web, auth:web |
| `POST` | `newsletter` | `newsletter.store` | `App\Http\Controllers\NewsletterSubscriptionController@store` | web, throttle:6,1 |
| `GET` | `noticias` | `news.index` | `App\Http\Controllers\LandingController@news` | web |
| `GET` | `noticias/{newsPost:slug}` | `news.show` | `App\Http\Controllers\LandingController@showNews` | web |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `nucleos` | `` | `Illuminate\Routing\RedirectController` | web |
| `GET` | `nucleos/{campus:slug}` | `` | `Closure` | web |
| `POST` | `passkeys/confirm` | `passkey.confirm` | `Laravel\Passkeys\Http\Controllers\PasskeyConfirmationController@store` | web, auth:web, throttle:passkeys |
| `GET` | `passkeys/confirm/options` | `passkey.confirm-options` | `Laravel\Passkeys\Http\Controllers\PasskeyConfirmationController@index` | web, auth:web, throttle:passkeys |
| `POST` | `passkeys/login` | `passkey.login` | `Laravel\Passkeys\Http\Controllers\PasskeyLoginController@store` | web, guest:web, throttle:passkeys |
| `GET` | `passkeys/login/options` | `passkey.login-options` | `Laravel\Passkeys\Http\Controllers\PasskeyLoginController@index` | web, guest:web, throttle:passkeys |
| `GET` | `preinscripcion` | `admissions.create` | `App\Http\Controllers\AdmissionController@create` | web |
| `POST` | `preinscripcion` | `admissions.store` | `App\Http\Controllers\AdmissionController@store` | web, throttle:10,1 |
| `GET` | `preinscripcion/estado` | `admissions.lookup` | `App\Http\Controllers\AdmissionLookupController@index` | web |
| `POST` | `preinscripcion/estado` | `admissions.lookup.submit` | `App\Http\Controllers\AdmissionLookupController@lookup` | web, throttle:8,1 |
| `GET` | `preinscripcion/solicitud/{admission:code}` | `admissions.show` | `App\Http\Controllers\AdmissionController@show` | web, signed |
| `POST` | `preinscripcion/solicitud/{admission:code}/documentos` | `admissions.documents.store` | `App\Http\Controllers\AdmissionController@storeDocument` | web, signed, throttle:12,1 |
| `DELETE` | `preinscripcion/solicitud/{admission:code}/documentos/{document}` | `admissions.documents.destroy` | `App\Http\Controllers\AdmissionController@destroyDocument` | web, signed |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `preinscripcion/state` | `admissions.` | `Illuminate\Routing\RedirectController` | web |
| `POST` | `preinscripcion/validar-identidad` | `admissions.identity` | `App\Http\Controllers\AdmissionController@checkIdentity` | web, throttle:20,1 |
| `GET` | `register` | `register` | `Laravel\Fortify\Http\Controllers\RegisteredUserController@create` | web, guest:web |
| `POST` | `register` | `register.store` | `Laravel\Fortify\Http\Controllers\RegisteredUserController@store` | web, guest:web |
| `POST` | `reset-password` | `password.update` | `Laravel\Fortify\Http\Controllers\NewPasswordController@store` | web, guest:web |
| `GET` | `reset-password/{token}` | `password.reset` | `Laravel\Fortify\Http\Controllers\NewPasswordController@create` | web, guest:web |
| `GET` | `sedes` | `campuses.index` | `App\Http\Controllers\LandingController@campusesIndex` | web |
| `GET` | `sedes/{campus:slug}` | `campuses.show` | `App\Http\Controllers\LandingController@campusShow` | web |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `settings` | `` | `Illuminate\Routing\RedirectController` | web, auth, password.defined |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `settings/appearance` | `` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `settings/password` | `` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `settings/profile` | `` | `Illuminate\Routing\RedirectController` | web, auth, password.defined |
| `GET\|POST\|PUT\|PATCH\|DELETE\|OPTIONS\|QUERY` | `settings/security` | `` | `Illuminate\Routing\RedirectController` | web, auth, verified, password.defined |
| `GET` | `storage/{path}` | `storage.local` | `Closure` |  |
| `PUT` | `storage/{path}` | `storage.local.upload` | `Closure` |  |
| `GET` | `two-factor-challenge` | `two-factor.login` | `Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController@create` | web, guest:web |
| `POST` | `two-factor-challenge` | `two-factor.login.store` | `Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController@store` | web, guest:web, throttle:two-factor |
| `GET` | `up` | `` | `Illuminate\Foundation\Http\HealthCheck` |  |
| `GET` | `user/confirm-password` | `password.confirm` | `Laravel\Fortify\Http\Controllers\ConfirmablePasswordController@show` | web, auth:web |
| `POST` | `user/confirm-password` | `password.confirm.store` | `Laravel\Fortify\Http\Controllers\ConfirmablePasswordController@store` | web, auth:web |
| `GET` | `user/confirmed-password-status` | `password.confirmation` | `Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController@show` | web, auth:web |
| `POST` | `user/confirmed-two-factor-authentication` | `two-factor.confirm` | `Laravel\Fortify\Http\Controllers\ConfirmedTwoFactorAuthenticationController@store` | web, auth:web, password.confirm |
| `POST` | `user/passkeys` | `passkey.store` | `Laravel\Passkeys\Http\Controllers\PasskeyRegistrationController@store` | web, auth:web, password.confirm, throttle:passkeys |
| `GET` | `user/passkeys/options` | `passkey.registration-options` | `Laravel\Passkeys\Http\Controllers\PasskeyRegistrationController@index` | web, auth:web, password.confirm, throttle:passkeys |
| `DELETE` | `user/passkeys/{passkey}` | `passkey.destroy` | `Laravel\Passkeys\Http\Controllers\PasskeyRegistrationController@destroy` | web, auth:web, password.confirm |
| `POST` | `user/two-factor-authentication` | `two-factor.enable` | `Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController@store` | web, auth:web, password.confirm |
| `DELETE` | `user/two-factor-authentication` | `two-factor.disable` | `Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController@destroy` | web, auth:web, password.confirm |
| `GET` | `user/two-factor-qr-code` | `two-factor.qr-code` | `Laravel\Fortify\Http\Controllers\TwoFactorQrCodeController@show` | web, auth:web, password.confirm |
| `GET` | `user/two-factor-recovery-codes` | `two-factor.recovery-codes` | `Laravel\Fortify\Http\Controllers\RecoveryCodeController@index` | web, auth:web, password.confirm |
| `POST` | `user/two-factor-recovery-codes` | `two-factor.regenerate-recovery-codes` | `Laravel\Fortify\Http\Controllers\RecoveryCodeController@store` | web, auth:web, password.confirm |
| `GET` | `user/two-factor-secret-key` | `two-factor.secret-key` | `Laravel\Fortify\Http\Controllers\TwoFactorSecretKeyController@show` | web, auth:web, password.confirm |

## 14. Arquitectura de portales: hooks de acceso, navegación y dominio

> Resultado consolidado del plan de auditoría de arquitectura (Fases 1-5, cerrado el
> 16 de diciembre de 2026). Los hooks y configuraciones declarativas sustituyeron al
> filtrado duplicado por layout y a los badges comparados por texto literal.

### 14.1 Regla de oro: filtrado UI vs autorización backend

El filtrado de menús por `useAccess()`/`useNavFilter()` es **solo UI/UX**: ocultar una
entrada del menú no protege nada. Toda autorización real permanece en el backend
(`permission:*` middleware, Gates/Policies, scopes de sede y validación de la ventana de
inscripción en cada ruta). El superadministrador recibe siempre todos los permisos,
tanto en backend como en la prop compartida `permissions`.

### 14.2 Acceso y navegación (Fases 1-2)

- **`resources/js/hooks/use-access.ts`** (`useAccess()`): expone `hasPermission`,
  `hasAnyPermission`, `hasRole`, `hasAnyRole`, `canAccess`, `isSuperAdmin`, `portalRole`
  y `portalRoleLabel` a partir de las props compartidas por `HandleInertiaRequests`
  (`auth.roles`, `auth.permissions`, `auth.portal_role`, `auth.portal_role_label`).
- **`resources/js/hooks/use-nav-filter.ts`** (`useNavFilter(navConfig, access, options)`):
  construye las secciones del `PortalSidebar` filtrando ítems por permisos/roles y reglas
  contextuales (`isItemVisible`), adjunta badges por `badgeKey` estable (nunca por texto
  del menú) y detecta el ítem activo por URL (prefijo más largo) salvo que se pase
  `activeKey` explícito.
- **`resources/js/data/`**: configuraciones declarativas `admin-nav.ts`,
  `professor-nav.ts`, `student-nav.ts` y `account-nav.ts`; cada entrada define `key`,
  `label`, `href` (Wayfinder), `icon`, `permission[]`/`role[]` y `badgeKey`.
- **`resources/js/components/portal/portal-topbar.tsx`** (`PortalTopbar`): cabecera
  compartida por los 4 layouts de portal (administración, docente, estudiante y
  autenticado genérico) con `ThemeToggle`, campana de notificaciones, badges circulares
  de PrimeReact v10 y menú móvil intactos.
- **`resources/js/hooks/use-student-tab.ts`** (`useStudentActiveTab`): deriva la pestaña
  activa del portal estudiantil desde `usePage().url` (prefijo más largo de
  `studentTabHrefs`), por lo que las páginas ya no pasan `activeTab`; el prop queda como
  respaldo opcional para páginas fuera del árbol (p. ej. confirmar contraseña).

### 14.3 Hooks de dominio (Fases 3-4)

| Hook | Dominio | Vistas que lo consumen |
| --- | --- | --- |
| `use-admissions.ts` | Admisiones administrativas (estado, filtros, acciones) | `pages/admin/admissions/{index,show,edit}.tsx` |
| `use-procedures.ts` | Trámites administrativos | `pages/admin/procedures/index.tsx` |
| `use-document-directory.ts` | Directorio documental y papelera | `pages/admin/document-directory/{index,orphans,trash}.tsx` |
| `use-backups.ts` | Respaldos del sistema | `pages/admin/backups/{index,trash}.tsx` |
| `use-review-requests.ts` | Solicitudes de revisión + badges admin | `components/admin/review-notifications.tsx` |
| `use-enrollment-window.ts` | Ventana de inscripción estudiantil (`isOpen`, `isSuspended`, `canEnroll`) | `components/student/Sidebar.tsx`, `components/student/modules/Home.tsx` |
| `use-notifications.ts` | Notificaciones del estudiante (listado, no leídas, marcar) | `components/student/notification-bell.tsx` |
| `use-grades-entry.ts` | Carga de notas docente (planilla por sección y modal de nota final) | `components/professor/{evaluation-grades-table,evaluation-plan-grades-panel}.tsx`, `components/portal/grade-modal.tsx` |

### 14.4 Servicios consolidados en backend (Fases 4-5)

- **`StudentEnrollmentStatusService`**: única fuente de la regla de la ventana de
  inscripción (abierta/cerrada/suspendida, fechas y mensajes), usada por
  `HandleInertiaRequests` (prop `studentEnrollment`),
  `Student\StudentEnrollmentController` y `LandingController`.
- **`AdminBadgeService` / `StudentBadgeService`**: contadores de badges
  (`notifications`, `admissions`, `procedures`, `documents` / estudiante) con caché
  corta de 45 s por usuario/sede (clave de generación global incrementada por `flush()`
  en cada mutación de admisiones, trámites, documentos y notificaciones). Los shapes
  JSON compartidos por Inertia no cambiaron.

### 14.5 Jerarquía multi-rol de `User` (Fase 5)

- `User::roleHierarchy()`: orden institucional `superadmin > admin > decano >
  coordinador_academico > personal_administrativo > profesor > graduado > estudiante`.
- `User::portalRole()`: devuelve el rol activo de mayor jerarquía (estable para
  multi-rol, independiente del orden de asignación en BD).
- `User::portalRoleLabel()`: etiqueta legible; para multi-rol compone
  «Decano · Profesor» en orden jerárquico. Compartida como `auth.portal_role_label`.

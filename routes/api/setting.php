<?php

use App\Http\Controllers\Setting\ExportImportController;
use App\Http\Controllers\Setting\SettingController;
use App\Http\Controllers\Setting\TranslationController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: ROLE MANAGEMENT

// 🔒 view-log
Route::get('log',                           [SettingController::class, 'indexLog'])->middleware('can:view-setting');

// 🔒 view-model-log
Route::get('model-log',                     [SettingController::class, 'indexModelLog'])->middleware('can:view-setting');

// 🔒 view-role-setting
Route::get('role',                          [SettingController::class, 'listRole'])->middleware('can:view-role-setting');

// 🔒 view-role-setting
Route::get('role/permission',               [SettingController::class, 'getRoleWithPermission'])->middleware('can:view-role-setting');

// 🔒 view-role-setting
Route::get('role/{role}',                   [SettingController::class, 'getRoleById'])->middleware('can:view-role-setting');

// 🔒 create-role-setting
Route::post('role',                         [SettingController::class, 'createRole'])->middleware('can:create-role-setting');

// 🔒 toggle-role-setting
Route::put('role/{role}/toggle-status',     [SettingController::class, 'toggleRole'])->middleware('can:toggle-role-setting');

// 🔒 update-role-setting
Route::put('role/{role}',                   [SettingController::class, 'updateRole'])->middleware('can:update-role-setting');

// 🔒 delete-role-setting
Route::delete('role/{role}',                [SettingController::class, 'deleteRole'])->middleware('can:delete-role-setting');

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: PERMISSION MANAGEMENT

// 🔒 view-permission-setting
Route::get('permission',                    [SettingController::class, 'listPermission'])->middleware('can:view-permission-setting');

// 🔒 toggle-permission-setting
Route::put('permission/{permission}',       [SettingController::class, 'togglePermission'])->middleware('can:toggle-permission-setting');

// 🔒 toggle-permission-setting
Route::delete('permission/{permission}',    [SettingController::class, 'deletePermission'])->middleware('can:delete-permission-setting'); // not

// 🔒 create-permission-setting
Route::post('permission/{module}/create',   [SettingController::class, 'createPermission'])->middleware('can:create-permission-setting');
// 🔒 export-permission-setting
Route::get('permission/export',             [SettingController::class, 'export'])->middleware('can:export-permission-setting');

// 🔒 import-permission-setting
Route::post('permission/import',            [SettingController::class, 'import'])->middleware('can:import-permission-setting');

// 🔒 import-permission-setting

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: MODULE MANAGEMENT

// 🔒 view-module-setting
Route::get('module',                        [SettingController::class, 'listModule'])->middleware('can:view-module-setting');

// 🔒 create-module-setting
Route::post('module',                       [SettingController::class, 'createModule'])->middleware('can:create-module-setting');

// 🔒 toggle-module-setting
Route::put('module/{module}',               [SettingController::class, 'toggleModule'])->middleware('can:toggle-module-setting');

// 🔒 toggle-module-setting
Route::delete('module/{module}',            [SettingController::class, 'deleteModule'])->middleware('can:delete-module-setting'); // not

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: SETUP INTEGRATION
Route::get('integration/',                             [SettingController::class, 'indexIntegration'])->middleware('can:view-setting');
Route::post('integration/',                            [SettingController::class, 'createIntegration'])->middleware('can:view-setting');
Route::put('integration/{integration}',                [SettingController::class, 'updateIntegration'])->middleware('can:view-setting');
Route::patch('integration/{integration}/regenerate',   [SettingController::class, 'regenerateIntegrationKey'])->middleware('can:view-setting');
Route::delete('integration/{integration}',             [SettingController::class, 'deleteIntegration'])->middleware('can:view-setting');

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: SETUP
Route::get('setup',                         [SettingController::class, 'setup']);


//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: TRANSLATE MANAGEMENT
Route::get('language',                                      [TranslationController::class, 'listLanguage'])->middleware('can:view-setting');
Route::post('language',                                     [TranslationController::class, 'createLanguage'])->middleware('can:view-setting');
// POST: the update carries a flag image (multipart), which PHP only parses on POST.
Route::post('language/{language}',                          [TranslationController::class, 'updateLanguage'])->middleware('can:view-setting');
Route::patch('language/{language}/toggle',                  [TranslationController::class, 'toggleLanguage'])->middleware('can:view-setting');
Route::delete('language/{language}',                        [TranslationController::class, 'deleteLanguage'])->middleware('can:view-setting');
Route::get('language/{language}/translation',               [TranslationController::class, 'listTranslation'])->middleware('can:view-setting');
Route::post('language/{language}/translation',              [TranslationController::class, 'upsertTranslation'])->middleware('can:view-setting');
Route::delete('translation/{translation}',                  [TranslationController::class, 'deleteTranslation'])->middleware('can:view-setting');
Route::post('translation/global',                           [TranslationController::class, 'upsertGlobalTranslation'])->middleware('can:view-setting');
Route::get('translation/export',                            [TranslationController::class, 'exportTranslations'])->middleware('can:view-setting');
Route::post('translation/import',                           [TranslationController::class, 'importTranslations'])->middleware('can:view-setting');
Route::post('translation/import-json/validate',             [TranslationController::class, 'validateJsonImport'])->middleware('can:view-setting');
Route::post('translation/import-json',                      [TranslationController::class, 'importJson'])->middleware('can:view-setting');
//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: EXPORT CONFIG SETTING (Admin CRUD)

// 🔒 Specific routes FIRST (before wildcard)
Route::get('export-config/available-tables',              [ExportImportController::class, 'availableTables']) ->middleware('can:view-setting');
Route::get('export-config/table-columns',                 [ExportImportController::class, 'tableColumns'])    ->middleware('can:view-setting');

// 🔒 Collection routes
Route::get('export-config',                               [ExportImportController::class, 'index'])           ->middleware('can:view-setting');
Route::post('export-config',                              [ExportImportController::class, 'store'])           ->middleware('can:create-role-setting');

// 🔒 Wildcard routes LAST
Route::get('export-config/{exportConfigSetting}',         [ExportImportController::class, 'show'])            ->middleware('can:view-setting');
Route::put('export-config/{exportConfigSetting}',         [ExportImportController::class, 'update'])          ->middleware('can:update-role-setting');
Route::patch('export-config/{exportConfigSetting}/toggle',[ExportImportController::class, 'toggle'])          ->middleware('can:toggle-role-setting');
Route::delete('export-config/{exportConfigSetting}',      [ExportImportController::class, 'destroy'])         ->middleware('can:delete-role-setting');

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: EXPORT & IMPORT (User)

Route::get('export-import/list',                          [ExportImportController::class, 'listExportable'])  ->middleware('can:view-setting');
Route::post('export-import/export',                       [ExportImportController::class, 'export'])          ->middleware('can:export-permission-setting');
Route::post('export-import/import',                       [ExportImportController::class, 'import'])          ->middleware('can:import-permission-setting');
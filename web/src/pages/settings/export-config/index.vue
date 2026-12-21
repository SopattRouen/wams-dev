<template>
  <ConfirmDialog ref="dialogRef" />
  <div>
    <!-- ─── Create / Edit Dialog ──────────────────────────────────────────── -->
    <VDialog v-model="dialog.open" max-width="720" scrollable>
      <VCard>
        <div class="flex items-center justify-between px-6 py-4">
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-lg flex items-center justify-center"
              :class="dialog.isEdit ? 'bg-light-primary' : 'bg-light-success'"
            >
              <VIcon
                :icon="dialog.isEdit ? 'mdi-pencil-outline' : 'mdi-plus'"
                :color="dialog.isEdit ? 'primary' : 'success'"
                size="20"
              />
            </div>
            <div>
              <div class="text-md font-semibold">
                {{
                  dialog.isEdit
                    ? t.t("pages.settings_export_config.edit_config", "Edit Config")
                    : t.t("pages.settings_export_config.new_config", "New Config")
                }}
              </div>
              <div class="text-xs text-medium-emphasis">
                {{
                  dialog.isEdit
                    ? t.t("pages.settings_export_config.update_export_config_desc", "Update export config")
                    : t.t("pages.settings_export_config.define_new_export_desc", "Define a new table export")
                }}
              </div>
            </div>
          </div>
          <VBtn
            icon="mdi-close"
            variant="text"
            size="small"
            @click="dialog.open = false"
          />
        </div>
        <VDivider />

        <VCardText class="pa-4" style="max-height: 65vh; overflow-y: auto">
          <VRow dense>
            <!-- Name -->
            <VCol cols="6">
              <VTextField
                v-model="form.name"
                :label="`${t.t('common.name', 'Name')} *`"
                :placeholder="t.t('pages.settings_export_config.name_placeholder', 'e.g. Hospital')"
                variant="outlined"
                hide-details="auto"
                :error-messages="errors.name"
              />
            </VCol>

            <!-- Table name -->
            <VCol cols="6">
              <VAutocomplete
                v-model="form.table_name"
                :items="dbTables"
                :label="`${t.t('pages.settings_export_config.table_name_label', 'Table Name')} *`"
                :placeholder="t.t('pages.settings_export_config.table_name_placeholder', 'Select database table')"
                variant="outlined"
                hide-details="auto"
                :error-messages="errors.table_name"
                :loading="tablesLoading"
                :readonly="dialog.isEdit"
                @update:model-value="onTableChange"
              />
            </VCol>

            <!-- Field picker -->
            <VCol cols="12">
              <div class="field-box rounded-lg pa-3 mt-1">
                <div class="d-flex align-center justify-space-between mb-3">
                  <span
                    class="text-caption font-weight-semibold text-medium-emphasis text-uppercase"
                    style="letter-spacing: 0.05em"
                  >
                    {{ t.t('pages.settings_export_config.table_fields', 'Table Fields') }}
                  </span>
                  <div class="d-flex gap-1">
                    <VBtn
                      size="x-small"
                      variant="text"
                      color="primary"
                      :disabled="!allColumns.length"
                      @click="form.table_fields = [...allColumns]"
                    >
                      {{ t.t('common.all', 'All') }}
                    </VBtn>
                    <VBtn
                      size="x-small"
                      variant="text"
                      color="secondary"
                      @click="form.table_fields = []"
                    >
                      {{ t.t('pages.settings_export_config.none', 'None') }}
                    </VBtn>
                  </div>
                </div>

                <div v-if="colsLoading" class="d-flex justify-center pa-3">
                  <VProgressCircular indeterminate color="primary" size="20" />
                </div>
                <div
                  v-else-if="!form.table_name"
                  class="text-medium-emphasis text-sm text-center pa-2"
                >
                  {{ t.t('pages.settings_export_config.select_table_hint', 'Select a table to see its columns.') }}
                </div>
                <div
                  v-else-if="!allColumns.length"
                  class="text-medium-emphasis text-sm text-center pa-2"
                >
                  {{ t.t('pages.settings_export_config.no_columns_found', 'No columns found.') }}
                </div>
                <div v-else class="d-flex flex-wrap gap-1">
                  <VChip
                    v-for="col in allColumns"
                    :key="col"
                    size="small"
                    class="cursor-pointer"
                    :variant="
                      form.table_fields.includes(col) ? 'flat' : 'tonal'
                    "
                    :color="chipColor(col, form.table_fields.includes(col))"
                    @click="toggleCol(col)"
                  >
                    {{ col }}
                  </VChip>
                </div>

                <p
                  class="text-caption text-medium-emphasis mt-3 mb-0"
                  v-html="t.t('pages.settings_export_config.leave_unselected_hint', 'Leave all unselected to export <strong>every non-audit column</strong> automatically.')"
                ></p>
              </div>
            </VCol>

            <!-- Active switch -->
            <VCol cols="12" class="pt-1">
              <VSwitch
                v-model="form.is_active"
                :label="t.t('common.active', 'Active')"
                color="primary"
                density="compact"
                hide-details
                inset
              />
            </VCol>
          </VRow>
        </VCardText>

        <VDivider />
        <div class="d-flex justify-end gap-3 px-6 py-4">
          <VBtn color="secondary" variant="tonal" @click="dialog.open = false"
            >{{ t.t('common.cancel', 'Cancel') }}</VBtn
          >
          <VBtn color="primary" variant="tonal" :loading="saving" @click="save">
            {{ dialog.isEdit ? t.t('pages.settings_export_config.save_changes', 'Save Changes') : t.t('common.create', 'Create') }}
          </VBtn>
        </div>
      </VCard>
    </VDialog>

    <!-- ─── Delete Confirm Dialog ─────────────────────────────────────────── -->
    <VDialog v-model="deleteDialog.open" max-width="400">
      <VCard>
        <div class="flex items-center justify-between px-6 py-4">
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-lg bg-light-error flex items-center justify-center"
            >
              <VIcon icon="mdi-trash-can-outline" color="error" size="20" />
            </div>
            <div>
              <div class="text-md font-semibold">{{ t.t('pages.settings_export_config.delete_config_title', 'Delete Config') }}</div>
              <div class="text-xs text-medium-emphasis">
                {{ deleteDialog.cfg?.name }}
              </div>
            </div>
          </div>
          <VBtn
            icon="mdi-close"
            variant="text"
            size="small"
            @click="deleteDialog.open = false"
          />
        </div>
        <VDivider />
        <VCardText class="pa-6">
          <p class="text-sm text-medium-emphasis mb-0">
            {{ t.t('pages.settings_export_config.delete_confirm_prefix', 'Are you sure you want to delete') }}
            <strong>"{{ deleteDialog.cfg?.name }}"</strong>{{ t.t('pages.settings_export_config.delete_confirm_suffix', '? This does not affect the actual database table.') }}
          </p>
        </VCardText>
        <VDivider />
        <div class="d-flex justify-end gap-3 px-6 py-4">
          <VBtn
            color="secondary"
            variant="tonal"
            @click="deleteDialog.open = false"
            >{{ t.t('common.cancel', 'Cancel') }}</VBtn
          >
          <VBtn color="error" :loading="deleting" @click="doDelete"
            >{{ t.t('common.delete', 'Delete') }}</VBtn
          >
        </div>
      </VCard>
    </VDialog>

    <!-- ─── Export Dialog ─────────────────────────────────────────────────── -->
    <VDialog v-model="exportDialog.open" max-width="680" scrollable>
      <VCard>
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4">
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-lg bg-light-info flex items-center justify-center"
            >
              <VIcon icon="mdi-database-export-outline" color="info" size="20" />
            </div>
            <div>
              <div class="text-md font-semibold">{{ t.t('pages.settings_export_config.export_data_title', 'Export Data') }}</div>
              <div class="text-xs text-medium-emphasis">
                {{ t.t('pages.settings_export_config.export_data_desc', 'Select tables to download as JSON') }}
              </div>
            </div>
          </div>
          <VBtn
            icon="mdi-close"
            variant="text"
            size="small"
            @click="exportDialog.open = false"
          />
        </div>
        <VDivider />

        <VCardText class="pa-5" style="max-height: 65vh; overflow-y: auto">
          <!-- Select all / Clear -->
          <div class="d-flex align-center justify-space-between mb-4">
            <span
              class="text-uppercase text-medium-emphasis"
              style="font-size: 11px; letter-spacing: 0.06em; font-weight: 500"
            >
              {{ t.t('pages.settings_export_config.select_tables', 'Select Tables') }}
            </span>
            <div class="d-flex align-center gap-3">
              <button
                class="text-btn-link"
                @click="exportSelectedIds = exportableList.map((i) => i.id)"
              >
                {{ t.t('pages.settings_export_config.select_all', 'Select all') }}
              </button>
              <span style="color: rgba(var(--v-border-color), 0.4)">·</span>
              <button
                class="text-btn-link text-btn-link--dim"
                @click="exportSelectedIds = []"
              >
                {{ t.t('common.clear', 'Clear') }}
              </button>
            </div>
          </div>

          <!-- Loading -->
          <div v-if="exportListLoading" class="d-flex justify-center pa-8">
            <VProgressCircular indeterminate color="primary" size="24" />
          </div>

          <!-- Empty -->
          <div
            v-else-if="!exportableList.length"
            class="text-center pa-8"
            style="color: rgba(var(--v-theme-on-surface), 0.4)"
          >
            <VIcon
              icon="mdi-table-off"
              size="32"
              class="mb-3 d-block mx-auto"
            />
            <p style="font-size: 13px; margin: 0">
              {{ t.t('pages.settings_export_config.no_active_configs', 'No active configs found. Add some in this page first.') }}
            </p>
          </div>

          <!-- Table grid -->
          <div
            v-else
            style="
              display: grid;
              grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
              gap: 8px;
            "
          >
            <div
              v-for="item in exportableList"
              :key="item.id"
              class="table-chip"
              :class="{ 'table-chip--on': exportSelectedIds.includes(item.id) }"
              @click="toggleExportItem(item.id)"
            >
              <div class="d-flex align-center justify-space-between mb-1">
                <span style="font-size: 12px; font-weight: 500">{{
                  item.name
                }}</span>
                <span
                  style="
                    font-size: 11px;
                    color: rgba(var(--v-theme-on-surface), 0.4);
                  "
                >
                  {{ item.count?.toLocaleString() ?? 0 }}
                </span>
              </div>
              <div
                style="
                  font-size: 11px;
                  color: rgba(var(--v-theme-on-surface), 0.4);
                  font-family: monospace;
                "
              >
                {{ item.table_name }}
              </div>
            </div>
          </div>

          <!-- Summary -->
          <div
            v-if="exportSelectedIds.length"
            class="mt-4 rounded-lg pa-4"
            style="
              border: 0.5px solid rgba(var(--v-border-color), 0.2);
            "
          >
            <p
              class="text-uppercase text-medium-emphasis mb-3"
              style="font-size: 11px; letter-spacing: 0.06em; font-weight: 500"
            >
              {{ t.t('pages.settings_export_config.summary', 'Summary') }}
            </p>
            <div
              v-for="item in exportSelectedItems"
              :key="item.id"
              class="d-flex align-center justify-space-between py-2"
              style="
                border-bottom: 0.5px solid rgba(var(--v-border-color), 0.12);
              "
            >
              <div class="d-flex align-center gap-2 overflow-hidden">
                <VIcon icon="mdi-table" size="13" color="secondary" />
                <span class="text-truncate" style="font-size: 12px">{{
                  item.name
                }}</span>
              </div>
              <span
                style="
                  font-size: 12px;
                  color: rgba(var(--v-theme-on-surface), 0.5);
                  flex-shrink: 0;
                  margin-left: 4px;
                "
                >{{ item.count?.toLocaleString() }}</span
              >
            </div>
            <div
              class="d-flex justify-space-between pt-3 mt-1"
              style="
                border-top: 0.5px solid rgba(var(--v-border-color), 0.2);
                font-size: 12px;
              "
            >
              <span class="text-medium-emphasis">
                {{ exportSelectedIds.length }} {{ t.t('pages.settings_export_config.tables_unit', 'table(s)') }} ·
                {{ exportTotalRecords.toLocaleString() }} {{ t.t('pages.settings_export_config.records_unit', 'records') }}
              </span>
            </div>
          </div>

          <p
            class="text-medium-emphasis mt-3 mb-0"
            style="font-size: 11px; line-height: 1.6"
          >
            {{ t.t('pages.settings_export_config.skipped_note', 'Existing records with matching keys are skipped on import.') }}
          </p>
        </VCardText>

        <VDivider />
        <div class="d-flex justify-end gap-3 px-6 py-4">
          <VBtn
            color="secondary"
            variant="tonal"
            @click="exportDialog.open = false"
            >{{ t.t('common.cancel', 'Cancel') }}</VBtn
          >
          <VBtn
            color="info"
            :disabled="!exportSelectedIds.length"
            :loading="exporting"
            prepend-icon="mdi-download-outline"
            @click="doExport"
          >
            {{ t.t('pages.settings_export_config.download_json', 'Download JSON') }}
          </VBtn>
        </div>
      </VCard>
    </VDialog>

    <!-- ─── Import Dialog ─────────────────────────────────────────────────── -->
    <VDialog v-model="importDialog.open" max-width="520" scrollable>
      <VCard>
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4">
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-lg bg-light-warning flex items-center justify-center"
            >
              <VIcon icon="mdi-database-import-outline" color="warning" size="20" />
            </div>
            <div>
              <div class="text-md font-semibold">{{ t.t('pages.settings_export_config.import_data_title', 'Import Data') }}</div>
              <div class="text-xs text-medium-emphasis">
                {{ t.t('pages.settings_export_config.import_data_desc', 'Upload a JSON file exported from this system') }}
              </div>
            </div>
          </div>
          <VBtn
            icon="mdi-close"
            variant="text"
            size="small"
            @click="closeImportDialog"
          />
        </div>
        <VDivider />

        <VCardText class="pa-5" style="max-height: 70vh; overflow-y: auto">
          <!-- Drop zone -->
          <div
            class="drop-zone"
            :class="{ 'drop-zone--over': isDragging }"
            @dragover.prevent="isDragging = true"
            @dragleave="isDragging = false"
            @drop.prevent="onDrop"
            @click="$refs.fileInput.click()"
          >
            <input
              ref="fileInput"
              type="file"
              accept=".json"
              class="d-none"
              @change="onFileSelect"
            />

            <template v-if="!importFile">
              <VIcon
                icon="mdi-cloud-upload-outline"
                size="28"
                color="secondary"
                class="mb-3 d-block mx-auto"
              />
              <p
                style="
                  font-size: 13px;
                  font-weight: 500;
                  margin: 0 0 4px;
                  color: rgba(var(--v-theme-on-surface), 0.6);
                "
              >
                {{ t.t('pages.settings_export_config.drop_json_here', 'Drop a JSON file here') }}
              </p>
              <p
                class="text-medium-emphasis"
                style="font-size: 12px; margin: 0"
              >
                {{ t.t('pages.settings_export_config.click_to_browse', 'or click to browse') }}
              </p>
            </template>

            <template v-else>
              <VIcon
                icon="mdi-code-json"
                size="28"
                color="primary"
                class="mb-3 d-block mx-auto"
              />
              <p style="font-size: 13px; font-weight: 500; margin: 0 0 2px">
                {{ importFile.name }}
              </p>
              <p
                class="text-medium-emphasis"
                style="font-size: 12px; margin: 0 0 10px"
              >
                {{ fileSize }}
              </p>
              <VBtn
                size="x-small"
                variant="text"
                color="error"
                @click.stop="clearFile"
              >
                {{ t.t('pages.settings_export_config.remove', 'Remove') }}
              </VBtn>
            </template>
          </div>

          <!-- File meta preview -->
          <div
            v-if="importMeta"
            class="mt-3 rounded-lg pa-4"
            style="
              background: rgba(var(--v-theme-surface-variant), 0.2);
              border: 0.5px solid rgba(var(--v-border-color), 0.2);
            "
          >
            <div class="d-flex gap-6 mb-3">
              <div>
                <p class="text-medium-emphasis mb-1" style="font-size: 11px">
                  {{ t.t('pages.settings_export_config.exported_at', 'Exported at') }}
                </p>
                <p style="font-size: 13px; font-weight: 500; margin: 0">
                  {{ importMeta.exported_at ?? "—" }}
                </p>
              </div>
              <div>
                <p class="text-medium-emphasis mb-1" style="font-size: 11px">
                  {{ t.t('pages.settings_export_config.tables_label', 'Tables') }}
                </p>
                <p style="font-size: 13px; font-weight: 500; margin: 0">
                  {{ importMeta.tableCount }}
                </p>
              </div>
              <div>
                <p class="text-medium-emphasis mb-1" style="font-size: 11px">
                  {{ t.t('pages.settings_export_config.total_rows', 'Total rows') }}
                </p>
                <p style="font-size: 13px; font-weight: 500; margin: 0">
                  {{ importMeta.totalRows?.toLocaleString() }}
                </p>
              </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 6px">
              <span
                v-for="t in importMeta.tables"
                :key="t"
                class="text-medium-emphasis"
                style="
                  font-size: 11px;
                  padding: 3px 8px;
                  border-radius: 20px;
                  background: rgba(var(--v-theme-surface-variant), 0.4);
                  border: 0.5px solid rgba(var(--v-border-color), 0.2);
                  font-family: monospace;
                "
              >
                {{ t }}
              </span>
            </div>
          </div>

          <!-- Warning -->
          <div
            class="d-flex align-start gap-3 mt-3 pa-3 rounded-lg"
            style="
              background: rgba(var(--v-theme-warning), 0.07);
              border: 0.5px solid rgba(var(--v-theme-warning), 0.25);
            "
          >
            <VIcon
              icon="mdi-alert-outline"
              color="warning"
              size="15"
              style="flex-shrink: 0; margin-top: 1px"
            />
            <p
              style="
                font-size: 12px;
                color: rgba(var(--v-theme-warning), 1);
                margin: 0;
                line-height: 1.6;
              "
              v-html="t.t('pages.settings_export_config.import_warning', 'Records whose key already exists are <strong>skipped</strong>. Nothing is overwritten.')"
            ></p>
          </div>

          <!-- Result table -->
          <VCard v-if="importResult" class="mt-4">
            <VCardText class="pa-4">
              <div class="d-flex align-center gap-2 mb-4">
                <VIcon icon="mdi-check-circle-outline" color="success" size="16" />
                <span style="font-size: 13px; font-weight: 500"
                  >{{ t.t('pages.settings_export_config.import_complete', 'Import complete') }}</span
                >
                <span
                  class="text-medium-emphasis ms-auto"
                  style="font-size: 12px"
                >
                  {{ totalInserted }} {{ t.t('pages.settings_export_config.inserted_unit', 'inserted') }} · {{ totalSkipped }} {{ t.t('pages.settings_export_config.skipped_unit', 'skipped') }}
                </span>
              </div>

              <table
                style="
                  width: 100%;
                  border-collapse: collapse;
                  font-size: 12px;
                  table-layout: fixed;
                "
              >
                <thead>
                  <tr>
                    <th
                      style="
                        text-align: left;
                        padding: 6px 8px;
                        font-weight: 500;
                        color: rgba(var(--v-theme-on-surface), 0.4);
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.2);
                        width: 50%;
                      "
                    >
                      {{ t.t('pages.settings_export_config.table_col', 'Table') }}
                    </th>
                    <th
                      style="
                        text-align: center;
                        padding: 6px 8px;
                        font-weight: 500;
                        color: rgb(var(--v-theme-success));
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.2);
                      "
                    >
                      {{ t.t('pages.settings_export_config.inserted_col', 'Inserted') }}
                    </th>
                    <th
                      style="
                        text-align: center;
                        padding: 6px 8px;
                        font-weight: 500;
                        color: rgba(var(--v-theme-on-surface), 0.4);
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.2);
                      "
                    >
                      {{ t.t('pages.settings_export_config.skipped_col', 'Skipped') }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, table) in importResult" :key="table">
                    <td
                      style="
                        padding: 8px;
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.1);
                      "
                    >
                      {{ row.name || table }}
                    </td>
                    <td
                      style="
                        padding: 8px;
                        text-align: center;
                        font-weight: 500;
                        color: rgb(var(--v-theme-success));
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.1);
                      "
                    >
                      {{ row.inserted }}
                    </td>
                    <td
                      style="
                        padding: 8px;
                        text-align: center;
                        color: rgba(var(--v-theme-on-surface), 0.4);
                        border-bottom: 0.5px solid
                          rgba(var(--v-border-color), 0.1);
                      "
                    >
                      {{ row.skipped }}
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td style="padding: 8px; font-weight: 500">{{ t.t('pages.settings_export_config.total', 'Total') }}</td>
                    <td
                      style="
                        padding: 8px;
                        text-align: center;
                        font-weight: 500;
                        color: rgb(var(--v-theme-success));
                      "
                    >
                      {{ totalInserted }}
                    </td>
                    <td
                      style="
                        padding: 8px;
                        text-align: center;
                        color: rgba(var(--v-theme-on-surface), 0.4);
                      "
                    >
                      {{ totalSkipped }}
                    </td>
                  </tr>
                </tfoot>
              </table>
            </VCardText>
          </VCard>
        </VCardText>

        <VDivider />
        <div class="d-flex justify-end gap-3 px-6 py-4">
          <VBtn
            color="secondary"
            variant="tonal"
            @click="closeImportDialog"
            >{{ t.t('common.cancel', 'Cancel') }}</VBtn
          >
          <VBtn
            color="warning"
            :disabled="!importFile"
            :loading="importing"
            prepend-icon="mdi-database-import-outline"
            @click="doImport"
          >
            {{ t.t('pages.settings_export_config.start_import', 'Start Import') }}
          </VBtn>
        </div>
      </VCard>
    </VDialog>

    <!-- ─── Main Table Card ───────────────────────────────────────────────── -->
    <VCard>
      <VCardText>
        <VRow dense class="list-toolbar">
          <VCol cols="12" sm="6" md="3">
            <VTextField
              v-model="searchQuery"
              :label="t.t('common.search', 'Search')"
              prepend-inner-icon="mdi-magnify"
              clearable
              clear-icon="mdi-close"
              variant="outlined"
            />
          </VCol>
          <VCol cols="12" md="auto">
            <div class="d-flex align-center gap-2 justify-end toolbar-actions">
              <VBtn v-tooltip="t.t('common.clear_filters', 'Clear filters')" icon rounded="sm" variant="tonal" color="secondary" :disabled="!searchQuery" @click="searchQuery = ''">
                <VIcon icon="mdi-filter-off-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.refresh', 'Refresh')" icon rounded="sm" variant="tonal" color="primary" :loading="loading" @click="fetchConfigs">
                <VIcon icon="mdi-refresh" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.export', 'Export')" icon rounded="sm" variant="tonal" color="info" @click="handleExport">
                <VIcon icon="mdi-database-export-outline" />
              </VBtn>
              <VBtn v-tooltip="t.t('common.import', 'Import')" icon rounded="sm" variant="tonal" color="warning" @click="handleImport">
                <VIcon icon="mdi-database-import-outline" />
              </VBtn>
              <ListViewToggle v-model="listView" />
              <VBtn v-tooltip="t.t('pages.settings_export_config.add', 'Add')" icon rounded="sm" @click="openCreate">
                <VIcon icon="mdi-plus" />
              </VBtn>
            </div>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <!-- ─── Table ────────────────────────────────────────────────────────── -->
      <ListTable
        client
        :grid="listView === 'grid'"
        :headers="headers"
        :items="filteredConfigs"
        :loading="loading"
        fixed-header
        :items-per-page="-1"
      >
        <!-- Index -->
        <template #item.index="{ index }">
          <span class="text-medium-emphasis text-xs">{{ index + 1 }}</span>
        </template>

        <!-- Name -->
        <template #item.name="{ item }">
          <span class="font-semibold text-sm">{{ item.name }}</span>
        </template>

        <!-- Table name -->
        <template #item.table_name="{ item }">
          <code
            style="
              font-size: 11px;
              background: rgba(var(--v-theme-primary), 0.08);
              padding: 2px 6px;
              border-radius: 4px;
            "
            >{{ item.table_name }}</code
          >
        </template>

        <!-- Fields -->
        <template #item.table_fields="{ item }">
          <VChip
            size="x-small"
            :color="item.table_fields?.length ? 'info' : 'secondary'"
            variant="tonal"
          >
            {{
              item.table_fields?.length
                ? item.table_fields.length + " " + t.t('pages.settings_export_config.cols_suffix', 'cols')
                : t.t('pages.settings_export_config.fields_all', 'all')
            }}
          </VChip>
        </template>

        <!-- Records -->
        <template #item.count="{ item }">
          <span class="font-bold text-primary">
            {{ item.count?.toLocaleString() ?? "—" }}
          </span>
        </template>

        <!-- Status -->
        <template #item.is_active="{ item }">
          <VChip
            size="x-small"
            variant="tonal"
            :color="item.is_active ? 'success' : 'secondary'"
            class="cursor-pointer"
            @click="toggle(item)"
          >
            {{ item.is_active ? t.t('common.active', 'Active') : t.t('common.inactive', 'Inactive') }}
          </VChip>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <div class="flex items-center gap-1">
            <VBtn
              rounded="sm"
              icon="mdi-pencil-outline"
              variant="tonal"
              color="primary"
              size="small"
              @click="openEdit(item)"
            />
            <VBtn
              rounded="sm"
              icon="mdi-trash-can-outline"
              variant="tonal"
              color="error"
              size="small"
              @click="confirmDelete(item)"
            />
          </div>
        </template>
      </ListTable>
    </VCard>
  </div>
</template>

<script setup>
import { useListView } from "@/composables/useListView";
import { ref, computed, onMounted } from "vue";
import axiosInstance from "@/utils/axiosInstance";
import useSnackbar from "@/composables/useSnackbar";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import { useTranslateStore } from "@/stores/translate";

const { trigger } = useSnackbar();
const dialogRef = ref();
const t = useTranslateStore();
const listView = useListView();

// ─── Table headers ────────────────────────────────────────────────────────────
const headers = computed(() => [
  { title: "#", key: "index", sortable: false, width: 48 },
  { title: t.t("common.name", "Name"), key: "name", sortable: true, minWidth: 180 },
  {
    title: t.t("pages.settings_export_config.table_col", "Table"),
    key: "table_name",
    sortable: true,
    minWidth: 180,
  },
  {
    title: t.t("pages.settings_export_config.fields_col", "Fields"),
    key: "table_fields",
    sortable: false,
    minWidth: 100,
  },
  {
    title: t.t("pages.settings_export_config.records_col", "Records"),
    key: "count",
    sortable: false,
    minWidth: 100,
  },
  {
    title: t.t("common.status", "Status"),
    key: "is_active",
    sortable: false,
    minWidth: 100,
  },
  {
    title: "",
    key: "actions",
    sortable: false,
    minWidth: 100,
  },
]);

// ─── State ────────────────────────────────────────────────────────────────────
const loading = ref(false);
const configs = ref([]);
const searchQuery = ref("");

const filteredConfigs = computed(() => {
  if (!searchQuery.value) return configs.value;
  const q = searchQuery.value.toLowerCase();
  return configs.value.filter(
    (c) =>
      c.name.toLowerCase().includes(q) ||
      c.table_name.toLowerCase().includes(q)
  );
});

const fetchConfigs = async () => {
  loading.value = true;
  try {
    const res = await axiosInstance.get("/setting/export-config");
    configs.value = res.data.data;
  } finally {
    loading.value = false;
  }
};

onMounted(fetchConfigs);

// ─── DB tables + columns ──────────────────────────────────────────────────────
const dbTables = ref([]);
const tablesLoading = ref(false);
const allColumns = ref([]);
const colsLoading = ref(false);

const AUDIT_COLS = [
  "created_by",
  "updated_by",
  "deleted_by",
  "deleted_at",
  "created_at",
  "updated_at",
];

const fetchTables = async () => {
  tablesLoading.value = true;
  try {
    const res = await axiosInstance.get(
      "/setting/export-config/available-tables"
    );
    dbTables.value = res.data.data;
  } finally {
    tablesLoading.value = false;
  }
};

const onTableChange = async (table) => {
  allColumns.value = [];
  form.value.table_fields = [];
  if (!table) return;
  colsLoading.value = true;
  try {
    const res = await axiosInstance.get(
      "/setting/export-config/table-columns",
      { params: { table } }
    );
    allColumns.value = res.data.data;
  } finally {
    colsLoading.value = false;
  }
};

const chipColor = (col, selected) => {
  if (!selected) return "secondary";
  if (col === "id") return "warning";
  if (AUDIT_COLS.includes(col)) return "error";
  return "primary";
};

const toggleCol = (col) => {
  const i = form.value.table_fields.indexOf(col);
  if (i > -1) form.value.table_fields.splice(i, 1);
  else form.value.table_fields.push(col);
};

// ─── Form ─────────────────────────────────────────────────────────────────────
const blankForm = () => ({
  name: "",
  table_name: "",
  table_fields: [],
  is_active: true,
});
const form = ref(blankForm());
const errors = ref({});
const saving = ref(false);
const dialog = ref({ open: false, isEdit: false, id: null });

const openCreate = async () => {
  form.value = blankForm();
  allColumns.value = [];
  errors.value = {};
  dialog.value = { open: true, isEdit: false, id: null };
  await fetchTables();
};

const openEdit = async (cfg) => {
  await fetchTables();
  form.value = {
    name: cfg.name,
    table_name: cfg.table_name,
    table_fields: [...(cfg.table_fields ?? [])],
    is_active: cfg.is_active,
  };
  errors.value = {};
  dialog.value = { open: true, isEdit: true, id: cfg.id };
  colsLoading.value = true;
  try {
    const res = await axiosInstance.get(
      "/setting/export-config/table-columns",
      { params: { table: cfg.table_name } }
    );
    allColumns.value = res.data.data;
  } finally {
    colsLoading.value = false;
  }
};

const save = async () => {
  saving.value = true;
  errors.value = {};
  try {
    if (dialog.value.isEdit) {
      const res = await axiosInstance.put(
        `/setting/export-config/${dialog.value.id}`,
        form.value
      );
      const idx = configs.value.findIndex((c) => c.id === dialog.value.id);
      if (idx > -1) configs.value[idx] = res.data.data;
      trigger(t.t("pages.settings_export_config.updated_successfully", "Updated successfully"), "success");
    } else {
      const res = await axiosInstance.post(
        "/setting/export-config",
        form.value
      );
      configs.value.push(res.data.data);
      trigger(t.t("pages.settings_export_config.created_successfully", "Created successfully"), "success");
    }
    dialog.value.open = false;
  } catch (e) {
    errors.value = e?.response?.data?.errors ?? {};
    trigger(e?.response?.data?.message ?? t.t("pages.settings_export_config.save_failed", "Save failed"), "error");
  } finally {
    saving.value = false;
  }
};

// ─── Toggle ───────────────────────────────────────────────────────────────────
const toggle = async (cfg) => {
  try {
    const res = await axiosInstance.patch(
      `/setting/export-config/${cfg.id}/toggle`
    );
    const idx = configs.value.findIndex((c) => c.id === cfg.id);
    if (idx > -1) configs.value[idx] = res.data.data;
  } catch {
    trigger(t.t("pages.settings_export_config.toggle_failed", "Failed to toggle"), "error");
  }
};

// ─── Delete ───────────────────────────────────────────────────────────────────
const deleting = ref(false);
const deleteDialog = ref({ open: false, cfg: null });

const confirmDelete = (cfg) => {
  deleteDialog.value = { open: true, cfg };
};

const doDelete = async () => {
  deleting.value = true;
  try {
    await axiosInstance.delete(
      `/setting/export-config/${deleteDialog.value.cfg.id}`
    );
    configs.value = configs.value.filter(
      (c) => c.id !== deleteDialog.value.cfg.id
    );
    deleteDialog.value.open = false;
    trigger(t.t("pages.settings_export_config.deleted_successfully", "Deleted successfully"), "success");
  } catch {
    trigger(t.t("pages.settings_export_config.delete_failed", "Delete failed"), "error");
  } finally {
    deleting.value = false;
  }
};

// ─── Export Dialog ────────────────────────────────────────────────────────────
const exportDialog = ref({ open: false });
const exportListLoading = ref(false);
const exportableList = ref([]);
const exportSelectedIds = ref([]);
const exporting = ref(false);

const exportSelectedItems = computed(() =>
  exportableList.value.filter((i) => exportSelectedIds.value.includes(i.id))
);
const exportTotalRecords = computed(() =>
  exportSelectedItems.value.reduce((a, i) => a + (i.count ?? 0), 0)
);

const toggleExportItem = (id) => {
  const i = exportSelectedIds.value.indexOf(id);
  if (i > -1) exportSelectedIds.value.splice(i, 1);
  else exportSelectedIds.value.push(id);
};

const fetchExportList = async () => {
  exportListLoading.value = true;
  try {
    const res = await axiosInstance.get("/setting/export-import/list");
    exportableList.value = res.data.data;
  } finally {
    exportListLoading.value = false;
  }
};

const handleExport = async () => {
  exportSelectedIds.value = [];
  exportDialog.value.open = true;
  await fetchExportList();
};

const doExport = async () => {
  exporting.value = true;
  try {
    const res = await axiosInstance.post(
      "/setting/export-import/export",
      { ids: exportSelectedIds.value },
      { responseType: "blob" }
    );
    downloadBlob(res.data, res.headers["content-disposition"]);
    trigger(
      `${exportSelectedIds.value.length} ${t.t("pages.settings_export_config.tables_exported_suffix", "table(s) exported")}`,
      "success"
    );
    exportDialog.value.open = false;
  } catch {
    trigger(t.t("pages.settings_export_config.export_failed", "Export failed"), "error");
  } finally {
    exporting.value = false;
  }
};

// ─── Import Dialog ────────────────────────────────────────────────────────────
const importDialog = ref({ open: false });
const importFile = ref(null);
const importing = ref(false);
const importResult = ref(null);
const importMeta = ref(null);
const isDragging = ref(false);
const fileInput = ref(null);

const fileSize = computed(() => {
  const b = importFile.value?.size ?? 0;
  if (b < 1024) return b + " B";
  if (b < 1048576) return (b / 1024).toFixed(1) + " KB";
  return (b / 1048576).toFixed(1) + " MB";
});

const totalInserted = computed(() =>
  Object.values(importResult.value ?? {}).reduce((a, r) => a + r.inserted, 0)
);
const totalSkipped = computed(() =>
  Object.values(importResult.value ?? {}).reduce((a, r) => a + r.skipped, 0)
);

const handleImport = () => {
  clearFile();
  importDialog.value.open = true;
};

const closeImportDialog = () => {
  importDialog.value.open = false;
};

const onFileSelect = (e) => {
  if (e.target.files[0]) setFile(e.target.files[0]);
};

const onDrop = (e) => {
  isDragging.value = false;
  const f = e.dataTransfer.files[0];
  if (f?.name.endsWith(".json")) setFile(f);
  else trigger(t.t("pages.settings_export_config.drop_json_file_error", "Drop a .json file"), "error");
};

const clearFile = () => {
  importFile.value = null;
  importMeta.value = null;
  importResult.value = null;
};

const setFile = (file) => {
  importFile.value = file;
  importResult.value = null;
  importMeta.value = null;
  const reader = new FileReader();
  reader.onload = (e) => {
    try {
      const d = JSON.parse(e.target.result);
      const tables = Object.keys(d.data ?? {});
      importMeta.value = {
        exported_at: d.exported_at,
        tableCount: tables.length,
        totalRows: tables.reduce((a, t) => a + (d.data[t]?.count ?? 0), 0),
        tables,
      };
    } catch {}
  };
  reader.readAsText(file);
};

const doImport = async () => {
  if (!importFile.value) return;
  importing.value = true;
  importResult.value = null;
  const formData = new FormData();
  formData.append("file", importFile.value);
  try {
    const res = await axiosInstance.post(
      "/setting/export-import/import",
      formData,
      { headers: { "Content-Type": "multipart/form-data" } }
    );
    importResult.value = res.data.summary;
    trigger(res.data.message, "success");
  } catch (e) {
    trigger(e?.response?.data?.message ?? t.t("pages.settings_export_config.import_failed", "Import failed"), "error");
  } finally {
    importing.value = false;
  }
};

// ─── Helpers ──────────────────────────────────────────────────────────────────
const downloadBlob = (blob, cd) => {
  let name = "export.json";
  const m = cd?.match(/filename="?([^"]+)"?/);
  if (m) name = m[1];
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = name;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
};
</script>

<style scoped>
.field-box {
  border: 1px solid rgba(var(--v-border-color), 0.15);
}

.table-chip {
  border: 0.5px solid rgba(var(--v-border-color), 0.2);
  border-radius: 8px;
  padding: 10px 12px;
  cursor: pointer;
  transition: border-color 0.12s, background 0.12s;
  user-select: none;
}
.table-chip:hover {
  border-color: rgba(var(--v-border-color), 0.5);
  background: rgba(var(--v-theme-surface-variant), 0.2);
}
.table-chip--on {
  border-color: rgba(var(--v-theme-on-surface), 0.35);
  background: rgba(var(--v-theme-surface-variant), 0.25);
}

.drop-zone {
  border: 1px dashed rgba(var(--v-border-color), 0.4);
  border-radius: 12px;
  padding: 40px 24px;
  text-align: center;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s;
}
.drop-zone:hover,
.drop-zone--over {
  border-color: rgba(var(--v-theme-on-surface), 0.3);
  background: rgba(var(--v-theme-surface-variant), 0.15);
}

.text-btn-link {
  font-size: 12px;
  color: rgba(var(--v-theme-on-surface), 0.6);
  background: none;
  border: none;
  cursor: pointer;
  padding: 0;
  text-decoration: none;
  transition: color 0.12s;
}
.text-btn-link:hover {
  color: rgba(var(--v-theme-on-surface), 0.9);
}
.text-btn-link--dim {
  color: rgba(var(--v-theme-on-surface), 0.35);
}
.text-btn-link--dim:hover {
  color: rgba(var(--v-theme-on-surface), 0.6);
}
</style>
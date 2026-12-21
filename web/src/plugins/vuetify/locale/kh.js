// Partial Khmer overrides for Vuetify's own built-in UI strings (VDataTable's
// "No data available", pagination labels, etc.) — these come from Vuetify
// itself, not this app's t.t()/TranslationSeeder (data/translations) translation system, so
// they need Vuetify's own locale mechanism. Only the strings a user actually
// runs into day-to-day are covered here; anything not listed below falls
// back to Vuetify's English default automatically (see fallback: 'en' in
// ../index.js) rather than needing a full translation of every built-in
// string.
export default {
  noDataText: 'គ្មានទិន្នន័យ',
  dataIterator: {
    noResultsText: 'រកមិនឃើញកំណត់ត្រាដែលត្រូវគ្នាទេ',
  },
  dataFooter: {
    itemsPerPageText: 'ចំនួនធាតុក្នុងមួយទំព័រ៖',
    nextPage: 'ទំព័របន្ទាប់',
    prevPage: 'ទំព័រមុន',
    firstPage: 'ទំព័រដំបូង',
    lastPage: 'ទំព័រចុងក្រោយ',
  },
  dataTable: {
    itemsPerPageText: 'ចំនួនជួរដេកក្នុងមួយទំព័រ៖',
  },
}

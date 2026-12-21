// The address keys of a form (see AddressFields.vue and the API's
// HasAddress trait).
export const ADDRESS_KEYS = ["house_no", "street", "province_id", "district_id", "commune_id", "village_id"];

export const blankAddress = () => ({ house_no: "", street: "", province_id: null, district_id: null, commune_id: null, village_id: null });

// The address of a loaded record, for the form.
export const pickAddress = (x) => Object.fromEntries(ADDRESS_KEYS.map((k) => [k, x?.[k] ?? (k.endsWith("_id") ? null : "")]));

import { VuetifyDateAdapter } from 'vuetify/lib/composables/date/adapters/vuetify.js'

// Vuetify's date adapter names months / weekdays with the browser's Intl,
// and not every browser ships Khmer data for it (it then falls back to
// English). For Khmer ('km') this spells the names out itself; every other
// locale goes through Vuetify as usual.
const KH_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']

// Sunday first, as Date#getDay() counts.
const KH_WEEKDAYS_SHORT = ['អា', 'ច', 'អ', 'ពុ', 'ព្រ', 'សុ', 'ស']

const isKhmer = locale => String(locale || '').startsWith('km')

export class KhmerDateAdapter extends VuetifyDateAdapter {
  format(value, formatString) {
    if (!isKhmer(this.locale))
      return super.format(value, formatString)

    const date = this.date(value) ?? new Date()
    const month = KH_MONTHS[date.getMonth()]

    switch (formatString) {
      case 'month':
      case 'monthShort':
        return month
      case 'monthAndYear':
        return `${month} ${date.getFullYear()}`
      case 'normalDate':
      case 'monthAndDate':
        return `${date.getDate()} ${month}`
      case 'fullDate':
        return `${date.getDate()} ${month} ${date.getFullYear()}`
      default:
        return super.format(value, formatString)
    }
  }

  getWeekdays(firstDayOfWeek) {
    if (!isKhmer(this.locale))
      return super.getWeekdays(firstDayOfWeek)

    // Same first column as the day grid (getWeekArray) uses.
    const firstDay = firstDayOfWeek !== undefined && firstDayOfWeek !== null
      ? Number(firstDayOfWeek)
      : this.getWeekArray(new Date(2000, 0, 15))[1][0].getDay()

    return Array.from({ length: 7 }, (_, i) => KH_WEEKDAYS_SHORT[(firstDay + i) % 7])
  }
}

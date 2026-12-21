/**
 * This is an advanced example for creating icon bundles for Iconify SVG Framework.
 *
 * It creates a bundle from:
 * - All SVG files in a directory.
 * - Custom JSON files.
 * - Iconify icon sets.
 * - SVG framework.
 *
 * This example uses Iconify Tools to import and clean up icons.
 * For Iconify Tools documentation visit https://docs.iconify.design/tools/tools2/
 */
import { promises as fs } from 'node:fs';
import { dirname, join } from 'node:path';
// Installation: npm install --save-dev @iconify/tools @iconify/utils @iconify/json @iconify/iconify
import { cleanupSVG, importDirectory, isEmptyColor, parseColors, runSVGO } from '@iconify/tools';
import { getIcons, getIconsCSS, stringToIcon } from '@iconify/utils';
const sources = {
    svg: [
    // {
    //   dir: 'src/assets/images/iconify-svg',
    //   monotone: true,
    //   prefix: 'custom',
    // },
    // {
    //   dir: 'emojis',
    //   monotone: false,
    //   prefix: 'emoji',
    // },
    ],
    icons: [
    // 'mdi:home',
    // 'mdi:account',
    // 'mdi:login',
    // 'mdi:logout',
    // 'octicon:book-24',
    // 'octicon:code-square-24',
    ],
    json: [
        // Custom JSON file
        // 'json/gg.json',
        // Iconify JSON file (@iconify/json is a package name, /json/ is directory where files are, then filename)
        require.resolve('@iconify-json/tabler/icons.json'),
        {
            filename: require.resolve('@iconify-json/mdi/icons.json'),
            icons: [
                'close-circle',
                'language-javascript',
                'language-typescript',
                // Private facility detail page: section / request tiles
                'doctor',
                'account-cash',
                'account-group',
                'medical-bag',
                'stethoscope',
                'file-document-multiple',
                'account-search',
                'clipboard-text-search',
                'file-refresh',
                'file-swap',
                'file-cancel',
                'file-plus',
                'file-undo',
                'certificate',
                'check-decagram',
                'format-list-checks',
                // More choices for Settings → Config → Facility Tiles
                'account-tie',
                'account-heart',
                'account-star',
                'account-star-outline',
                'account-multiple',
                'briefcase-account',
                'account-hard-hat',
                'heart-pulse',
                'hospital-box',
                'hospital-building',
                'microscope',
                'bed',
                'pill',
                'needle',
                'file-document',
                'folder-multiple',
                'folder-account',
                'account-check',
                'clipboard-check',
                'clipboard-account',
                'clipboard-list',
                'autorenew',
                'swap-horizontal',
                'file-edit',
                'close-octagon',
                'cancel',
                'plus-circle',
                'undo-variant',
                'file-certificate',
                'cash',
                'shield-account',
                // Facility detail info sections (address, edit)
                'map-marker',
                'map-marker-outline',
                'pencil',
                'pencil-outline',
                // Outline style (Settings → Config → Facility Tiles → Outline)
                'account-cash-outline',
                'account-group-outline',
                'file-document-multiple-outline',
                'account-search-outline',
                'clipboard-text-search-outline',
                'file-refresh-outline',
                'file-plus-outline',
                'file-swap-outline',
                'file-cancel-outline',
                'file-undo-outline',
                'account-tie-outline',
                'account-heart-outline',
                'shield-account-outline',
                'briefcase-account-outline',
                'account-multiple-outline',
                'account-hard-hat-outline',
                'hospital-box-outline',
                'bed-outline',
                'file-document-outline',
                'folder-multiple-outline',
                'folder-account-outline',
                'account-check-outline',
                'clipboard-check-outline',
                'clipboard-account-outline',
                'clipboard-list-outline',
                'plus-circle-outline',
                'file-edit-outline',
                'close-octagon-outline',
                'cancel-outline',
                'certificate-outline',
                'file-certificate-outline',
                'check-decagram-outline',
                // WAMS screens (Tabler → MDI)
                'office-building-cog-outline',
                'history',
                'database-clock-outline',
                'api',
                'account-details-outline',
                'account-edit-outline',
                'account-key-outline',
                'account-wrench-outline',
                'briefcase-outline',
                'calendar-alert',
                'calendar-check-outline',
                'calendar-clock-outline',
                'calendar-end',
                'calendar-plus-outline',
                'calendar-range',
                'calendar-remove-outline',
                'calendar-start',
                'cash-check',
                'cash-clock',
                'cash-multiple',
                'cash-plus',
                'cash-remove',
                'chart-bar',
                'circle-small',
                'clock-edit-outline',
                'counter',
                'crosshairs-gps',
                'diameter-outline',
                'file-eye-outline',
                'format-letter-starts-with',
                'home-group',
                'home-map-marker',
                'ip-network-outline',
                'lightning-bolt-outline',
                'list-status',
                'map-legend',
                'map-outline',
                'note-text-outline',
                'scale-balance',
                'sigma',
                'sort-numeric-ascending',
                'stairs',
                'swap-vertical',
                'table-column',
                'tag-outline',
                'tag-text-outline',
                'text',
                'ticket-outline',
                'alert-circle-outline',
                'apps',
                'arrow-down',
                'arrow-left',
                'arrow-up',
                'bell-outline',
                'border-all',
                'calendar-outline',
                'menu-down-outline',
                'chevron-left',
                'chevron-right',
                'cloud-upload-outline',
                'xml',
                'crop',
                'database-export-outline',
                'database-import-outline',
                'download-outline',
                'file-alert-outline',
                'file-download-outline',
                'file-upload-outline',
                'filter-outline',
                'folder-outline',
                'translate',
                'alpha-t',
                'link',
                'lock-check-outline',
                'network-outline',
                'palette-outline',
                'paperclip',
                'shield-alert-outline',
                'sort-ascending',
                'star-outline',
                'table',
                'table-off',
                'account-off-outline',
                'earth',
                'tune-variant',
                'format-align-center',
                'format-align-justify',
                'format-align-left',
                'format-align-right',
                'arrow-up-down',
                'format-bold',
                'code-braces',
                'calendar-edit-outline',
                'chevron-double-left',
                'chevron-double-right',
                'check-circle-outline',
                'record-circle-outline',
                'circle',
                'minus-circle-outline',
                'close-circle-outline',
                'eyedropper',
                'monitor-dashboard',
                'laptop',
                'code-json',
                'pencil-plus-outline',
                'gauge-empty',
                'pound',
                'format-italic',
                'view-dashboard-outline',
                'view-grid-plus-outline',
                'page-layout-header',
                'page-layout-sidebar-left',
                'format-list-numbered',
                'email-fast-outline',
                'email-open-outline',
                'menu',
                'emoticon-neutral-outline',
                'weather-night',
                'page-first',
                'page-last',
                'routes',
                'magnify-close',
                'shield-key-outline',
                'star',
                'star-half-full',
                'format-strikethrough',
                'white-balance-sunny',
                'weather-sunny',
                'toggle-switch-off-outline',
                'toggle-switch-outline',
                'format-underline',
                'tune',
                'alert-outline',
                'undo',
                'arrow-right',
                'office-building-outline',
                'bank-outline',
                'domain',
                'city-variant-outline',
                'calculator-variant-outline',
                'calendar-month-outline',
                'camera-outline',
                'check',
                'checkbox-marked-outline',
                'chevron-down',
                'chevron-up',
                'circle-outline',
                'clipboard-text-outline',
                'clock-alert-outline',
                'clock-outline',
                'view-column-outline',
                'content-copy',
                'content-save-outline',
                'dots-vertical',
                'water-outline',
                'eye-outline',
                'eye-off-outline',
                'file-document-edit-outline',
                'file-excel-outline',
                'filter-off-outline',
                'folder-off-outline',
                'gauge',
                'drag-vertical',
                'timer-sand',
                'card-account-details-outline',
                'information-outline',
                'key-outline',
                'view-grid-outline',
                'view-agenda-outline',
                'lock-outline',
                'lock-open-variant-outline',
                'lock-reset',
                'logout',
                'email-outline',
                'minus',
                'newspaper-variant-outline',
                'phone-outline',
                'image-outline',
                'image-off-outline',
                'pipe',
                'plus',
                'printer-outline',
                'receipt-text-outline',
                'receipt-outline',
                'refresh',
                'chart-box-outline',
                'magnify',
                'send-outline',
                'shield-remove-outline',
                'shield-check-outline',
                'shield-lock-outline',
                'shield-off-outline',
                'sort-numeric-descending',
                'checkbox-blank-outline',
                'wrench-outline',
                'trash-can-outline',
                'trophy-outline',
                'upload',
                'account-outline',
                'account-cog-outline',
                'account',
                'account-plus-outline',
                'close',
                'chart-pie',
                'home-outline',
                'file-chart-outline',
                'database-outline',
                'cog-outline',
                'account-circle-outline',
                // List cards (customers, readings, zones, tariffs, periods…)
                'calendar-alert-outline',
                'calendar-lock-outline',
                'file-tree-outline',
                'map-marker-multiple-outline',
                'map-marker-radius-outline',
                'pipe-disconnected',
                'ruler',
                'tools',
            ],
        },
        {
            filename: require.resolve('@iconify-json/fa/icons.json'),
            icons: [
                'circle',
            ],
        },
        // Custom file with only few icons
        // {
        //   filename: require.resolve('@iconify-json/line-md/icons.json'),
        //   icons: [
        //     'home-twotone-alt',
        //     'github',
        //     'document-list',
        //     'document-code',
        //     'image-twotone',
        //   ],
        // },
    ],
};
// File to save bundle to
const target = join(__dirname, 'icons.css');
(async function () {
    // Create directory for output if missing
    const dir = dirname(target);
    try {
        await fs.mkdir(dir, {
            recursive: true,
        });
    }
    catch (err) {
        //
    }
    const allIcons = [];
    /**
     * Convert sources.icons to sources.json
     */
    if (sources.icons) {
        const sourcesJSON = sources.json ? sources.json : (sources.json = []);
        // Sort icons by prefix
        const organizedList = organizeIconsList(sources.icons);
        for (const prefix in organizedList) {
            const filename = require.resolve(`@iconify/json/json/${prefix}.json`);
            sourcesJSON.push({
                filename,
                icons: organizedList[prefix],
            });
        }
    }
    /**
     * Bundle JSON files and collect icons
     */
    if (sources.json) {
        for (let i = 0; i < sources.json.length; i++) {
            const item = sources.json[i];
            // Load icon set
            const filename = typeof item === 'string' ? item : item.filename;
            const content = JSON.parse(await fs.readFile(filename, 'utf8'));
            for (const key in content) {
                if (key === 'prefix' && content.prefix === 'tabler') {
                    for (const k in content.icons)
                        content.icons[k].body = content.icons[k].body.replace(/stroke-width="2"/g, 'stroke-width="1.5"');
                }
            }
            // Filter icons
            if (typeof item !== 'string' && item.icons?.length) {
                const filteredContent = getIcons(content, item.icons);
                if (!filteredContent)
                    throw new Error(`Cannot find required icons in ${filename}`);
                // Collect filtered icons
                allIcons.push(filteredContent);
            }
            else {
                // Collect all icons from the JSON file
                allIcons.push(content);
            }
        }
    }
    /**
     * Bundle custom SVG icons and collect icons
     */
    if (sources.svg) {
        for (let i = 0; i < sources.svg.length; i++) {
            const source = sources.svg[i];
            // Import icons
            const iconSet = await importDirectory(source.dir, {
                prefix: source.prefix,
            });
            // Validate, clean up, fix palette, etc.
            await iconSet.forEach(async (name, type) => {
                if (type !== 'icon')
                    return;
                // Get SVG instance for parsing
                const svg = iconSet.toSVG(name);
                if (!svg) {
                    // Invalid icon
                    iconSet.remove(name);
                    return;
                }
                // Clean up and optimise icons
                try {
                    // Clean up icon code
                    await cleanupSVG(svg);
                    if (source.monotone) {
                        // Replace color with currentColor, add if missing
                        // If icon is not monotone, remove this code
                        await parseColors(svg, {
                            defaultColor: 'currentColor',
                            callback: (attr, colorStr, color) => {
                                return !color || isEmptyColor(color) ? colorStr : 'currentColor';
                            },
                        });
                    }
                    // Optimise
                    await runSVGO(svg);
                }
                catch (err) {
                    // Invalid icon
                    console.error(`Error parsing ${name} from ${source.dir}:`, err);
                    iconSet.remove(name);
                    return;
                }
                // Update icon from SVG instance
                iconSet.fromSVG(name, svg);
            });
            // Collect the SVG icon
            allIcons.push(iconSet.export());
        }
    }
    // Generate CSS from collected icons
    const cssContent = allIcons
        .map(iconSet => getIconsCSS(iconSet, Object.keys(iconSet.icons), {
        iconSelector: '.{prefix}-{name}',
        mode: 'mask',
    }))
        .join('\n');
    // Save the CSS to a file
    await fs.writeFile(target, cssContent, 'utf8');
    console.log(`Saved CSS to ${target}!`);
})().catch(err => {
    console.error(err);
});
/**
 * Sort icon names by prefix
 */
function organizeIconsList(icons) {
    const sorted = Object.create(null);
    icons.forEach(icon => {
        const item = stringToIcon(icon);
        if (!item)
            return;
        const prefix = item.prefix;
        const prefixList = sorted[prefix] ? sorted[prefix] : (sorted[prefix] = []);
        const name = item.name;
        if (!prefixList.includes(name))
            prefixList.push(name);
    });
    return sorted;
}

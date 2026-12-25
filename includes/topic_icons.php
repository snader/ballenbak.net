<?php
declare(strict_types=1);

/**
 * Onderwerp-icoontjes voor Ballenbak.net nieuwsberichten (30 vaste categorieën, incl. 'algemeen').
 *
 * Prestatie-ontwerp:
 * - Het volledige classificatie-algoritme draait offline via scripts/classify_icons.php en slaat
 *   de uitkomst op in de kolom `icoon` van `nieuws` en `archief_nieuws`.
 * - Op de website zelf is het tonen van een icoon daardoor een O(1) array-lookup zonder extra
 *   regex-werk of het ophalen van de zware `longtext`-kolom `nieuws`.
 * - Als de kolom `icoon` nog niet bestaat of nog leeg is (bijv. voor een nieuw bericht), valt
 *   `news_item_icon()` netjes terug op directe classificatie.
 */

/**
 * Alle 30 ondersteunde onderwerp-icoontjes: [label, svgBody (viewBox 0 0 16 16)].
 *
 * @return array<string, array{0: string, 1: string}>
 */
function topic_icon_definitions(): array
{
    static $defs = null;
    if ($defs !== null) {
        return $defs;
    }

    $defs = [
        'bier' => [
            'Bier & alcohol',
            '<rect x="2.5" y="4.2" width="8.2" height="9.8" rx="1.4" fill="#f59e0b" stroke="#78350f" stroke-width="1.05"/>'
            . '<path d="M10.7 6 H12.6 A1.3 1.3 0 0 1 13.9 7.3 V10 A1.3 1.3 0 0 1 12.6 11.3 H10.7" fill="none" stroke="#78350f" stroke-width="1.15"/>'
            . '<path d="M2.2 4.6 C2.2 2.2 11 2.2 11 4.6 Z" fill="#fffbeb" stroke="#78350f" stroke-width="0.9"/>'
            . '<circle cx="4.8" cy="3.1" r="1.2" fill="#fffbeb"/>'
            . '<circle cx="8.2" cy="2.9" r="1.3" fill="#fffbeb"/>'
            . '<line x1="5" y1="6.8" x2="5" y2="12" stroke="#fef3c7" stroke-width="0.9" stroke-linecap="round"/>'
            . '<line x1="7.8" y1="6.8" x2="7.8" y2="12" stroke="#fef3c7" stroke-width="0.9" stroke-linecap="round"/>',
        ],
        'seks' => [
            'Seks & erotiek',
            '<path d="M1.4 8.2 C3.4 4.8 6.2 4.8 8 6.5 C9.8 4.8 12.6 4.8 14.6 8.2 C12.4 11.8 9.9 12.9 8 12.9 C6.1 12.9 3.6 11.8 1.4 8.2 Z" fill="#e11d48" stroke="#881337" stroke-width="0.95" stroke-linejoin="round"/>'
            . '<path d="M2.4 8.2 Q8 10.3 13.6 8.2" fill="none" stroke="#881337" stroke-width="1.0" stroke-linecap="round"/>'
            . '<path d="M5.2 6.8 Q6.4 6.1 7.2 6.7" fill="none" stroke="#fda4af" stroke-width="0.85" stroke-linecap="round"/>',
        ],
        'voetbal' => [
            'Voetbal',
            '<circle cx="8" cy="8" r="6.5" fill="#ffffff" stroke="#1e293b" stroke-width="1.1"/>'
            . '<polygon points="8,5.1 10.4,6.8 9.5,9.6 6.5,9.6 5.6,6.8" fill="#1e293b"/>'
            . '<path d="M8 5.1 V1.8 M10.4 6.8 L13.6 5.5 M9.5 9.6 L11.8 12.7 M6.5 9.6 L4.2 12.7 M5.6 6.8 L2.4 5.5" stroke="#1e293b" stroke-width="0.95"/>',
        ],
        'sport' => [
            'Overige sport',
            '<path d="M4.3 2.5 H11.7 V6.2 C11.7 8.5 10 10.2 8 10.2 C6 10.2 4.3 8.5 4.3 6.2 Z" fill="#facc15" stroke="#92400e" stroke-width="1.0"/>'
            . '<path d="M4.3 3.7 H2.5 C2.2 6 3.1 7.1 4.5 7.2 M11.7 3.7 H13.5 C13.8 6 12.9 7.1 11.5 7.2" fill="none" stroke="#92400e" stroke-width="1.0"/>'
            . '<rect x="7" y="10.2" width="2" height="2.4" fill="#d97706" stroke="#92400e" stroke-width="0.8"/>'
            . '<rect x="4.6" y="12.5" width="6.8" height="1.9" rx="0.6" fill="#d97706" stroke="#92400e" stroke-width="0.9"/>',
        ],
        'eten' => [
            'Eten & drinken',
            '<path d="M2.2 7.2 C2.2 3.8 13.8 3.8 13.8 7.2 Z" fill="#f59e0b" stroke="#78350f" stroke-width="0.95"/>'
            . '<rect x="1.8" y="7.1" width="12.4" height="1.8" rx="0.9" fill="#22c55e"/>'
            . '<rect x="2" y="8.8" width="12" height="2.2" rx="1" fill="#7c2d12"/>'
            . '<rect x="2.3" y="11" width="11.4" height="2.5" rx="1.1" fill="#f59e0b" stroke="#78350f" stroke-width="0.95"/>'
            . '<circle cx="5.5" cy="5.3" r="0.55" fill="#fef3c7"/><circle cx="8.2" cy="4.6" r="0.55" fill="#fef3c7"/><circle cx="10.6" cy="5.5" r="0.55" fill="#fef3c7"/>',
        ],
        'huisdier' => [
            'Huisdieren',
            '<circle cx="4.0" cy="6.2" r="1.5" fill="#92400e"/>'
            . '<circle cx="6.6" cy="3.8" r="1.45" fill="#92400e"/>'
            . '<circle cx="9.6" cy="3.8" r="1.45" fill="#92400e"/>'
            . '<circle cx="12.0" cy="6.2" r="1.5" fill="#92400e"/>'
            . '<path d="M8 7.2 C5.4 7.2 3.8 9.6 4.4 11.8 C4.9 13.3 6.5 13.2 8 12.6 C9.5 13.2 11.1 13.3 11.6 11.8 C12.2 9.6 10.6 7.2 8 7.2 Z" fill="#92400e"/>',
        ],
        'dieren' => [
            'Dieren & natuur',
            '<circle cx="3.8" cy="4.2" r="2.2" fill="#ea580c" stroke="#7c2d12" stroke-width="0.9"/>'
            . '<circle cx="12.2" cy="4.2" r="2.2" fill="#ea580c" stroke="#7c2d12" stroke-width="0.9"/>'
            . '<circle cx="8" cy="8.7" r="5.3" fill="#f97316" stroke="#7c2d12" stroke-width="1.0"/>'
            . '<ellipse cx="8" cy="10.4" rx="2.6" ry="2.0" fill="#ffedd5"/>'
            . '<circle cx="6.1" cy="7.6" r="0.8" fill="#1e293b"/><circle cx="9.9" cy="7.6" r="0.8" fill="#1e293b"/>'
            . '<ellipse cx="8" cy="9.9" rx="1.0" ry="0.7" fill="#1e293b"/>',
        ],
        'drugs' => [
            'Drugs & roken',
            '<path d="M8 1.8 L9.3 6.1 L12.8 4.4 L10.7 8.1 L14.4 9.1 L10.3 10.4 L11.4 12.8 L8.5 11.2 L8.5 14.3 H7.5 V11.2 L4.6 12.8 L5.7 10.4 L1.6 9.1 L5.3 8.1 L3.2 4.4 L6.7 6.1 Z" fill="#16a34a" stroke="#14532d" stroke-width="0.8" stroke-linejoin="round"/>',
        ],
        'politie' => [
            'Politie & criminaliteit',
            '<rect x="3.5" y="11" width="9" height="3" rx="0.8" fill="#334155"/>'
            . '<path d="M4.2 11 V7.6 A3.8 3.8 0 0 1 8 3.8 V11 Z" fill="#ef4444" stroke="#1e293b" stroke-width="0.8"/>'
            . '<path d="M8 3.8 A3.8 3.8 0 0 1 11.8 7.6 V11 H8 Z" fill="#2563eb" stroke="#1e293b" stroke-width="0.8"/>'
            . '<path d="M8 1.1 V2.5 M2.2 4 L3.3 5 M13.8 4 L12.7 5" stroke="#f59e0b" stroke-width="1.2" stroke-linecap="round"/>',
        ],
        'recht' => [
            'Rechtszaak & wet',
            '<rect x="2.2" y="12" width="11.6" height="2.2" rx="0.7" fill="#78350f"/>'
            . '<line x1="7.2" y1="6.4" x2="12.6" y2="11.2" stroke="#92400e" stroke-width="2.0" stroke-linecap="round"/>'
            . '<rect x="3.2" y="3.3" width="6.2" height="3.2" rx="0.7" transform="rotate(-38 6.3 4.9)" fill="#b45309" stroke="#451a03" stroke-width="0.9"/>',
        ],
        'geweld' => [
            'Wapens & geweld',
            '<circle cx="7.4" cy="9.4" r="4.8" fill="#1f2937" stroke="#0f172a" stroke-width="0.9"/>'
            . '<rect x="6.1" y="3.8" width="2.6" height="1.8" rx="0.4" fill="#374151"/>'
            . '<path d="M7.6 3.8 C8.6 1.8 11 1.6 12.1 2.8" fill="none" stroke="#92400e" stroke-width="1.15" stroke-linecap="round"/>'
            . '<circle cx="12.7" cy="3.1" r="1.6" fill="#f97316"/><circle cx="12.7" cy="3.1" r="0.8" fill="#fef08a"/>'
            . '<path d="M5.2 7.8 A2.7 2.7 0 0 0 4.8 9.6" fill="none" stroke="#6b7280" stroke-width="1.0" stroke-linecap="round"/>',
        ],
        'dood' => [
            'Dood & uitvaart',
            '<path d="M3.2 7.3 A4.8 4.8 0 0 1 12.8 7.3 C12.8 9.5 11.4 10.6 10.6 11.2 V13.6 H5.4 V11.2 C4.6 10.6 3.2 9.5 3.2 7.3 Z" fill="#f1f5f9" stroke="#1e293b" stroke-width="1.05" stroke-linejoin="round"/>'
            . '<circle cx="6.2" cy="7.6" r="1.35" fill="#1e293b"/><circle cx="9.8" cy="7.6" r="1.35" fill="#1e293b"/>'
            . '<path d="M7.3 10 L8 9.1 L8.7 10 Z" fill="#1e293b"/>'
            . '<line x1="7" y1="11.8" x2="7" y2="13.5" stroke="#1e293b" stroke-width="0.9"/><line x1="9" y1="11.8" x2="9" y2="13.5" stroke="#1e293b" stroke-width="0.9"/>',
        ],
        'gezondheid' => [
            'Gezondheid & medisch',
            '<rect x="1.8" y="1.8" width="12.4" height="12.4" rx="2.6" fill="#ffffff" stroke="#dc2626" stroke-width="1.3"/>'
            . '<rect x="6.5" y="4" width="3" height="8" rx="0.4" fill="#dc2626"/>'
            . '<rect x="4" y="6.5" width="8" height="3" rx="0.4" fill="#dc2626"/>',
        ],
        'auto' => [
            'Auto & verkeer',
            '<path d="M2.5 8.5 L4.1 4.6 C4.4 3.9 5 3.6 5.7 3.6 H10.3 C11 3.6 11.6 3.9 11.9 4.6 L13.5 8.5 Z" fill="#bae6fd" stroke="#7f1d1d" stroke-width="0.9"/>'
            . '<rect x="1.6" y="7.6" width="12.8" height="4.4" rx="1.2" fill="#dc2626" stroke="#7f1d1d" stroke-width="0.9"/>'
            . '<circle cx="4.5" cy="12.2" r="1.7" fill="#1f2937"/><circle cx="4.5" cy="12.2" r="0.7" fill="#e5e7eb"/>'
            . '<circle cx="11.5" cy="12.2" r="1.7" fill="#1f2937"/><circle cx="11.5" cy="12.2" r="0.7" fill="#e5e7eb"/>'
            . '<rect x="2.4" y="8.8" width="1.5" height="1.1" rx="0.3" fill="#fef08a"/><rect x="12.1" y="8.8" width="1.5" height="1.1" rx="0.3" fill="#fef08a"/>',
        ],
        'vliegtuig' => [
            'Vliegtuig & reizen',
            '<path d="M13.6 2.4 C14.1 2.9 13.7 4 12.9 4.8 L10.3 7.4 L12 13.4 L10.5 14.3 L7.8 9.9 L5.2 12.4 L5.4 14.1 L4.3 14.7 L3.4 12.6 L1.3 11.7 L1.9 10.6 L3.6 10.8 L6.1 8.2 L1.7 5.5 L2.6 4 L8.6 5.7 L11.2 3.1 C12 2.3 13.1 1.9 13.6 2.4 Z" fill="#0284c7" stroke="#0c4a6e" stroke-width="0.8" stroke-linejoin="round"/>',
        ],
        'tech' => [
            'Internet & computers',
            '<rect x="1.7" y="2.2" width="12.6" height="9" rx="1.2" fill="#334155" stroke="#0f172a" stroke-width="0.9"/>'
            . '<rect x="2.9" y="3.4" width="10.2" height="6.6" rx="0.4" fill="#38bdf8"/>'
            . '<path d="M6.3 11.2 H9.7 L10.6 13.6 H5.4 Z" fill="#475569"/>'
            . '<line x1="4.1" y1="5.6" x2="8.8" y2="5.6" stroke="#e0f2fe" stroke-width="1.0" stroke-linecap="round"/>'
            . '<line x1="4.1" y1="7.7" x2="10.7" y2="7.7" stroke="#e0f2fe" stroke-width="1.0" stroke-linecap="round"/>',
        ],
        'telecom' => [
            'Telecom & radio',
            '<rect x="4.3" y="1.7" width="7.4" height="12.6" rx="1.5" fill="#1e293b" stroke="#0f172a" stroke-width="0.9"/>'
            . '<rect x="5.4" y="3.1" width="5.2" height="7.4" rx="0.5" fill="#38bdf8"/>'
            . '<circle cx="8" cy="12.3" r="0.8" fill="#cbd5e1"/>'
            . '<path d="M12.7 4.4 C13.9 5.6 13.9 7.6 12.7 8.8 M2.8 4.4 C1.6 5.6 1.6 7.6 2.8 8.8" fill="none" stroke="#f59e0b" stroke-width="1.0" stroke-linecap="round"/>',
        ],
        'muziek' => [
            'Muziek',
            '<path d="M6.2 11.6 V4.2 L12.8 2.6 V10" fill="none" stroke="#6d28d9" stroke-width="1.45" stroke-linejoin="round"/>'
            . '<path d="M6.2 6.2 L12.8 4.6" stroke="#6d28d9" stroke-width="1.5"/>'
            . '<ellipse cx="4.6" cy="11.9" rx="2.3" ry="1.8" transform="rotate(-18 4.6 11.9)" fill="#7c3aed"/>'
            . '<ellipse cx="11.2" cy="10.3" rx="2.3" ry="1.8" transform="rotate(-18 11.2 10.3)" fill="#7c3aed"/>',
        ],
        'film' => [
            'Film, TV & media',
            '<rect x="1.8" y="5.7" width="12.4" height="8.2" rx="1" fill="#1e293b" stroke="#0f172a" stroke-width="0.8"/>'
            . '<path d="M1.8 5.7 L13.8 2.5 L14.4 4.8 L2.4 8 Z" fill="#f8fafc" stroke="#0f172a" stroke-width="0.8" stroke-linejoin="round"/>'
            . '<path d="M4.2 5.1 L5.6 7.1 M7.6 4.2 L9 6.2 M11 3.3 L12.4 5.3" stroke="#0f172a" stroke-width="1.15"/>'
            . '<polygon points="6.8,8.3 6.8,12.1 10.3,10.2" fill="#facc15"/>',
        ],
        'politiek' => [
            'Politiek & overheid',
            '<polygon points="8,1.8 14.2,5.3 1.8,5.3" fill="#475569" stroke="#1e293b" stroke-width="0.9" stroke-linejoin="round"/>'
            . '<rect x="2.6" y="5.3" width="10.8" height="1.4" fill="#cbd5e1" stroke="#1e293b" stroke-width="0.7"/>'
            . '<rect x="3.2" y="6.7" width="1.8" height="5.2" fill="#94a3b8"/>'
            . '<rect x="7.1" y="6.7" width="1.8" height="5.2" fill="#94a3b8"/>'
            . '<rect x="11" y="6.7" width="1.8" height="5.2" fill="#94a3b8"/>'
            . '<rect x="1.8" y="11.9" width="12.4" height="2" rx="0.4" fill="#334155"/>',
        ],
        'oorlog' => [
            'Oorlog & leger',
            '<path d="M2 10.4 C2 5.4 4.7 2.8 8 2.8 C11.3 2.8 14 5.4 14 10.4 Z" fill="#4d7c0f" stroke="#1a2e05" stroke-width="1.0"/>'
            . '<rect x="1.3" y="9.8" width="13.4" height="2.0" rx="1" fill="#365314" stroke="#1a2e05" stroke-width="0.8"/>'
            . '<path d="M4.2 11.8 L6.2 14 H9.8 L11.8 11.8" fill="none" stroke="#365314" stroke-width="1.1"/>'
            . '<circle cx="8" cy="7.0" r="1.4" fill="#facc15" opacity="0.9"/>',
        ],
        'geld' => [
            'Geld & economie',
            '<circle cx="8" cy="8" r="6.3" fill="#facc15" stroke="#a16207" stroke-width="1.1"/>'
            . '<circle cx="8" cy="8" r="4.6" fill="none" stroke="#ca8a04" stroke-width="0.8"/>'
            . '<text x="8" y="11.1" text-anchor="middle" font-family="Arial, sans-serif" font-size="8.8" font-weight="bold" fill="#78350f">€</text>',
        ],
        'religie' => [
            'Religie & kerk',
            '<line x1="8" y1="1.3" x2="8" y2="4.4" stroke="#334155" stroke-width="1.2" stroke-linecap="round"/>'
            . '<line x1="6.6" y1="2.5" x2="9.4" y2="2.5" stroke="#334155" stroke-width="1.2" stroke-linecap="round"/>'
            . '<polygon points="8,4 11.8,7.3 4.2,7.3" fill="#dc2626" stroke="#7f1d1d" stroke-width="0.8"/>'
            . '<rect x="3.5" y="7.3" width="9" height="6.8" fill="#fef3c7" stroke="#78350f" stroke-width="0.9"/>'
            . '<path d="M6.6 14.1 V10.8 A1.4 1.4 0 0 1 9.4 10.8 V14.1 Z" fill="#78350f"/>',
        ],
        'liefde' => [
            'Liefde & relaties',
            '<path d="M8 13.7 C8 13.7 2 9.9 2 5.7 C2 3.6 3.6 2.1 5.4 2.1 C6.7 2.1 7.6 2.8 8 3.8 C8.4 2.8 9.3 2.1 10.6 2.1 C12.4 2.1 14 3.6 14 5.7 C14 9.9 8 13.7 8 13.7 Z" fill="#f43f5e" stroke="#9f1239" stroke-width="0.95" stroke-linejoin="round"/>'
            . '<path d="M4.2 5.3 A1.6 1.6 0 0 1 5.8 3.9" fill="none" stroke="#ffe4e6" stroke-width="1.0" stroke-linecap="round"/>',
        ],
        'familie' => [
            'Baby, kind & familie',
            '<circle cx="8" cy="8.5" r="5.6" fill="#fde68a" stroke="#b45309" stroke-width="1.0"/>'
            . '<path d="M6.6 3.2 C7.3 1.4 9.2 1.5 9.1 3.3" fill="none" stroke="#b45309" stroke-width="1.15" stroke-linecap="round"/>'
            . '<circle cx="6.0" cy="7.9" r="0.95" fill="#1e293b"/><circle cx="10.0" cy="7.9" r="0.95" fill="#1e293b"/>'
            . '<circle cx="8" cy="10.8" r="1.5" fill="#38bdf8" stroke="#0369a1" stroke-width="0.8"/>'
            . '<circle cx="4.6" cy="9.7" r="0.9" fill="#fb7185" opacity="0.5"/><circle cx="11.4" cy="9.7" r="0.9" fill="#fb7185" opacity="0.5"/>',
        ],
        'wetenschap' => [
            'Wetenschap & ruimte',
            '<path d="M6.1 2.2 H9.9 M6.6 2.2 V6.2 L2.8 12.6 C2.3 13.4 2.9 14.2 3.8 14.2 H12.2 C13.1 14.2 13.7 13.4 13.2 12.6 L9.4 6.2 V2.2" fill="#e0f2fe" stroke="#0f766e" stroke-width="1.0" stroke-linejoin="round"/>'
            . '<path d="M4.6 10.2 H11.4 L12.9 12.9 C13.1 13.3 12.8 13.8 12.2 13.8 H3.8 C3.2 13.8 2.9 13.3 3.1 12.9 Z" fill="#14b8a6"/>'
            . '<circle cx="7.2" cy="12" r="0.9" fill="#ccfbf1"/><circle cx="9.6" cy="11.6" r="0.7" fill="#ccfbf1"/>',
        ],
        'weer' => [
            'Weer, rampen & milieu',
            '<path d="M4.5 9.8 H11.8 A2.5 2.5 0 0 0 11.4 4.8 A3.4 3.4 0 0 0 5.1 4.4 A2.7 2.7 0 0 0 4.5 9.8 Z" fill="#cbd5e1" stroke="#475569" stroke-width="0.9" stroke-linejoin="round"/>'
            . '<polygon points="8.6,8.8 6,12.1 8.1,12.1 7.2,14.9 10.6,10.9 8.5,10.9" fill="#facc15" stroke="#a16207" stroke-width="0.6" stroke-linejoin="round"/>',
        ],
        'toilet' => [
            'WC, poep & vies',
            '<ellipse cx="5.2" cy="7.4" rx="2.6" ry="4.4" fill="#e2e8f0" stroke="#475569" stroke-width="0.95"/>'
            . '<path d="M5.2 3 H11.2 C12.6 3 13.8 5 13.8 7.4 C13.8 9.8 12.6 11.8 11.2 11.8 H5.2" fill="#ffffff" stroke="#475569" stroke-width="0.95"/>'
            . '<ellipse cx="5.2" cy="7.4" rx="1.1" ry="1.8" fill="#64748b"/>'
            . '<path d="M9.4 11.8 V14.2 L12.5 14.2 V11.4" fill="#f1f5f9" stroke="#475569" stroke-width="0.85" stroke-linejoin="round"/>',
        ],
        'ballenbak' => [
            'Ballenbak & redactie',
            '<circle cx="8" cy="8" r="6.3" fill="#dc2626" stroke="#7f1d1d" stroke-width="1.0"/>'
            . '<ellipse cx="5.8" cy="5.4" rx="2.0" ry="1.2" transform="rotate(-30 5.8 5.4)" fill="#fca5a5" opacity="0.85"/>'
            . '<circle cx="8" cy="8" r="2.2" fill="#facc15" opacity="0.9"/>',
        ],
        'algemeen' => [
            'Opmerkelijk nieuws',
            '<rect x="2.2" y="2.2" width="11.6" height="11.6" rx="1.4" fill="#f8fafc" stroke="#475569" stroke-width="1.0"/>'
            . '<rect x="3.9" y="3.9" width="8.2" height="2.4" rx="0.4" fill="#3b3e5e"/>'
            . '<line x1="3.9" y1="8.1" x2="12.1" y2="8.1" stroke="#64748b" stroke-width="1.0"/>'
            . '<line x1="3.9" y1="10.2" x2="12.1" y2="10.2" stroke="#64748b" stroke-width="1.0"/>'
            . '<line x1="3.9" y1="12.1" x2="9.2" y2="12.1" stroke="#94a3b8" stroke-width="1.0"/>',
        ],
    ];

    return $defs;
}

/**
 * Classificatieregels voor de 29 specifieke onderwerpen (UTF-8, Nederlandse woordgrenzen).
 * Elke entry bevat één of meer `[regex, gewicht]` tuples.
 *
 * @return array<string, array<int, array{0: string, 1: float}>>
 */
function topic_icon_rules(): array
{
    static $compiled = null;
    if ($compiled !== null) {
        return $compiled;
    }

    $raw = [
        'bier' => [
            ['bier(?:tje|tjes|fles|glas|glazen|buik|brouwer|brouwerij|vat|kraan|merk|consumptie|drinken|drinkers?|feest|festival|stube|garten)?|pils(?:je|jes)?|pint(?:je|jes)?|alcohol(?:ist|isten|isch|ische|houdend|houdende|consumptie|gehalte|vrije?|vrij|misbruik|verslaafd|verslaving|vergiftiging|controle|promillage)?|dronken(?:schap|lap|tor)?|lavelo(?:os|ze)|zuipe(?:n|rs?)|zuip(?:lap|lappen|partij|festijn|boete|vakantie|en)|kroeg(?:en|baas|houder)?|stamcaf[eé]|caf[eé](?:s|baas|houder|bezoeker)?|brouwer(?:ij|ijen|s)?|heineken|grolsch|amstel|bavaria|hertog jan|wijn(?:en|fles|glas|proeverij|boer|vat|kelder)?|champagne|whisky|whiskey|wodka|vodka|rum|tequila|jenever|likeur|bacardi|sterke drank|promillage|comazuip\p{L}*|nuchter(?:e|heid)?|proost(?:en)?|slok(?:je|ken)?|borrel(?:en|tje|tjes)?|glas bier|glaasje(?:s)? op|drank(?:en|je|jes|misbruik|gebruik|orgel|winkel|zucht)?|tapperij|kastelein|drunk|booze', 1.25],
            ['pub|kater(?:tje)?', 0.6],
        ],
        'seks' => [
            ['seks(?:ueel|uele|leven|shop|industrie|club|huis|hulp|lijn|site|film|video|tape|feest|gedrag|partij|partner|positie|speeltje|toestel|vakantie|verhaal|verslaafd|verslaafde|verkeer|werk|werker|inrichting|geluid|advies|les|boetiek|marathon|record|symbool|tijd)?|sex(?:y|shop|ueel|uele|leven|film|video|site|lijn|geluid|-?appeal)?|porno(?:film|site|ster|industrie|acteur|actrice|blad|tijdschrift|grafisch|grafische|plaatjes|video|foto)?|penis(?:sen)?|vagina(?:s|al|le)?|clitoris|borsten|tieten|tepel(?:s)?|genitali[eë]n|teelbal(?:len)?|zaadbal(?:len)?|sperma|zaadcel(?:len)?|zaaddodend(?:e)?|orgasme(?:s|garantie)?|erectie(?:s)?|viagra|condoom(?:s)?|vibrator(?:s)?|dildo(?:s)?|naakt(?:e|loper|strand|kalender|foto|en|heid)?|streaker(?:s)?|nudis(?:t|ten|me)|striptease|strip(?:club|per|pers|tent|teasedanseres)?|prostitu(?:e|é|ee|es|ée|ees|tie)|hoer(?:en|tje|enloper|entent|erij|huis)?|escort(?:service|bureau|dame|girl)?|bordeel(?:houders?|verbod)?|eroti(?:ek|sch|sche)|maagd(?:elijk|elijkheid)?|vrijen|neuken|pijpen|bef(?:fen)?|anaal|anale|ontucht(?:ige)?|aanrand(?:ing|en|er)?|verkracht(?:ing|en|er|ers|te)?|pedof(?:iel|ielen|ilie)|incest|fetisj|playboy|penthouse|upskirt|geil(?:e|heid)?|opgewonden|klaarkom(?:en|t)|masturb(?:atie|eren|eert)|slet(?:ten)?|kamasutra|bobbit|lapdance|kinky|swingers?|kuisheidsgordel|schaamhaar|triootje|orgie|string(?:s|tanga|etje)?|hermafrodiet(?:en)?', 1.25],
        ],
        'voetbal' => [
            ['voetbal(?:ler|lers|ster|club|clubs|team|elftal|bond|veld|velden|wedstrijd|wedstrijden|stadion|supporter|supporters|fan|fans|hooligan|hooligans|toernooi|competitie|coach|trainer|wereld|land|dwerg|shirt|schoen|rechten|kijkers|liefhebber|kenner|vrouwen|match|seizoen)?|ajax|feyenoord|psv|vitesse|rkc|nac|fc\s+\p{L}+|knvb|fifa|uefa|champions league|eredivisie|keeper|doelman|scheidsrechter|grensrechter|penalty|strafschop(?:pen)?|doelpunt(?:en)?|buitenspel|rode kaart(?:en)?|gele kaart(?:en)?|stadion(?:s)?|hooligan(?:s)?|bondscoach|hiddink|van basten|cruijff|beckham|ronaldo|zidane|wedstrijdbal|elftal|wk-?(?:voetbal|finale|kwalificatie|wedstrijd|selectie)?|ek-?(?:voetbal|finale|kwalificatie|wedstrijd)?|soccer|football|eindhovenaren|voetbalvereniging|hattrick|corner|vrijtrap|voorzet|kopbal|schwalbe|supporter(?:s|svak|sschare)?|uitvak|kleedkamer', 1.3],
            ['oranje', 0.85],
        ],
        'sport' => [
            ['sport(?:en|er|ers|ster|club|school|hal|veld|wagen|auto|wedstrijd|evenement|bond|man|vrouw|journalist|kleding|schoen|drank)?|tennis(?:ser|ster|baan|match|toernooi|racket|bal)?|wielren(?:nen|ner|ners|ster|wedstrijd|ploeg)?|tour de france|lance armstrong|formule\s?1|f1|schumacher|verstappen|schaats(?:en|er|ers|ster|baan|wedstrijd)?|elfstedentocht|golf(?:baan|club|er|ers|bal|toernooi|spel)?|olympisch(?:e)?|boks(?:en|er|ers|wedstrijd|ring|handschoen)?|tyson|zwem(?:men|mer|mers|ster|bad|wedstrijd|broek)?|marathon(?:loper|lopers)?|atlet(?:iek|en|e)|hockey(?:er|ster|club|veld|stick)?|basketbal(?:ler|club|wedstrijd)?|volleybal(?:ler|ster|club)?|handbal(?:ler|club)?|rugby(?:er|team|wedstrijd|bond)?|honkbal(?:ler|club)?|cricket|darts|snooker|biljart(?:en)?|ski(?:[eë]n|er|ers|piste|lift|vakantie|ongeval|leraar)?|snowboard(?:en|er|ers)?|turn(?:en|ster|er|wedstrijd)?|judo(?:ka)?|karate(?:ka)?|worstel(?:aar|en|wedstrijd)?|sumo(?:worstelaar)?|paardrijden|medaille(?:s)?|wereldkampioen(?:schap|en)?|kampioen(?:schap|schappen|en)?|toernooi(?:en)?|doping(?:controle|zondaar)?|hardlop(?:en|er|ers)|super bowl|grand prix|wimbledon|roeien|zeilen|klimmen|boogschieten', 1.15],
        ],
        'eten' => [
            ['eten|eet(?:stoornis|wedstrijd|gewoonte|patroon|lust|waar|waren)?|gegeten|opgegeten|maaltijd(?:en)?|voedsel(?:vergiftiging|pakket|waren|keten|industrie|bank)?|voeding(?:smiddel|smiddelen|sdeskundige)?|restaurant(?:s|houder|keten|eigenaar)?|snackbar(?:s|houder)?|friet(?:jes|kraam|zaak)?|patat(?:je|zaak)?|pizza(?:s|koerier|bakker|keten|doos|restaurant|hut)?|hamburger(?:s|keten|tent)?|burger(?:s)?|mcdonald(?:s|\'s)?|burger king|kfc|sandwich(?:es)?|brood(?:je|jes|mes|bakker|rooster)?|shoarma|d[oö]ner|kebab|bami|nasi|sushi|rijst(?:koek|koekje|velden|tafel)?|pasta|spaghetti|macaroni|soep(?:je|blik|bord)?|salade(?:s)?|kaas(?:boer|kop|handel|plak|winkel|soort)?|worst(?:en|je|maker|eet)?|frikandel(?:len)?|kroket(?:ten)?|bitterbal(?:len)?|gehaktbal(?:len)?|vlees(?:waren|snijder|etend|eter|industrie)?|biefstuk|bacon|spek|taart(?:je|jes|en)?|gebak(?:je|jes)?|koek(?:je|jes|ebakker)?|chocola(?:de|tje|tjes|debar|depasta|dereep)?|snoep(?:goed|je|jes|winkel|automaat|fabrikant)?|lolly(?:\'s|s)?|ijs(?:je|jes|beer|winkel|coman|machine|salon|bak)?|koffie(?:automaat|zetapparaat|boer|boon|bonen|beker|huis|drinken|kop|leut|molen|pauze|shop|vlek)?|espresso|cappuccino|thee(?:pot|zakje|tje)?|cola|pepsi|frisdrank(?:en|automaat)?|kok(?:s)?|koken|keuken(?:mes|tafel|prinses)?|recept(?:en)?|honger(?:ig|ige|nood)?|di[eë]et(?:en)?|calori(?:e|eën|en)|obesitas|overgewicht|slachthuis|slager(?:ij)?|supermarkt(?:en|keten)?|bakker(?:ij|s)?|groente(?:boer|winkel|n)?|banaan|bananen|aardbei(?:en)?|knoflook|taco(?:\'s|s)?|oester(?:s)?|beschuit(?:je)?|pannenkoek(?:en)?|pindakaas|honing|mayonaise|ketchup|mosterd|diner|lunch(?:en|pauze)?|ontbijt(?:en)?|barbecue|bbq|spruitjes|aardappel(?:s|en)?|ui|uien|paprika|meloen(?:en)?|tomaten|tomaat', 1.05],
            ['appel(?:s|moes)?|kip|menu', 0.6],
        ],
        'huisdier' => [
            ['hond(?:en|je|jes|enasiel|enbezitter|enbelasting|enpoep|endrol|enhok|envoer|enras|entrainer|enbeet|engevecht|enriem|enschool)?|pup(?:py|pies|s)?|poedel(?:s)?|rottweiler(?:s)?|pitbull(?:s)?|herdershond|schaapshond|teckel(?:s)?|labrador(?:s)?|bulldog(?:s)?|chihuahua(?:s)?|golden retriever|kat(?:ten|je|jes)?|poes(?:jes|je)?|poezen|kitten(?:s)?|konijn(?:en|tje|tjes|enkweker|enfokker|enhok)?|hamster(?:s|tje)?|cavia(?:s|tje)?|goudvis(?:sen|je)?|kanarie(?:s|piet)?|parkiet(?:en)?|papegaai(?:en)?|huisdier(?:en)?|dierenasiel|asiel(?:hond|kat)?|dierenwinkel|dierenarts(?:en)?|dierenbescherming|uitlaten|blaf(?:fen|te|t)|miauw(?:en|de)?|dog(?:s)?|cat(?:s)?|schoothondje', 1.3],
        ],
        'dieren' => [
            ['dier(?:en|entuin|entuinen|soort|soorten|envriend|envrienden|enrijk|enbeul|enleed|enbeschermers?|enwereld|elijk|elijke)?|koe(?:ien|ie|ienmest|ienvlaai)?|stier(?:en|engevecht)?|kalf|kalveren|paard(?:en|enbloem|enstal|envlees|je)?|pony(?:\'s|s)?|ezel(?:s|tje)?|varken(?:s|sfokker|sboer|sslachter|sslachting|skot|sstal|svlees|tje)?|biggen|biggetje(?:s)?|schaap(?:s|skooi|sscheerder|sherder)?|schapen(?:vlees|fokker|scheerder|wol|kudde)?|geit(?:en|je|jes|enbok|enmelk|enkaas)?|kip(?:pen|penhok|penboer|penren|penvlees)?|haan|hanen|eend(?:en|je|jes)?|gans|ganzen|zwaan|zwanen|ooievaar(?:s|spaar|snest)?|pingu[iï]n(?:s)?|vogel(?:s|tje|tjes|poep|pest|griep|kooi|nest|vlucht)?|duif|duiven|kraai(?:en)?|meeuw(?:en)?|spreeuw(?:en)?|arend(?:en)?|uil(?:en)?|slang(?:en|enbeet|engif)?|python(?:s)?|cobra(?:s)?|krokodil(?:len)?|alligator(?:s)?|haai(?:en|enaanval)?|walvis(?:sen)?|dolfijn(?:en)?|zeehond(?:en)?|vissen|vis(?:vangst|ser|kom|filet|graat|vijver)?|karper|zalm|tonijn|paling|schildpad(?:den)?|kikker(?:s)?|olifant(?:en|enpoep)?|leeuw(?:en|in)?|tijger(?:s)?|beer|beren|ijsbeer|panda(?:\'s|s)?|aap|apen|chimpansee(?:s)?|gorilla(?:\'s|s)?|orang-?oetan|wolf|wolven|vos|vossen|hert(?:en)?|eland(?:en)?|kangoeroe(?:s)?|koala(?:\'s|s)?|giraffe(?:n|s)?|neushoorn(?:s)?|nijlpaard(?:en)?|zebra(?:\'s|s)?|kameel|kamelen|muis|muizen|rat|ratten|eekhoorn(?:s|tjes)?|bever(?:s)?|egel(?:s)?|insect(?:en)?|spin|spinnen|wesp(?:en)?|bijen|mier(?:en)?|mug(?:gen)?|kakkerlak(?:ken)?|vlo|vlooien|slak(?:ken)?|worm(?:en)?|kwal(?:len)?|inktvis(?:sen)?|octopus(?:sen)?|kreeft(?:en)?|krab(?:ben)?|schelp(?:dier|dieren)?|boerderij(?:en)?|vee|veemarkt|bse|mkz|zoogdier(?:en)?|kalkoen(?:en)?|struisvogel|flamingo|pelikaan|zwaluw|ekster|kauw|mus|mussen|specht|reiger|gier|raaf|everzwijn|wild zwijn|re[eë]en|das|marters?|bunzing|fret(?:ten)?|lama|alpaca|bizons?|buffel|antilope|hyena|jachtluipaard|luipaard|panter|jaguar|poema|maki|baviaan|marmoset|walrus|orkas?|potvis|piranha|barracuda|kameleon|leguaan|gekko|hagedis|paddenstoel|tor|kever|vlinder|mot|rups(?:en)?|sprinkhaan|krekel|luis|luizen|teek|teken|bloedzuiger', 1.15],
        ],
        'drugs' => [
            ['drugs(?:dealer|deal|bezit|gebruik|gebruiker|handel|handelaar|smokkel|smokkelaar|test|verslaafd|verslaving|bende|hond|koerier|laboratorium|lab|politie|wereld|beleid|oorlog|toerisme|vrij|vrije)?|drug|wiet(?:plant|plantage|kweker|kwekerij|olie|roken|teelt)?|cannabis|marihuana|hasj(?:iesj)?|coffeeshop(?:s|houder|beleid)?|joint(?:s|je)?|blowen|blowt|blowde|coca[iï]ne|coke|xtc|ecstasy|hero[iï]ne|amfetamine(?:s)?|lsd|paddo(?:\'s|s)?|opium|crack|verslaafd(?:e|en)?|verslaving|narcotica|sigaret(?:ten|tenpeuk|tenrook|tenautomaat)?|sigaar|sigaren(?:winkel)?|tabak(?:swet|sindustrie|srook|sproducten)?|roken|roker(?:s)?|rookverbod|rookvrij(?:e)?|nicotine|peuk(?:en)?|asbak(?:ken)?|snuiven|snuift|overdosis|heroine|speed(?!-?dat)', 1.3],
        ],
        'politie' => [
            ['politie(?:agent|agente|agenten|bureau|auto|wagen|korps|woordvoerder|actie|cel|hond|man|vrouw|macht|onderzoek|post|rapport|rechter|toezicht|uniform|zone|chef|commissaris|inspecteur)?|agent(?:en|e)?|arrest(?:atie|eren|eerde|atieteam)?|gearresteerd|opgepakt|aangehouden|handboei(?:en)?|boei(?:en)?|dief|dieven|diefstal(?:len)?|gestolen|steelt|stelen|inbraak|inbreker(?:s)?|inbreken|overval(?:len|ler|lers)?|beroofd|beroving|zakkenroller(?:s)?|plunder(?:en|ing|aars)?|gevangenis(?:sen|straf|directeur|bewaarder|cel|muur)?|gevangene(?:n)?|celstraf|bajes|gedetineerde(?:n)?|cipier(?:s)?|ontsnapt(?:e|en)?|ontsnapping|vlucht(?:auto|poging)?|verdachte(?:n)?|crimineel|criminelen|criminaliteit|bende(?:lid|leden)?|maffia|gangster(?:s)?|fraude(?:ur|urs|zaak)?|oplicht(?:er|ers|ing)?|verduister(?:ing|d)?|witwas(?:sen)?|vandalisme|vandaal|vandalen|brandstichting|kidnap(?:pen|per|te)?|ontvoer(?:d|de|der|ders|ing)?|gijzel(?:aar|aars|ing|de)?|losgeld|vermist(?:e|en)?|spoorloos|boef|boeven|schurk|juwelier|police|thief|robber(?:s|y)?|jail|prison(?:er)?|in de cel|politiecel|opgesloten', 1.0],
        ],
        'recht' => [
            ['rechter(?:s|lijke|lijk)?|rechtbank(?:en)?|gerechtshof|hoge raad|justitie|officier van justitie|aanklag(?:en|er|ers)|aanklacht(?:en)?|aangeklaagd|vervolg(?:d|de|ing|en)?|veroordeel(?:d|de|en)|rechtszaak|rechtzaak|rechtszitting|proces(?:sen)?|vonnis(?:sen)?|uitspraak|jury|advocaat|advocaten|boete(?:s|bedrag)?|dwangsom|schadevergoeding|claim(?:s|t|de|en)?|aansprakelijk(?:heid)?|wet(?:ten|geving|boek|sovertreding)?|wetsvoorstel|verboden|verbod|straf(?:baar|blad|fe|fen|maatregel|rechter|vordering)?|taakstraf|tbs(?:-\p{L}+)?|dwangverpleging|illega(?:al|le)|rechtstaat|copyright|auteursrecht|patent(?:recht)?|court|judge|lawsuit|sue(?:s|d)?|banned|op de bon|bekeuring', 1.05],
        ],
        'geweld' => [
            ['schiet(?:partij|incident|en|t|geweer)?|neergeschoten|beschoten|schot(?:en)?\s+(?:in|op|door|gelost)|schotwond|kogel(?:s|regen|vrij)?|vuurwapen(?:s)?|pistool(?:s|schot)?|revolver(?:s)?|geweer|geweren|wapen(?:s|stok|handel|stilstand)?|messen|steekpartij|neergestoken|messteek|dolk|zwaard|bom(?:melding|men|aanslag|gordel|pakket)?|explosie(?:s|f|ven)?|ontplof(?:fing|te|fen|t)|granaat|granaten|moord(?:enaar|enaars|zaak|wapen|poging|lust)?|vermoord(?:e|de|en)?|doodslag|mishandel(?:d|de|ing|en)?|vechtpartij(?:en)?|knokpartij|geweld(?:dadig|dadige|sincident|smisdrijf)?|rellen|relschopper(?:s)?|martel(?:en|ing|de|aars?|tuig)?|onthoofd(?:e|de|ing|en)?|wurg(?:de|en|ing|slang)?|hak(?:t|te|ken)\s+in|bijl|honkbalknuppel|knuppel|kogelgaten|in elkaar geslagen|slaat\s+(?:met|op|zijn|haar|een|de|iemand)|schoot\s+(?:met|op|zijn|haar|een|de|zichzelf|hem|dood|neer)', 1.15],
        ],
        'dood' => [
            ['dood|doodt|dode(?:n)?|overleden|overlijdt|overleed|sterft|stierf|sterven|gestorven|lijk(?:en|zak|lucht|schouwing|wagen|kist|roof)?|begrafenis(?:sen|ondernemer|stoet)?|begraven|begraafplaats|graf(?:steen|kelder|zerk)?|graven|crematie|cremeren|gecremeerd|urn|rouw(?:stoet|dienst|kaart|kleding|wagens?)?|uitvaart(?:centrum|ondernemer|verzekering)?|doodskist(?:en)?|zelfmoord(?:poging|enaar|site|pact|bom)?|su[iï]cide|euthanasie|doodstraf|executie(?:s)?|ge[eë]xecuteerd|elektrocutie|ge[eë]lektrocuteerd|gestikt|stik(?:te|ken|dood)|verdronk(?:en)?|verdrink(?:ing|t|en)?|om het leven|levensbe[eë]indiging|fata(?:al|le)|dodelijk(?:e)?|autopsie|mortuarium|funeral|dead|death|died|killed|doodsoorzaak|doodgebeten|doodgereden|doodgeschoten|doodgeslagen|doodgevallen', 1.15],
        ],
        'gezondheid' => [
            ['ziekenhuis(?:zen|opname|directeur|bed)?|arts(?:en)?|dokter(?:s)?|chirurg(?:en|ie|isch)?|verpleeg(?:ster|kundige|huis|personeel)?|pati[eë]nt(?:en)?|medisch(?:e)?|medicijn(?:en)?|pil|pillen|tablet(?:ten)?|operatie(?:s|kamer|tafel)?|transplantatie|tumor(?:en)?|kanker(?:pati[eë]nt|onderzoek|verwekkend)?|leukemie|aids|hiv|sars|griep(?:epidemie|prik|golf)?|bacteri(?:e|eën|en)|infectie(?:s|ziekte)?|vaccin(?:atie|s)?|injectie(?:s|naald)?|bloed(?:bad|groep|onderzoek|transfusie|vat|vergiftiging|druk|neus|spoor|vlek)?|hartaanval|hartstilstand|hartslag|hersenschudding|hersenen|hersenschade|hersencel(?:len)?|coma|flauwval(?:len|t)|flauwgevallen|misselijk(?:heid)?|botbreuk(?:en)?|verwond(?:e|de|en|ing|ingen)?|brandwond(?:en)?|hechting(?:en)?|blind(?:e|en|heid)?|doof(?:heid)?|gehandicapt(?:e|en)?|rolstoel(?:en)?|prothese(?:s)?|kunstgebit|tandarts(?:en)?|zwanger(?:e|schap)?|bevalling|beval(?:len|t)|abortus|tweeling(?:en)?|drieling|psychiat(?:er|rische|risch|rie)?|therapie|depressi(?:e|ef|eve)|slapeloos(?:heid)?|snurk(?:en|er)?|allergi(?:e|sch)?|hoofdpijn|ambulance(?:s|chauffeur)?|ziekenwagen|ehbo|reanimatie|dna-?(?:onderzoek|test|profiel)?|orgaandonor|organen|nier(?:en)?|long(?:ziekte|en|ontsteking)?|amputatie|geamputeerd|artritis|alzheimer|parkinson|suikerziekte|diabetes|liposuctie|borstvergroting|botox|cosmetische|ziekte(?:s|verwekker)?|genezen|ziek(?:e|en)?|gezond(?:heid|heidszorg)?', 1.0],
        ],
        'auto' => [
            ['auto(?:\'s|s|bus|branche|deur|dief|diefstal|fabrikant|gordel|handel|handelaar|industrie|koper|merk|monteur|motor|ongeluk|ongeval|park|pech|race|rijden|rijder|rit|schade|sleutel|sloper|slot|spiegel|stoel|test|tunnel|verhuur|verkeer|verkoper|verzekering|wasserette|weg|wrak)?|automobilist(?:en)?|wagen(?:s)?|personenwagen|bestuurder(?:s)?|bestuurster|chauffeur(?:s)?|rijbewijs|rijles|rijexamen|snelweg(?:en)?|autobahn|verkeer(?:s)?|verkeersbord(?:en)?|verkeerslicht(?:en)?|verkeersongeluk|verkeersongeval|verkeersregels|rotonde|kruispunt|file(?:s)?|ongeluk(?:ken|je)?|aanrijding(?:en)?|botsing(?:en)?|gebotst|geramd|overreden|frontaal|vrachtwagen(?:s|chauffeur)?|truck(?:s|er)?|bus(?:sen|chauffeur|halte|lijn|reiziger)?|taxi(?:chauffeur|bedrijf|s)?|tractor|trekker|motorrijder(?:s)?|motorfiets|scooter(?:s)?|brommer(?:s)?|bromfiets(?:er)?|fiets(?:en|er|ers|pad|stalling|bellen|bel)?|parkeer(?:boete|plaats|garage|meter|probleem|ruimte|vak|verbod)?|parkeren|benzine(?:pomp|station|prijs)?|tanken|tankstation|diesel|snelheid(?:sovertreding|scontrole|slimiet|srecord)?|flitspaal|flitspalen|te hard(?:\s+rijden)?|rijontzegging|rijdt|rijden|reed|car|cars|driver|traffic|accident|highway|bike|bicycle', 1.05],
        ],
        'vliegtuig' => [
            ['vliegtuig(?:en|je|ongeluk|ongeval|ramp|tickets?|maatschappij|kaper|kaping|stoel|toilet|passagiers?)?|vliegveld(?:en)?|luchthaven(?:s)?|schiphol|piloot|piloten|stewardess(?:en)?|cabine|passagier(?:s)?|vlucht(?:nummer|tijd|eling|elingen)?|landingsbaan|noodlanding|neergestort|neerstorten|crash(?:te|en|t)?|luchtvaart(?:maatschappij|sector|industrie|verkeer)?|klm|boeing|airbus|helikopter(?:s)?|parachut(?:e|es|ist|eren)|luchtballon|luchtruim|vliegenier|vliegreis|vliegmaatschappij|vliegverkeer|trein(?:en|reis|reiziger|conducteur|verkeer|ongeluk|station)?|ns|spoor(?:weg|baan|lijn|overgang)?|tram(?:s)?|metro(?:station|lijn|trein)?|veerboot|cruiseschip|schip|schepen|kapitein|vakantie(?:ganger|oord|park|reis|s|tijd|bestemming)?|toerist(?:en|isch|ische)?|toerisme|hotel(?:s|kamer|gast|personeel|keten)?|camping|paspoort(?:en)?|douane|grenspost|airline|airport|flight|plane|pilot|cockpit|landde|opstijgen', 1.2],
        ],
        'tech' => [
            ['internet(?:site|provider|gebruiker|gebruikers|verbinding|café|bedrijf|adres|pagina|verkeer|winkels?|criminaliteit|veiling|bankieren|koppeling|aansluiting|tijd|wereld)?|website(?:s)?|web(?:pagina|winkel|cam|log|logs|master|designer|site|surfen|adres)?|online|www|computer(?:s|spel|spelletje|spelletjes|scherm|virus|kraker|netwerk|programma|winkel|bedrijf|branche|systeem|gebruiker|nerd|chip|beeldscherm|muis|schijf|toetsenbord|tijd)?|pc(?:\'s|s)?|laptop(?:s)?|software(?:bedrijf|gigant|pakket|producent)?|hardware|microsoft|windows\s*(?:95|98|2000|xp|me|nt|vista)?|linux|apple|macintosh|ipod|google|yahoo|msn|hotmail|e-?mail(?:s|en|bericht|adres|tje|tjes)?|spam(?:mer|mers|berichten|mail)?|computervirus|hacker(?:s)?|hack(?:en|te|t|aanval)?|server(?:s)?|browser(?:s)?|netscape|firefox|explorer|tweakers|download(?:en|s|t)?|upload(?:en|s)?|mp3(?:\'s|s)?|napster|kazaa|p2p|cd-?rom|dvd(?:\'s|s|speler)?|diskette(?:s)?|toetsenbord|webcam(?:s)?|digitaal|digitale|game(?:s|r|rs|console|cube)?|playstation|xbox|nintendo|game\s*boy|pac-?man|doom|quake|cyber(?:space|crime|aanval)?|domeinnaam|domeinnamen|blogger|weblog|chat(?:ten|room|box)?|forum|ict|ibm|intel|amd|sony|compuserve|provider|breedband|adsl|modem|floppy|printer|scanner|usb', 1.15],
        ],
        'telecom' => [
            ['gsm(?:\'s|s|etje|bedrijf|netwerk|provider|mast|abonnement)?|mobiel(?:tje|tjes|e\s+telefoon)?|sms(?:\'en|\'je|\'jes|en|je|jes|bericht|berichten|dienst|verkeer|wedstrijd)?|mms(?:\'en|bericht)?|telefoon(?:cel|nummer|lijn|kaart|gesprek|rekening|maatschappij|bedrijf|toestel|verbinding|verkeer|dienst|mast|hokje)?|telecom(?:bedrijf|gigant|municatie|sector)?|bellen|beltoon|beltonen|ringtone(?:s)?|nokia|ericsson|siemens|motorola|kpn|vodafone|t-?mobile|telfort|voicemail|zendmast|satelliet(?:en)?|radio(?:zender|programma|station|dj|luisteraars|golven|frequentie|uitzending|schotel)?|fm-?(?:frequentie|zender|band)?|ether(?:frequentie|frequenties|piraat)?', 1.25],
        ],
        'muziek' => [
            ['muziek(?:industrie|zender|festival|concert|instrument|winkel|video|clip|stuk|groep|nummer|liefhebber|blad|programma|prijs|rechten|carrière)?|lied(?:je|jes)?|zanger(?:es|essen|s)?|popband|rockband|boyband|band(?:lid|leden)?|rock(?:groep|muziek|ster|concert|festival)?|pop(?:muziek|groep|ster|concert|festival|podium|idool)?|rap(?:per|pers|muziek)?|hip-?hop|heavy metal|punk(?:band|er)?|techno|house(?:muziek|party|feest)?|dj(?:\'s|s)?|concert(?:en|zaal|kaartje)?|festival(?:s|terrein)?|lowlands|pinkpop|parkpop|album(?:s)?|cd(?:\'s|s)?|hitlijst|top\s*40|eurovisie|songfestival|gitaar|piano|drummer|viool|orkest|karaoke|eminem|britney(?:\s+spears)?|kylie(?:\s+minogue)?|madonna|michael jackson|elvis|beatles|rolling stones|metallica|spice girls|robbie williams|music|singer|song(?:s)?|onedayfly|marco borsato|hazes|musicus|muzikant(?:en)?|componist|dirigent|opera|symfonie', 1.2],
        ],
        'film' => [
            ['film(?:s|ster|wereld|industrie|producent|maker|makers|rol|set|opname|opnamen|ploeg|titel|trailer|festival|avond|kijker|kijkers|zaal|theater|crew)?|bioscoop(?:bezoek|bezoeker|bezoekers|zaal|kaartje|publiek)?|acteur(?:s)?|actrice(?:s)?|regisseur(?:s)?|hollywood|oscar(?:s|uitreiking)?|harry potter|lord of the rings|star wars|james bond|disney|televisie(?:programma|zender|serie|show|scherm|toestel|station|kijker|kijkers|reclame|omroep|ploeg|maker|optreden|actrice|presentator|ster|wereld)?|tv-?(?:programma|zender|serie|show|scherm|toestel|station|kijker|kijkers|reclame|omroep|presentator|ster|persoonlijkheid|crew|optreden|kijkende)?|tv|omroep(?:en|wereld)?|bnn|rtl\s*\d?|sbs\s*\d?|nos|tros|vara|eo|veronica|canal\+|talpa|presentator|presentatrice|talkshow|soap(?:serie|acteur|actrice)?|gtst|big brother|idols|expeditie robinson|oprah|simpsons|sesamstraat|south\s*park|komiek|cabaretier|beroemd(?:heid|heden)?|celebrity|glamour|roddel(?:blad|pers|rubriek)?|movie(?:s)?|cinema|actor|actress|bn\'ers?', 1.1],
        ],
        'politiek' => [
            ['politiek(?:e|us|i)?|politic(?:us|i)?|minister(?:s|ie|president|raad)?|premier(?:s)?|kabinet(?:sformatie)?|regering(?:s|en|spartij|sleider)?|tweede kamer|eerste kamer|kamerlid|kamerleden|parlement(?:air|aire|sgebouw|sverkiezingen)?|verkiezing(?:en|scampagne|sprogramma|sdebatten|sbelofte)?|stembus|stemmen|kiezer(?:s)?|politieke partij|pvda|vvd|cda|d66|groenlinks|lpf|christenunie|sgp|fortuyn|balkenende|zalm|donner|verdonk|de hoop scheffer|president(?:s|ieel|skandidaat|sverkiezing)?|bush|clinton|blair|chirac|schr[oö]der|poetin|berlusconi|fidel castro|burgemeester(?:s)?|wethouder(?:s)?|gemeenteraad|gemeente(?:huis|bestuur|ambtenaar|beleid)?|belasting(?:dienst|betaler|geld|voordeel|aanslag)?|ambtena(?:ar|ren)|koningin|koning|beatrix|willem-?alexander|m[aá]xima|prins(?:es)?|koninklijk(?:e|huis)?|oranjes|monarchie|verenigde naties|vn|brussel|referendum|senator|gouverneur|staatssecretaris|parlement|fractie|oppositie|coalitie|democratie|dictator|communis(?:t|ten|me)', 1.05],
        ],
        'oorlog' => [
            ['oorlog(?:s|en|sgeweld|sverklaring|smisdaad|smisdadiger|sdreiging|sschip|sgebied|sfilm|sretoriek|szucht)?|leger(?:basis|leiding|onderdeel|voertuig|truck|helikopter|kantine|uniform|kamp)?|solda(?:at|ten)|militair(?:e|en)?|troepen(?:macht)?|irak(?:i|e|ese|ezen)?|saddam|hussein|afghanistan|taliban|bin laden|osama|al-?qa[iï]da|terreur(?:aanval|daad|organisatie|dreiging|groep|netwerk|verdachte|actie)?|terroris(?:t|ten|me|tisch|tische)?|aanslag(?:en)?|11 september|9\/11|wtc|pentagon|navo|nato|raket(?:ten|aanval|schild|lancering)?|kruisraket|tank(?:s)?|gevechtsvliegtuig(?:en)?|kernwapen(?:s)?|atoombom(?:men)?|massavernietiging|anthrax|miltvuur|guerilla|krijgsgevangen(?:e|en)?|invasie|bezetting|bombard(?:ement|eren|eerde)?|war|army|soldier(?:s)?|military|terror|schuilkelder|luchtaanval|handgranaat|mijnenveld|landmijn', 1.25],
        ],
        'geld' => [
            ['geld(?:zorgen|probleem|problemen|zaken|schieter|bedrag|stroom|automaat|koffer|zak|machine|lade|schaarste)?|euro(?:biljet|munt|zone|\'s)?|gulden(?:s)?|dollar(?:s)?|miljonair(?:s)?|miljardair(?:s)?|rijkdom|rijkste|loterij(?:en)?|staatsloterij|lotto|jackpot|casino(?:s)?|gok(?:ken|ker|kers|automaat|schuld|verslaafd|kantoor)?|poker(?:en)?|blackjack|veiling(?:huis|site|en)?|ebay|failliet|faillissement|salaris(?:sen|verhoging)?|loon(?:strook|sverhoging)?|inkomen|pensioen(?:en|fonds|trekker|leeftijd)?|aow|uitkering(?:en)?|beloning|beurs(?:koers|handel|genoteerd|krach)?|aandelen|economi(?:e|sch|sche)|recessie|inflatie|rente(?:percentage)?|spaar(?:geld|rekening|boekje|bank|varken)?|hypotheek|lening(?:en)?|bankrekening|bankpas|rabobank|abn\s*amro|ing\s*bank|bankier(?:s)?|pinautomaat|cash|fruitautomaat|winst(?:uitkering|cijfer)?|miljoenenprijs|miljoenenjackpot|prijsvraag|money|lottery|millionaire|bestseller|bankbiljet|munten|valuta|kassa|supermarkt|winkelketen|betaald|betalen', 0.95],
        ],
        'religie' => [
            ['kerk(?:dienst|gebouw|hof|klok|toren|bestuur|elijk|elijke|genootschap|gang|ganger|bezoeker|leider|muziek|orgel)?|paus(?:elijk|elijke)?|vaticaan|bisschop(?:pen)?|kardinaal|pastoor|priester(?:s)?|dominee|monnik(?:en)?|non(?:nen)?|klooster|kathedraal|god|jezus|christus|christen(?:en|dom|lijk)?|bijbel(?:s|tekst|studie)?|heilige|heilig(?:dom|en)?|gebed(?:en)?|bidden|islam(?:iet|ieten|itisch|itische)?|moslim(?:s)?|moskee(?:ën|en)?|koran|allah|imam|ramadan|jood(?:se)?|joden|joods|synagoge|boeddha|boeddhis(?:t|me|tisch)?|hindoe(?:s|ïsme|isme)?|sekte(?:s|lid|leden)?|duivel(?:s|uitdrijving)?|satan(?:ist|isch)?|hel|hemel(?:poort)?|engel(?:en)?|kerst(?:mis|man|boom|kaart|feest|diner|dagen)?|pasen|paashaas|pope|church|priest|religion|geloof|gelovig(?:e|en)?|zonde(?:n|aar)?|biecht|preek|kapel|altaar|missionaris|atheïst|zondvloed|sinterklaas|zwarte piet', 1.2],
        ],
        'liefde' => [
            ['liefde(?:sleven|srelatie|slied|sbrief|sverklaring|spaar|sconcurrent)?|verliefd(?:e|en|heid)?|trouwen|trouwt|trouwde|trouwfeest|trouwring|trouwjurk|getrouwd|huwelijk(?:s|en|sreis|saanzoek|scadeau|snacht|sfeest|sbootje|spartner|scrisis)?|bruiloft(?:en|sgast)?|bruid(?:spaar|ejurk|egom|smeisje)?|echtgeno(?:ot|te|ten)|echtscheiding|scheiding(?:szaak)?|relatie(?:s|therapie|probleem|problemen|crisis)?|verloofd(?:e)?|aanzoek|valentijn(?:sdag)?|dating(?:site|bureau|dienst)?|speed-?dat(?:e|en|ing)|afspraakje|zoen(?:en|de|t|partij)?|kussen|kus(?:je|jes)?|flirt(?:en|te)?|vreemdgaan|vreemdging|overspel|minnaar|minnares|vrijer|hartzeer|roos|rozen|wedding|marry|marriage|divorce|romance|romantic|romantisch(?:e)?|cupido|ex-?(?:vrouw|man|vriend|vriendin|geliefde|echtgenoot|echtgenote|partner)', 1.15],
        ],
        'familie' => [
            ['baby(?:\'s|s|tje|kamer|voeding|kleding|wagen|doekjes|box|zitje|boom|sitten|sitter)?|zuigeling|pasgeboren|peuter(?:s|speelzaal|tje)?|kleuter(?:s|school|klas)?|kind(?:eren|ertijd|erkamer|erfeest|ermishandeling|erbijslag|erwagen|eropvang|erbescherming|erspel|erboek|erserie|erprogramma|je)?|jongetje(?:s)?|puber(?:s|teit)?|tiener(?:s|moeder|zwangerschap|meisje|jongen|jaren)?|zoon(?:tje|s)?|dochter(?:tje|s)?|moeder(?:s|dag|melk|liefde|schoot|tje)?|vader(?:s|dag|schap|land)?|ouders|gezin(?:nen|sleven|sauto|slid)?|familie(?:lid|leden|feest|bedrijf|drama|graf|reünie|bezoek)?|broer(?:tje|s)?|zus(?:je|jes|sen)?|grootouders|opa(?:\'s|s)?|oma(?:\'s|s)?|bejaarde(?:n|nhuis|ntehuis|nsoos|ncentrum)?|hoogbejaard(?:e)?|senioren|verzorgingshuis|school(?:plein|tijd|bank|bord|tas|reis|feest|kinderen|directeur|gebouw|krant|meester|juf|verlater|verlaters|uniform|week)?|basisschool|middelbare school|scholier(?:en)?|leerling(?:en)?|leraar|lerares|docent(?:en|e)?|juf|meester|examen(?:s|resultaat|feest)?|diploma(?:uitreiking)?|kinderdagverblijf|cr[eè]che|oppas|zwangerschap|geboorte|kraam(?:zorg|vrouw|kamer)|stief(?:vader|moeder|zoon|dochter)|schoon(?:vader|moeder|ouders|zoon|dochter)|kleinkind(?:eren)?|bruidspaar|weduwe|weduwnaar', 0.95],
        ],
        'wetenschap' => [
            ['wetenschap(?:per|pers|pelijk|pelijke)?|laboratorium|lab|experiment(?:en|eel|eren)?|uitvinding(?:en)?|uitvinder(?:s)?|ruimte(?:vaart|station|schip|pak|wandeling|onderzoek|vlucht|capsule|afval|wezen|reiziger)?|nasa|esa|astronaut(?:en)?|kosmonaut(?:en)?|planeet|planeten|mars|maan(?:landing|wagentje|steen|basis)?|heelal|sterrenkunde|astronoom|astronomen|telescoop|komeet|astero[iï]de|ufo(?:\'s|s)?|alien(?:s)?|buitenaards(?:e)?|graancirkel(?:s)?|grascirkel(?:s)?|klonen|kloon|kloning|genetisch(?:e)?|fossiel(?:en)?|dinosaur(?:us|iër|ussen)?|archeolo(?:og|gen|gie|gisch)?|prehistori(?:e|sch|sche)?|neanderthaler(?:s)?|oermens(?:en)?|evolutie(?:theorie)?|natuurkunde|scheikunde|biolo(?:og|gen|gie)|onderzoeksteam|onderzoeker(?:s)?|universiteit(?:en)?|professor(?:en)?|robot(?:s|arm|ica)?|science|scientist|space|discovery|nobelprijs|wetenschappelijk|mir', 1.05],
            ['onderzoek|studie', 0.5],
        ],
        'weer' => [
            ['weerbericht|regen(?:bui|buien|boog|jas|pijp|water|druppel|achtig|woud|val)?|sneeuw(?:storm|val|pop|bal|bui|vlok|ketting|ruimer|lawine)?|hagel(?:bui|steen|stenen|storm)?|ijzel|storm(?:achtig|schade|wind|vloed|bui|waarschuwing)?|orkaan|orkanen|tornado(?:\'s|s)?|tyfoon|wervelwind|onweer(?:sbui|sklap|sfront)?|bliksem(?:inslag|schade|flits)?|donder(?:bui|klap|slag)?|hittegolf|hitte(?:record)?|tropisch(?:e)?|vorst(?:schade|periode)?|overstroming(?:en)?|wateroverlast|dijk(?:doorbraak|en)?|tsunami|aardbeving(?:en)?|vulkaan(?:uitbarsting)?|lawine(?:s)?|droogte|bosbrand(?:en)?|brandweer(?:man|mannen|kazerne|auto|wagen|korps|commandant)?|brand(?:je|haard|alarm|schade|veiligheid|wacht|weerman)?|vlam(?:men|menzee)?|milieu(?:vervuiling|organisatie|activist|minister|ramp|probleem)?|klimaat(?:verandering|conferentie)?|broeikas(?:effect|gas)?|vervuiling|giftig(?:e)?|kernreactor|kerncentrale|kernafval|straling|radioactief|radioactieve|weather|storm|flood|earthquake|zonnig(?:e)?|zonneschijn|wolk(?:en|breuk)?|mist(?:ig)?|windkracht|temperatuur|graden\s+celsius|celsius|opwarming', 1.15],
        ],
        'toilet' => [
            ['toilet(?:ten|papier|pot|bril|bezoek|gebouw|deur|hokje|juffrouw|blok|borstel|rol)?|wc(?:\'s|s|-papier|-bril|-pot|-rol|-deur|-hokje|-eend|-gedrag|-juffrouw)?|plee|urinoir(?:s)?|poep(?:en|t|de|doos|vlek|pakket|brief|hoop)?|stront|ontlasting|stoelgang|diarree|drol(?:len)?|schijt(?:en|t)?|mest(?:put|tank|kelder|silo|injectie|hoop|berg)?|plas(?:sen|t|pot|pauze|zuil|hoek|plek)?|urine(?:ren|monster|geur)?|kots(?:en|t|te|bak|zak|zakje)?|kostzakje|braken|braaksel|overgeven|scheet(?:jes)?|scheten|winderig(?:heid)?|boer(?:en)?\s+(?:laten|wedstrijd)|stank(?:overlast)?|stink(?:t|en|ende|erd|bom|dier|kaas)?|riool(?:buis|water|put|rat|stelsel|lucht)?|doorspoel(?:en|t)?|luier(?:s|uitslag)?|tampon(?:s)?|maandverband|snot(?:ter|tebel|neus)?|neuspeuter(?:en|aar)?|incontinent(?:ie)?|spuug|spugen|sanitair|chemisch toilet|dixie|septictank|uitwerpsel(?:en)?', 1.25],
        ],
        'ballenbak' => [
            ['ballenbak(?:kers|net|redactie|bal|bezoekers|versie|site|server|forum|layout|shirt)?|dimarceau|snader|krachtterm(?:en|lijst)?|onderschrift(?:en|foto)?|balbeque|onformatie|ponatie(?:s)?|poneer(?:t|de|den)|discuzeur(?:en|sessie)?|nonfo|ballenbak\.net', 1.9],
        ],
    ];

    $compiled = [];
    foreach ($raw as $key => $entries) {
        $compiled[$key] = [];
        foreach ($entries as [$pattern, $weight]) {
            $compiled[$key][] = [
                '/(?<![\p{L}\p{N}])(?:' . $pattern . ')(?![\p{L}\p{N}])/iu',
                $weight,
            ];
        }
    }

    return $compiled;
}

/**
 * Verwijder BBCode, URL's en misleidende uitdrukkingen voor zuivere topic-detectie.
 */
function topic_strip_noise(string $text): string
{
    $clean = preg_replace('/\[(?:url|img|imgl|imgr|mailto)(?:=[^\]]*)?\].*?\[\/(?:url|img|imgl|imgr|mailto)\]/isu', ' ', $text) ?? $text;
    $clean = preg_replace('/\[[^\]]*\]/u', ' ', $clean) ?? $clean;
    $clean = preg_replace('#https?://\S+#iu', ' ', $clean) ?? $clean;
    $clean = preg_replace('#www\.\S+#iu', ' ', $clean) ?? $clean;
    $clean = preg_replace('/\bbroodje\s+aap\b/iu', ' ', $clean) ?? $clean;
    $clean = preg_replace('/\bop\s+schoot\b/iu', ' ', $clean) ?? $clean;
    return $clean;
}

/**
 * Classificeer een nieuwsbericht en geef de volledige scoringsdetails terug.
 *
 * Weging:
 * - Elke match in de kop (`kop`): 4,5 punten × regelgewicht.
 * - Elke match in de broodtekst (`nieuws`): 1,0 punt × regelgewicht (max. 15 matches per regel,
 *   zodat lange citaten een artikel niet overnemen, maar bij gemengde onderwerpen zoals seks + alcohol
 *   bepaalt het aantal relevante woorden wél het winnende icoontje).
 * - Bestaande `nieuws.afb` hint (indien passend): +3,0 bonus.
 *
 * @return array{icoon: string, score: float, scores: array<string, float>}
 */
function classify_news_topic_details(string $title, string $body = '', ?string $afb = null): array
{
    $cleanTitle = topic_strip_noise($title);
    $cleanBody = $body !== '' ? topic_strip_noise($body) : '';

    $scores = [];
    foreach (topic_icon_rules() as $key => $entries) {
        $score = 0.0;
        foreach ($entries as [$regex, $weight]) {
            $tCount = $cleanTitle !== '' ? (int) preg_match_all($regex, $cleanTitle) : 0;
            $bCount = $cleanBody !== '' ? (int) preg_match_all($regex, $cleanBody) : 0;
            if ($tCount > 0 || $bCount > 0) {
                $score += ($tCount * 4.5 + min($bCount, 15) * 1.0) * $weight;
            }
        }
        if ($score > 0.0) {
            $scores[$key] = round($score, 2);
        }
    }

    static $afbHintMap = [
        'bier' => 'bier',
        'borsten' => 'seks',
        'bobbit' => 'seks',
        'voetbal' => 'voetbal',
        'banaan' => 'eten',
    ];
    $afbKey = strtolower(trim((string) ($afb ?? '')));
    if ($afbKey !== '' && isset($afbHintMap[$afbKey])) {
        $hint = $afbHintMap[$afbKey];
        $scores[$hint] = round(($scores[$hint] ?? 0.0) + 3.0, 2);
    }

    arsort($scores);
    $topKey = 'algemeen';
    $topScore = 0.0;
    if (!empty($scores)) {
        $firstKey = array_key_first($scores);
        if ($scores[$firstKey] >= 1.0) {
            $topKey = $firstKey;
            $topScore = $scores[$firstKey];
        }
    }

    return [
        'icoon' => $topKey,
        'score' => $topScore,
        'scores' => $scores,
    ];
}

/**
 * Snelle wrapper die alleen de gekozen icoon-key teruggeeft.
 */
function classify_news_topic(string $title, string $body = '', ?string $afb = null): string
{
    return classify_news_topic_details($title, $body, $afb)['icoon'];
}

/**
 * Render een onderwerp-icoon (O(1) array-lookup naar een scherpe 16×16 inline SVG).
 */
function render_topic_icon(string $iconKey): string
{
    $defs = topic_icon_definitions();
    $key = isset($defs[$iconKey]) ? $iconKey : 'algemeen';
    [$label, $svgBody] = $defs[$key];

    return sprintf(
        '<svg class="bb-topic-icon" width="16" height="16" viewBox="0 0 16 16" role="img" aria-label="%s" title="%s">%s</svg>',
        e($label),
        e($label),
        $svgBody
    );
}

/**
 * Controleer eenmalig per request of de kolom `icoon` al in `nieuws` en `archief_nieuws` bestaat.
 * Zo blijft de site ook zonder voorafgaande migratie volledig foutloos werken.
 */
function news_icoon_column_exists(): bool
{
    static $exists = null;
    if ($exists !== null) {
        return $exists;
    }

    try {
        $pdo = db();
        $r1 = $pdo->query("SHOW COLUMNS FROM nieuws LIKE 'icoon'")->fetch();
        $r2 = $pdo->query("SHOW COLUMNS FROM archief_nieuws LIKE 'icoon'")->fetch();
        $exists = (bool) ($r1 && $r2);
    } catch (Throwable) {
        $exists = false;
    }

    return $exists;
}

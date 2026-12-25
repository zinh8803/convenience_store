export type ProductVisualKind =
  | 'bento_teriyaki'
  | 'bento_beef'
  | 'onigiri'
  | 'banh_mi'
  | 'water_bottle'
  | 'orange_juice'
  | 'iced_coffee'
  | 'tea_pack6'
  | 'tuna_can'
  | 'ramen_bowl'
  | 'milk_carton'
  | 'flan_duo'
  | 'wet_wipes'
  | 'batteries'
  | 'editorial_lunch'
  | 'editorial_morning'
  | 'editorial_fefo'

function encodeSvg(svg: string): string {
  return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`
}

export function createProductIllustration(
  kind: ProductVisualKind,
  codeLabel: string,
): string {
  const safeCode = codeLabel
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')

  let bg = '#F4F5F7'
  let illustration = ''

  switch (kind) {
    case 'bento_teriyaki':
      bg = '#F5F4F0'
      illustration = `
        <rect x="76" y="64" width="248" height="156" rx="18" fill="#1F2937" />
        <rect x="86" y="74" width="228" height="136" rx="12" fill="#374151" />
        <rect x="94" y="82" width="110" height="120" rx="8" fill="#FAF8F5" />
        <circle cx="132" cy="122" r="3.5" fill="#1F2937" />
        <circle cx="148" cy="134" r="3.5" fill="#1F2937" />
        <circle cx="164" cy="118" r="3.5" fill="#1F2937" />
        <circle cx="142" cy="150" r="3.5" fill="#1F2937" />
        <rect x="212" y="82" width="94" height="72" rx="8" fill="#292524" />
        <rect x="220" y="92" width="78" height="18" rx="7" fill="#B45309" />
        <rect x="220" y="114" width="78" height="18" rx="7" fill="#92400E" />
        <rect x="224" y="135" width="70" height="12" rx="5" fill="#D97706" />
        <rect x="212" y="160" width="94" height="42" rx="8" fill="#292524" />
        <circle cx="234" cy="181" r="13" fill="#15803D" />
        <circle cx="252" cy="181" r="11" fill="#16A34A" />
        <rect x="272" y="169" width="24" height="24" rx="5" fill="#FACC15" />
      `
      break

    case 'bento_beef':
      bg = '#F6F3EF'
      illustration = `
        <rect x="76" y="64" width="248" height="156" rx="18" fill="#1C1917" />
        <rect x="90" y="78" width="112" height="128" rx="10" fill="#FFFBEB" />
        <circle cx="146" cy="142" r="34" fill="#FFFFFF" />
        <circle cx="146" cy="142" r="16" fill="#F59E0B" />
        <rect x="210" y="78" width="100" height="128" rx="10" fill="#292524" />
        <rect x="222" y="92" width="26" height="24" rx="5" fill="#78350F" />
        <rect x="254" y="96" width="26" height="24" rx="5" fill="#92400E" />
        <rect x="226" y="124" width="26" height="24" rx="5" fill="#92400E" />
        <rect x="258" y="128" width="24" height="22" rx="5" fill="#78350F" />
        <circle cx="236" cy="174" r="10" fill="#DC2626" />
        <circle cx="264" cy="174" r="10" fill="#16A34A" />
      `
      break

    case 'onigiri':
      bg = '#F2F5F3'
      illustration = `
        <path d="M200 58 L286 202 Q292 214 278 214 L122 214 Q108 214 114 202 Z" fill="#FFFFFF" stroke="#D1D5DB" stroke-width="3" />
        <circle cx="200" cy="126" r="20" fill="#FB7185" opacity="0.85" />
        <rect x="156" y="152" width="88" height="62" rx="4" fill="#111827" />
        <rect x="166" y="164" width="68" height="18" rx="3" fill="#0B5D46" />
        <line x1="176" y1="173" x2="224" y2="173" stroke="#FFFFFF" stroke-width="2.5" />
      `
      break

    case 'banh_mi':
      bg = '#F7F4EE'
      illustration = `
        <ellipse cx="200" cy="150" rx="108" ry="42" fill="#D97706" />
        <ellipse cx="200" cy="144" rx="102" ry="35" fill="#F59E0B" />
        <path d="M120 144 Q200 120 280 144" stroke="#FEF3C7" stroke-width="8" stroke-linecap="round" fill="none" />
        <line x1="146" y1="126" x2="162" y2="148" stroke="#B45309" stroke-width="4" stroke-linecap="round" />
        <line x1="192" y1="122" x2="208" y2="144" stroke="#B45309" stroke-width="4" stroke-linecap="round" />
        <line x1="238" y1="126" x2="254" y2="148" stroke="#B45309" stroke-width="4" stroke-linecap="round" />
        <rect x="116" y="156" width="168" height="44" rx="8" fill="#FAF5EB" stroke="#E5E0D5" stroke-width="2" />
      `
      break

    case 'water_bottle':
      bg = '#F1F5F8'
      illustration = `
        <rect x="178" y="44" width="44" height="18" rx="4" fill="#0284C7" />
        <path d="M174 62 L226 62 L240 94 L240 222 Q240 232 230 232 L170 232 Q160 232 160 222 L160 94 Z" fill="#E0F2FE" stroke="#BAE6FD" stroke-width="3" />
        <rect x="160" y="122" width="80" height="54" fill="#0284C7" />
        <rect x="172" y="136" width="56" height="8" rx="4" fill="#FFFFFF" />
        <rect x="180" y="150" width="40" height="6" rx="3" fill="#BAE6FD" />
      `
      break

    case 'orange_juice':
      bg = '#F8F4EE'
      illustration = `
        <rect x="176" y="46" width="48" height="18" rx="4" fill="#15803D" />
        <rect x="156" y="68" width="88" height="162" rx="22" fill="#FB923C" />
        <rect x="156" y="116" width="88" height="68" fill="#FFFBEB" />
        <circle cx="200" cy="150" r="18" fill="#F97316" />
        <path d="M200 132 L212 122" stroke="#15803D" stroke-width="4" stroke-linecap="round" />
      `
      break

    case 'iced_coffee':
      bg = '#F5F3F0'
      illustration = `
        <line x1="214" y1="36" x2="198" y2="82" stroke="#0B5D46" stroke-width="7" stroke-linecap="round" />
        <path d="M148 82 Q200 54 252 82 Z" fill="#E5E7EB" stroke="#D1D5DB" stroke-width="2" />
        <rect x="144" y="80" width="112" height="10" rx="5" fill="#D1D5DB" />
        <path d="M150 90 L250 90 L236 226 Q235 234 226 234 L174 234 Q165 234 164 226 Z" fill="#78350F" />
        <path d="M161 186 L239 186 L236 226 Q235 234 226 234 L174 234 Q165 234 164 226 Z" fill="#FDE68A" opacity="0.88" />
        <rect x="166" y="112" width="22" height="20" rx="4" fill="#FEF3C7" opacity="0.45" />
        <rect x="202" y="122" width="22" height="20" rx="4" fill="#FEF3C7" opacity="0.45" />
      `
      break

    case 'tea_pack6':
      bg = '#F2F5F2'
      illustration = `
        <rect x="98" y="88" width="204" height="132" rx="14" fill="#14532D" />
        <rect x="114" y="64" width="44" height="28" rx="6" fill="#16A34A" />
        <rect x="178" y="64" width="44" height="28" rx="6" fill="#16A34A" />
        <rect x="242" y="64" width="44" height="28" rx="6" fill="#16A34A" />
        <rect x="114" y="118" width="172" height="72" rx="8" fill="#F0FDF4" />
        <rect x="134" y="138" width="90" height="10" rx="5" fill="#14532D" />
        <rect x="134" y="156" width="60" height="8" rx="4" fill="#16A34A" />
        <circle cx="256" cy="154" r="18" fill="#DCFCE7" stroke="#15803D" stroke-width="3" />
      `
      break

    case 'tuna_can':
      bg = '#F2F4F8'
      illustration = `
        <ellipse cx="200" cy="108" rx="88" ry="26" fill="#CBD5E1" stroke="#94A3B8" stroke-width="3" />
        <rect x="112" y="108" width="176" height="84" fill="#1E40AF" />
        <ellipse cx="200" cy="192" rx="88" ry="26" fill="#1E3A8A" />
        <ellipse cx="200" cy="108" rx="88" ry="24" fill="#E2E8F0" />
        <ellipse cx="200" cy="108" rx="64" ry="16" fill="none" stroke="#94A3B8" stroke-width="2" />
        <rect x="144" y="136" width="112" height="32" rx="6" fill="#EFF6FF" />
        <rect x="162" y="148" width="76" height="8" rx="4" fill="#1E40AF" />
      `
      break

    case 'ramen_bowl':
      bg = '#F4F3F6'
      illustration = `
        <ellipse cx="200" cy="104" rx="102" ry="26" fill="#1F2937" />
        <path d="M98 104 L302 104 L274 210 Q270 222 254 222 L146 222 Q130 222 126 210 Z" fill="#111827" />
        <rect x="118" y="136" width="164" height="44" rx="6" fill="#F9FAFB" />
        <rect x="142" y="150" width="84" height="9" rx="4" fill="#111827" />
        <circle cx="252" cy="158" r="11" fill="#DC2626" />
        <ellipse cx="200" cy="104" rx="92" ry="20" fill="#FEF3C7" />
      `
      break

    case 'milk_carton':
      bg = '#F1F5F9'
      illustration = `
        <polygon points="146,84 200,48 254,84" fill="#0284C7" />
        <rect x="162" y="40" width="76" height="12" rx="3" fill="#0369A1" />
        <rect x="146" y="84" width="108" height="146" rx="6" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="3" />
        <rect x="146" y="122" width="108" height="68" fill="#0284C7" />
        <rect x="166" y="142" width="68" height="10" rx="5" fill="#FFFFFF" />
        <rect x="166" y="160" width="44" height="8" rx="4" fill="#BAE6FD" />
      `
      break

    case 'flan_duo':
      bg = '#F8F5EE'
      illustration = `
        <path d="M92 120 L188 120 L176 204 Q174 214 162 214 L118 214 Q106 214 104 204 Z" fill="#FDE047" />
        <rect x="88" y="110" width="104" height="14" rx="6" fill="#78350F" />
        <path d="M212 120 L308 120 L296 204 Q294 214 282 214 L238 214 Q226 214 224 204 Z" fill="#FDE047" />
        <rect x="208" y="110" width="104" height="14" rx="6" fill="#78350F" />
      `
      break

    case 'wet_wipes':
      bg = '#F1F6F5'
      illustration = `
        <rect x="96" y="92" width="208" height="116" rx="22" fill="#0D9488" />
        <rect x="148" y="118" width="104" height="64" rx="18" fill="#FFFFFF" />
        <rect x="172" y="144" width="56" height="12" rx="6" fill="#CCFBF1" />
      `
      break

    case 'batteries':
      bg = '#F3F4F6'
      illustration = `
        <rect x="96" y="72" width="208" height="148" rx="14" fill="#FFFFFF" stroke="#D1D5DB" stroke-width="3" />
        <rect x="122" y="102" width="30" height="92" rx="5" fill="#1F2937" />
        <rect x="122" y="102" width="30" height="26" rx="4" fill="#D97706" />
        <rect x="164" y="102" width="30" height="92" rx="5" fill="#1F2937" />
        <rect x="164" y="102" width="30" height="26" rx="4" fill="#D97706" />
        <rect x="206" y="102" width="30" height="92" rx="5" fill="#1F2937" />
        <rect x="206" y="102" width="30" height="26" rx="4" fill="#D97706" />
        <rect x="248" y="102" width="30" height="92" rx="5" fill="#1F2937" />
        <rect x="248" y="102" width="30" height="26" rx="4" fill="#D97706" />
      `
      break

    case 'editorial_lunch':
      bg = '#EBF3F0'
      illustration = `
        <rect x="40" y="44" width="320" height="192" rx="16" fill="#0B5D46" />
        <circle cx="310" cy="96" r="88" fill="#117A5C" opacity="0.55" />
        <rect x="68" y="76" width="112" height="24" rx="4" fill="#FEF3C7" />
        <text x="124" y="92" font-family="system-ui, sans-serif" font-size="11" font-weight="700" fill="#78350F" text-anchor="middle">11:00 - 13:00</text>
        <rect x="68" y="118" width="184" height="14" rx="4" fill="#FFFFFF" />
        <rect x="68" y="142" width="140" height="10" rx="4" fill="#A7F3D0" />
        <rect x="68" y="176" width="96" height="32" rx="6" fill="#FFFFFF" />
        <text x="116" y="196" font-family="system-ui, sans-serif" font-size="13" font-weight="800" fill="#0B5D46" text-anchor="middle">74.000đ</text>
      `
      break

    case 'editorial_morning':
      bg = '#F3EFEA'
      illustration = `
        <rect x="40" y="44" width="320" height="192" rx="16" fill="#292524" />
        <circle cx="294" cy="140" r="54" fill="#B45309" opacity="0.85" />
        <rect x="68" y="84" width="96" height="22" rx="4" fill="#FDE68A" />
        <text x="116" y="99" font-family="system-ui, sans-serif" font-size="10" font-weight="700" fill="#451A03" text-anchor="middle">MORNING SET</text>
        <rect x="68" y="122" width="160" height="14" rx="4" fill="#FFFFFF" />
        <rect x="68" y="146" width="124" height="10" rx="4" fill="#D6D3D1" />
      `
      break

    case 'editorial_fefo':
      bg = '#EEF2F6'
      illustration = `
        <rect x="40" y="44" width="320" height="192" rx="16" fill="#1E293B" />
        <rect x="242" y="78" width="84" height="124" rx="10" fill="#334155" />
        <rect x="256" y="96" width="56" height="10" rx="4" fill="#38BDF8" />
        <rect x="256" y="116" width="42" height="8" rx="4" fill="#94A3B8" />
        <rect x="256" y="156" width="56" height="26" rx="6" fill="#10B981" />
        <rect x="68" y="84" width="98" height="22" rx="4" fill="#E0F2FE" />
        <text x="117" y="99" font-family="system-ui, sans-serif" font-size="10" font-weight="700" fill="#0369A1" text-anchor="middle">FEFO STANDARD</text>
        <rect x="68" y="122" width="148" height="14" rx="4" fill="#FFFFFF" />
        <rect x="68" y="146" width="118" height="10" rx="4" fill="#CBD5E1" />
      `
      break
  }

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 280" width="400" height="280">
    <rect width="400" height="280" fill="${bg}" />
    ${illustration}
    <text x="380" y="264" font-family="system-ui, -apple-system, sans-serif" font-size="10" font-weight="600" fill="#9CA3AF" text-anchor="end">${safeCode}</text>
  </svg>`

  return encodeSvg(svg)
}

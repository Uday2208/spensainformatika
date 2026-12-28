{{-- Robot Kapur: maskot siswa. SVG murni, gerakan hanya transform/opacity. --}}
<span class="sp-robot sp-robot-{{ $gerak ?? 'diam' }} {{ $kelas ?? '' }}" role="img" aria-label="Robot Kapur" @if(!empty($sentuh)) data-sp-robot-sentuh tabindex="0" @endif>
<svg viewBox="0 0 96 96" fill="none" aria-hidden="true" focusable="false">
  <line x1="48" y1="8" x2="48" y2="20" stroke="#FFF18A" stroke-width="4" stroke-linecap="round"/>
  <circle cx="48" cy="7" r="5" fill="#E8C547"/>
  <rect x="22" y="20" width="52" height="42" rx="12" fill="#FFFBE8" stroke="#06472F" stroke-width="3"/>
  <rect x="14" y="34" width="8" height="16" rx="4" fill="#E8C547" stroke="#06472F" stroke-width="2.5"/>
  <rect x="74" y="34" width="8" height="16" rx="4" fill="#E8C547" stroke="#06472F" stroke-width="2.5"/>
  <g class="sp-robot-mata">
    <circle cx="38" cy="40" r="4.5" fill="#17365B"/>
    <circle cx="58" cy="40" r="4.5" fill="#17365B"/>
  </g>
  <path d="M38 52 Q48 59 58 52" stroke="#17663B" stroke-width="3.5" stroke-linecap="round" fill="none"/>
  <circle cx="31" cy="49" r="3.5" fill="#F2B8A0" opacity="0.85"/>
  <circle cx="65" cy="49" r="3.5" fill="#F2B8A0" opacity="0.85"/>
  <rect x="34" y="64" width="28" height="18" rx="7" fill="#17663B" stroke="#06472F" stroke-width="3"/>
  <path d="M42 73 l4.5 4.5 L55 68" stroke="#FFF18A" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
  <g class="sp-robot-tangan-kiri">
    <path d="M34 68 Q24 72 22 80" stroke="#06472F" stroke-width="5" stroke-linecap="round" fill="none"/>
  </g>
  <g class="sp-robot-tangan-kanan">
    <path d="M62 68 Q74 64 78 52" stroke="#06472F" stroke-width="5" stroke-linecap="round" fill="none"/>
    <circle cx="78" cy="50" r="4.5" fill="#FFFBE8" stroke="#06472F" stroke-width="2.5"/>
  </g>
  <path class="sp-robot-kaki-kiri" d="M42 82 v7" stroke="#06472F" stroke-width="5" stroke-linecap="round"/>
  <path class="sp-robot-kaki-kanan" d="M54 82 v7" stroke="#06472F" stroke-width="5" stroke-linecap="round"/>
</svg>
</span>

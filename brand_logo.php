<?php
/**
 * Renders the original TravelGenie brand mark (location pin + airplane wing + AI spark).
 */
function render_brand_logo(string $theme = 'dark', bool $showTagline = false): string
{
    $textColor = $theme === 'light' ? '#FFFFFF' : '#101B2D';
    $accentColor = $theme === 'light' ? '#4FD1C5' : '#16A6A1';
    $taglineColor = $theme === 'light' ? 'rgba(248,250,252,0.75)' : '#64748B';
    $uid = uniqid('tg');

    $svg = <<<HTML
<span class="tg-brand d-inline-flex align-items-center gap-2 text-decoration-none">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="40" height="40" fill="none" aria-hidden="true" class="tg-brand-icon flex-shrink-0">
    <defs>
      <linearGradient id="{$uid}" x1="4" y1="4" x2="44" y2="44" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#1769AA"/>
        <stop offset="100%" stop-color="#16A6A1"/>
      </linearGradient>
    </defs>
    <rect x="2" y="2" width="44" height="44" rx="13" fill="url(#{$uid})"/>
    <path d="M24 10C17.4 10 12 15.2 12 21.6C12 29.4 24 38.5 24 38.5C24 38.5 36 29.4 36 21.6C36 15.2 30.6 10 24 10Z" stroke="#FFFFFF" stroke-width="2" fill="#FFFFFF" fill-opacity="0.14"/>
    <path d="M17.2 22.8L30.4 16.6L25.8 29.6L23.2 24.6L17.2 22.8Z" fill="#FFFFFF"/>
    <path d="M35.5 8.5L36.7 11L39.2 12.2L36.7 13.4L35.5 15.9L34.3 13.4L31.8 12.2L34.3 11L35.5 8.5Z" fill="#E5B85C"/>
  </svg>
  <span class="d-flex flex-column lh-1">
    <span style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.2rem;letter-spacing:-0.02em;color:{$textColor};">
      Travel<span style="color:{$accentColor};">Genie</span>
    </span>
HTML;

    if ($showTagline) {
        $svg .= '<span style="font-size:0.65rem;font-weight:500;letter-spacing:0.06em;margin-top:3px;color:' . $taglineColor . ';">YOUR JOURNEY. OUR INTELLIGENCE.</span>';
    }

    $svg .= '</span></span>';
    return $svg;
}

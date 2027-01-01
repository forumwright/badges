{{-- A profile has only the shelf, so its rules come without the pages' own. --}}
<style>
.badges-shelf { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(118px, 30%), 1fr)); gap: 18px 8px; list-style: none; margin: 14px 0 0; padding: 0; }
.badges-shelf a { display: grid; justify-items: center; text-align: center; color: var(--fw-text); text-decoration: none; }
.badges-shelf .badges-medal { margin-block-end: 9px; transition: transform .18s; }
.badges-shelf a:hover .badges-medal { transform: translateY(-4px) rotate(-3deg); }
.badges-shelf a:hover b { color: var(--fw-accent); }
.badges-shelf b { font-size: 15px; line-height: 1.25; overflow-wrap: anywhere; }
.badges-shelf small { font-size: 13.5px; color: var(--fw-muted); }
.badges-shelf small::first-letter { text-transform: uppercase; }
.badges-said { display: flex; gap: 14px; align-items: center; margin-block-start: 14px; padding: 14px 18px; border-radius: 14px; background: color-mix(in srgb, var(--b) 11%, var(--fw-surface)); overflow-wrap: anywhere; }
</style>

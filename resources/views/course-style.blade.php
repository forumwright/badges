{{-- A course's badge: its tab in the course's editor. Colors are the community's; the badge brings its own (--b), and the course too (--c). --}}
<style>
@layer base { .bgc * { min-inline-size: 0; } } /* in a layer: outside one it would beat the toolkit’s own sizes */
.bgc { margin: -24px -16px 0; }
.bgc :is(h1, h2, p, ul) { margin: 0; padding: 0; }
.bgc ul { list-style: none; }
.bgc form { margin: 0; }
.bgc-in { max-inline-size: 72rem; margin-inline: auto; padding: 28px 36px 56px; display: grid; grid-template-columns: minmax(0, 1fr); gap: 22px; }
.bgc-in img { max-inline-size: none; flex: none; display: block; will-change: transform; }
.bgc-mu { color: var(--fw-muted); }

/* The top of the editor, as on its other pages: dark in every theme, in the course's color. */
.bgc-top { padding: 24px 36px 0; color: #fff; background: radial-gradient(120% 160% at 95% 0%, var(--c) 0%, #16264d 55%, #0b1530 100%); } /* look: on the dark band */
[dir='rtl'] .bgc-top { background: radial-gradient(120% 160% at 5% 0%, var(--c) 0%, #16264d 55%, #0b1530 100%); } /* look: the band’s */
.bgc-head { max-inline-size: 80rem; margin-inline: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
.bgc-name { flex: 1 1 20rem; }
.bgc-name p { font-size: 12px; line-height: 1.35; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #9fb6ff; } /* look: on the dark band */
.bgc-name h1 { margin-block-start: 4px; font-size: 28px; line-height: 1.5; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bgc-state { display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 99px; font-size: 12px; font-weight: 800; background: rgb(255 255 255 / .15); } /* look: on the dark band */
.bgc-state.is-out { background: rgb(91 227 160 / .2); color: #5be3a0; } /* look: on the dark band */
.bgc-state.is-out::before { content: ''; inline-size: 9px; block-size: 9px; border-radius: 50%; background: currentColor; }
.bgc-see { display: inline-flex; align-items: center; min-block-size: 44px; padding: 0 18px; border: 1.5px solid rgb(255 255 255 / .35); border-radius: 99px; font-size: 14px; font-weight: 700; color: #fff; text-decoration: none; } /* look: on the dark band */
.bgc-see:hover { background: rgb(255 255 255 / .1); color: #fff; } /* look: on the dark band */
.bgc-out { min-block-size: 44px; padding: 0 22px; border: 0; border-radius: 99px; font: inherit; font-size: 14px; font-weight: 800; background: #ffc857; color: #1a1300; cursor: pointer; } /* look: on the dark band */
.bgc-out:hover { background: #ffd47a; } /* look: on the dark band */
.bgc-top :focus-visible { outline-color: #fff; } /* look: on the dark band */
.bgc-tabs { max-inline-size: 80rem; margin: 16px auto 0; display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
.bgc-tabs > * { flex: none; padding: 12px 18px; font-size: 14px; line-height: 20px; font-weight: 600; color: rgb(255 255 255 / .8); text-decoration: none; } /* look: on the dark band */
.bgc-tabs > a:hover { color: #fff; } /* look: on the dark band */
.bgc-tabs > a > span { padding: 0 8px; border-radius: 99px; background: rgb(255 255 255 / .15); } /* look: on the dark band */
.bgc-tabs > [aria-current] { border-start-start-radius: 12px; border-start-end-radius: 12px; background: var(--fw-bg); color: var(--fw-text); font-weight: 800; }

/* Cards, and the stage a badge stands on. */
.bgc-card { background: var(--fw-surface); border: 1px solid var(--fw-line); border-radius: 22px; box-shadow: 0 18px 40px -28px rgb(13 27 61 / .5); } /* look: a shadow */
.bgc-stage { position: relative; overflow: hidden; display: grid; place-items: center; color: #fff; background: radial-gradient(340px 270px at 76% 4%, color-mix(in srgb, var(--b) 92%, #fff 8%), transparent 74%), linear-gradient(150deg, color-mix(in srgb, var(--b) 22%, #0b1226), #0b1530 78%); } /* look: a dark stage in every theme */
.bgc-stage img { filter: drop-shadow(0 18px 18px rgb(0 0 0 / .45)); } /* look: a shadow */
.bgc-do { display: flex; flex-wrap: wrap; gap: 10px; }
.bgc-do .bgc-mu { color: var(--fw-muted); }
.bgc-do .bgc-plain { border-color: var(--fw-line); color: var(--fw-text); }
.bgc-do .bgc-plain:hover { border-color: var(--fw-accent); color: var(--fw-accent); }
.bgc-fact { display: flex; gap: 11px; align-items: start; font-size: 14.5px; line-height: 1.5; color: var(--fw-muted); }
.bgc-fact svg { flex: none; margin-block-start: 1px; color: var(--fw-accent); }
.bgc-fact b { color: var(--fw-text); }

/* Nothing yet. */
.bgc-empty { display: grid; grid-template-columns: 340px minmax(0, 1fr); overflow: hidden; }
.bgc-empty .bgc-stage { padding: 34px 20px; }
.bgc-say { padding: 38px 40px; display: grid; gap: 20px; align-content: center; justify-items: start; }
.bgc-say h2 { font-size: 27px; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; }
.bgc-say > p { max-inline-size: 48ch; }
.bgc-h3 { font-size: 20px; font-weight: 800; line-height: 1.5; }
.bgc .bgc-ideas { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-block-start: 14px; }
.bgc-ideas a { display: grid; justify-items: center; gap: 10px; padding: 24px 10px 16px; border: 1px solid var(--fw-line); border-radius: 20px; font-weight: 700; font-size: 15px; color: var(--fw-text); text-decoration: none; background: radial-gradient(110% 80% at 50% 0, color-mix(in srgb, var(--b) 26%, var(--fw-surface)), var(--fw-surface) 78%); }
.bgc-ideas a:hover { border-color: var(--fw-accent); color: var(--fw-accent); }
.bgc-ideas img { transition: transform .18s; }
.bgc-ideas a:hover img { transform: translateY(-3px); }

/* Making it. */
.bgc-make { display: grid; grid-template-columns: minmax(0, 1fr) 316px; gap: 20px; align-items: start; }
.bgc-make > * { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
.bgc-form { padding: 26px 28px; display: grid; grid-template-columns: minmax(0, 1fr); gap: 22px; }
.bgc-line { field-sizing: content; resize: none; min-block-size: 0; }
@supports not (field-sizing: content) { .bgc-line { block-size: 4.6em; } } /* two lines, where a field can’t grow by itself */
.bgc-lab { display: block; font-weight: 700; margin-block-end: 8px; }
.bgc .bgc-err { margin-block-start: 8px; color: var(--fw-danger); font-weight: 600; font-size: 14.5px; }
.bgc-opts { display: flex; flex-wrap: wrap; gap: 8px; }
.bgc-opts > * { position: relative; display: grid; place-items: center; inline-size: 54px; block-size: 54px; padding: 0; border: 2px solid var(--fw-line); border-radius: 14px; background: var(--fw-surface); color: var(--fw-muted); font: inherit; cursor: pointer; }
.bgc-opts > :hover { border-color: var(--fw-accent); }
.bgc-opts > :is([aria-pressed='true'], .is-on) { border-color: var(--fw-accent); background: var(--fw-accent-soft); color: var(--fw-accent); }
.bgc-opts input { position: absolute; inset: 0; inline-size: 100%; block-size: 100%; opacity: 0; cursor: pointer; }
.bgc-opts label:focus-within { outline: 3px solid var(--fw-accent); outline-offset: 2px; }
.bgc-colors > * { inline-size: 44px; block-size: 44px; border: 0; border-radius: 50%; color: #fff; background: var(--h, conic-gradient(#e74c3c, #f1c40f, #2ecc71, #3498db, #9b59b6, #e74c3c)); box-shadow: inset 0 2px 5px rgb(255 255 255 / .35), inset 0 -5px 8px rgb(0 0 0 / .25); } /* look: every color there is */
.bgc-colors > :is([aria-pressed='true'], .is-on) { background: var(--h); color: #fff; box-shadow: 0 0 0 3px var(--fw-surface), 0 0 0 6px var(--h); } /* look: on the color itself */
.bgc-pics svg { border-radius: 50%; }
.bgc-pics > .is-own { inline-size: auto; grid-auto-flow: column; gap: 10px; padding: 0 14px 0 6px; font-weight: 700; font-size: 14.5px; color: var(--fw-text); }
.bgc-pics .is-own img { inline-size: 42px; block-size: 42px; border-radius: 50%; }
.bgc-pics .is-own i { display: grid; place-items: center; inline-size: 42px; block-size: 42px; border-radius: 50%; background: var(--fw-bg); color: var(--fw-accent); }
.bgc-kept { display: flex; align-items: center; gap: 14px; padding: 13px 16px; border-radius: 15px; background: var(--fw-bg); font-size: 14.5px; color: var(--fw-muted); }
.bgc-kept > span:first-child { flex: none; display: flex; gap: 5px; }
.bgc-kept > span:last-child { flex: 1 1 220px; }
.bgc-kept i { display: grid; place-items: center; inline-size: 34px; block-size: 34px; border-radius: 10px; border: 1.5px dashed color-mix(in srgb, var(--fw-muted) 55%, transparent); }
.bgc-set { display: flex; align-items: center; gap: 18px; padding: 18px 28px; }
.bgc-set > span { flex: 1; }
.bgc-set b, .bgc-set small { display: block; }
.bgc-set small { font-size: 14.5px; color: var(--fw-muted); }
.bgc-pre { border-radius: 24px; padding: 26px 20px 28px; text-align: center; overflow-wrap: anywhere; }
.bgc-pre img { margin-inline: auto; }
.bgc-pre h2 { font-size: 25px; font-weight: 800; line-height: 1.2; margin-block-start: 12px; }
.bgc-pre p { color: #e7ecfb; margin-block-start: 6px; } /* look: on the dark stage */
.bgc-pre small { display: inline-flex; align-items: center; gap: 7px; margin-block-start: 16px; padding: 6px 13px; border-radius: 99px; background: rgb(255 255 255 / .14); font-size: 13.5px; font-weight: 600; } /* look: on the dark stage */
.bgc-pre small svg { flex: none; }
.bgc-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 18px 10px 16px; text-align: center; overflow-wrap: anywhere; }
.bgc-two div { display: grid; justify-items: center; align-content: start; gap: 5px; }
.bgc-two div + div { border-inline-start: 1px solid var(--fw-line); }
.bgc-two small { font-size: 13.5px; color: var(--fw-muted); }
.bgc-two b { font-size: 15px; line-height: 1.25; }
.bgc-fill { position: relative; display: block; }
.bgc-fill img + img { position: absolute; inset: 0; clip-path: inset(calc(3% + (100 - var(--p)) * .75%) 0 0 0); }

/* It's there. */
.bgc-has { display: grid; grid-template-columns: 372px minmax(0, 1fr); overflow: hidden; }
.bgc-has .bgc-stage { padding: 34px 20px; }
.bgc-about { padding: 30px 34px 28px; display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-content: center; }
.bgc-title { display: flex; align-items: start; gap: 16px; overflow-wrap: anywhere; }
.bgc-title > div { flex: 1; }
.bgc-title h2 { font-size: 29px; font-weight: 800; line-height: 1.15; letter-spacing: -.01em; }
.bgc-title p { margin-block-start: 5px; color: var(--fw-muted); }
.bgc-title form { flex: none; display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 15px; }
.bgc-sw { position: relative; flex: none; inline-size: 50px; block-size: 30px; padding: 0; border: 0; border-radius: 99px; background: #7c879b; cursor: pointer; } /* look: a switch that’s off */
.bgc-sw[aria-checked='true'] { background: #178a4b; } /* look: a switch that’s on */
.bgc-sw::before { content: ''; position: absolute; inset: -8px 0; } /* large enough for a thumb */
.bgc-sw::after { content: ''; position: absolute; inset-block: 3px; inset-inline-start: 3px; inline-size: 24px; border-radius: 50%; background: #fff; } /* look: on the switch */
.bgc-sw[aria-checked='true']::after { inset-inline-start: 23px; }
.bgc-nums { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; text-align: center; }
.bgc .bgc-nums li { padding: 14px 8px; border-radius: 16px; background: var(--fw-bg); }
.bgc .bgc-nums .is-up { background: color-mix(in srgb, #22c55e 15%, var(--fw-surface)); } /* look: a light green in every theme */
.bgc-nums b { display: block; font-size: 24px; font-weight: 800; line-height: 1.2; }
.bgc-nums small { font-size: 13.5px; color: var(--fw-muted); }
.bgc-last { display: flex; align-items: center; gap: 12px; font-size: 15px; }
.bgc-faces { flex: none; display: flex; }
.bgc-faces > * { border-radius: 50%; box-shadow: 0 0 0 2.5px var(--fw-surface); }
.bgc-faces > * + * { margin-inline-start: -9px; }
.bgc-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px 26px; padding: 22px 28px; }
.bgc-facts .bgc-fact { flex-direction: column; gap: 7px; }

@media (max-width: 760px) {
  .bgc-top { padding-inline: 16px; }
  .bgc-in { padding: 18px 16px 40px; gap: 16px; }
  .bgc-empty, .bgc-has, .bgc-make { grid-template-columns: minmax(0, 1fr); }
  .bgc-empty .bgc-stage, .bgc-has .bgc-stage { padding: 22px; }
  .bgc-empty .bgc-stage img { inline-size: 172px; block-size: 172px; }
  .bgc-say { padding: 22px 20px 24px; gap: 15px; }
  .bgc-say h2 { font-size: 23px; }
  .bgc-say .bgc-do, .bgc-say .bgc-do > * { inline-size: 100%; }
  .bgc .bgc-ideas { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
  .bgc-ideas img { inline-size: 112px; block-size: 112px; }
  .bgc-make > aside { order: -1; }
  .bgc-make .bgc-two { display: none; }
  .bgc-pre { padding: 18px 16px 20px; }
  .bgc-pre img { inline-size: 150px; block-size: 150px; }
  .bgc-pre h2 { font-size: 22px; }
  .bgc-form { padding: 18px 16px; gap: 19px; }
  .bgc-set { padding: 16px; gap: 14px; }
  .bgc-kept { flex-wrap: wrap; gap: 9px 12px; }
  .bgc-make .bgc-do > * { flex: 1; }
  .bgc-has .bgc-stage img { inline-size: 190px; block-size: 190px; }
  .bgc-about { padding: 20px 18px 22px; gap: 17px; }
  .bgc-title h2 { font-size: 25px; }
  .bgc-nums { gap: 7px; }
  .bgc .bgc-nums li { padding: 12px 4px; }
  .bgc-nums b { font-size: 21px; }
  .bgc-nums small { font-size: 12.5px; }
  .bgc-has .bgc-do > * { flex: 1 1 auto; }
  .bgc-facts { grid-template-columns: minmax(0, 1fr); padding: 18px; gap: 15px; }
  .bgc-facts .bgc-fact { flex-direction: row; }
}
@media (prefers-reduced-motion: reduce) { .bgc-ideas img { transition: none; } .bgc-ideas a:hover img { transform: none; } }
</style>

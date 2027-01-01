@include('badges::shelf-style')
{{-- The pages' own look. Badges bring their own colors: --b is the badge's, the rest is the community's. --}}
<style>
.badges { --cm: 72%; --cr: 92%; display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; container-type: inline-size; }
@media (prefers-color-scheme: dark) { :root:not([data-theme='light']) .badges { --cm: 38%; --cr: 62%; } }
[data-theme='dark'] .badges { --cm: 38%; --cr: 62%; }
@layer base { .badges * { min-inline-size: 0; } } /* in a layer: outside one it would beat the toolkit’s own sizes */
.badges :is(h1, h2, h3, p) { margin: 0; }
.badges-medal { flex: none; display: inline-block; max-inline-size: none; }
.badges-muted { color: var(--fw-muted); }
.badges-small { font-size: 14px; line-height: 1.45; }
.badges-h2 { font-size: 22px; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; }
.badges-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; }
.badges-bar > .badges-h2 { flex: 1 1 auto; }
.badges-lock { display: flex; gap: 6px; align-items: center; }
.badges-pills { display: flex; gap: 7px; overflow-x: auto; scrollbar-width: none; padding: 3px; margin: -3px; }
.badges-pills a { flex: none; display: inline-flex; align-items: center; gap: 5px; min-block-size: 44px; padding: 0 16px; border-radius: 99px; background: var(--fw-surface); box-shadow: inset 0 0 0 1px var(--fw-line); font-weight: 600; font-size: 15px; color: var(--fw-muted); text-decoration: none; }
.badges-pills a:hover { color: var(--fw-accent); }
.badges-pills [aria-current] { background: var(--fw-text); color: var(--fw-bg); box-shadow: none; }
.badges-pills span { font-weight: 500; }

/* The band on top. It's a night sky in every theme, so its words are light in every theme. */
.badges-hero { position: relative; overflow: clip; border-radius: 24px; padding: 34px 38px; min-block-size: 290px; display: flex; align-items: center; gap: 24px; color: #fff; /* look: on the dark band */
  background: radial-gradient(420px 300px at 84% 0, #5b2fb8cc, transparent 70%), radial-gradient(420px 320px at 62% 120%, #0c7d86cc, transparent 70%), radial-gradient(300px 220px at 100% 100%, #c2416b99, transparent 70%), linear-gradient(120deg, #0a1024, #121a36); /* look: the night sky */
  box-shadow: 0 28px 50px -30px rgb(8 14 36 / .9); } /* look: a shadow */
.badges-hero.is-one { background: radial-gradient(460px 360px at 78% 40%, color-mix(in srgb, var(--b) 88%, #fff), transparent 72%), linear-gradient(115deg, color-mix(in srgb, var(--b) 26%, #070a14), color-mix(in srgb, var(--b) 62%, #070a14)); } /* look: the badge's own color */
[dir='rtl'] .badges-hero.is-one { background: radial-gradient(460px 360px at 22% 40%, color-mix(in srgb, var(--b) 88%, #fff), transparent 72%), linear-gradient(245deg, color-mix(in srgb, var(--b) 26%, #070a14), color-mix(in srgb, var(--b) 62%, #070a14)); } /* look: the badge's own color */
.badges-say { flex: 1 1 0; position: relative; z-index: 1; } /* above the medals' shadow */
.badges-hero h1 { font-size: 42px; line-height: 1.06; font-weight: 700; letter-spacing: -.03em; text-wrap: balance; overflow-wrap: anywhere; }
.badges-hero p { margin-block-start: 10px; color: #dbe3fa; font-size: 17.5px; max-inline-size: 42ch; text-wrap: pretty; } /* look: on the dark band */
.badges-hero :focus-visible, .badges-moment :focus-visible { outline-color: #fff; } /* look: on the dark band */
.badges-white { display: inline-flex; align-items: center; justify-content: center; min-block-size: 44px; margin-block-start: 20px; padding: 0 20px; border: 0; border-radius: 99px; background: #fff; color: #111a2e; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; } /* look: on the dark band */
.badges-white:hover { background: #e6ebf7; color: #111a2e; } /* look: on the dark band */
.badges-me { display: flex; align-items: center; gap: 15px; margin-block-start: 24px; }
.badges-me b { display: block; font-size: 17px; }
.badges-me small { display: block; color: #cfd9f6; font-size: 14.5px; } /* look: on the dark band */
.badges-ring { flex: none; display: grid; place-items: center; inline-size: 74px; block-size: 74px; border-radius: 50%; font-size: 26px; font-weight: 700; background: radial-gradient(closest-side, #111935 81%, transparent 82%), conic-gradient(#ffd34d calc(var(--p) * 1%), rgb(255 255 255 / .2) 0); box-shadow: 0 0 28px #ffd34d55; } /* look: gold on the dark band */
.badges-fan { flex: none; display: flex; align-items: center; justify-content: center; filter: drop-shadow(0 18px 20px rgb(0 0 0 / .45)); }
.badges-fan img + img { margin-inline-start: -30px; }
.badges-fan img:is(:first-child, :nth-child(5)) { translate: 0 16px; }
.badges-fan img:nth-child(3) { z-index: 3; }
.badges-fan img:is(:nth-child(2), :nth-child(4)) { z-index: 2; }
/* look: a shadow */ .badges-big { flex: none; padding-inline-end: 22px; filter: drop-shadow(0 18px 20px rgb(0 0 0 / .45)); }
/* look: a shadow */ .badges-three { flex: none; display: flex; align-items: end; gap: 10px; text-align: center; list-style: none; margin: 0; padding: 0; filter: drop-shadow(0 14px 14px rgb(0 0 0 / .35)); }
.badges-three li { display: grid; justify-items: center; }
.badges-three b { margin-block-start: 10px; font-size: 16.5px; }
.badges-three b::first-letter { text-transform: uppercase; }
.badges-three small { color: #e8ecfb; font-size: 13.5px; } /* look: on the dark band */
.badges-line { position: relative; block-size: 52px; margin-block-start: 26px; max-inline-size: 440px; }
/* look: a shadow, as below */ .badges-line > i { position: absolute; inset-inline: 0; inset-block-start: 10px; block-size: 8px; border-radius: 9px; background: rgb(255 255 255 / .24); }
.badges-line > i::before { content: ''; display: block; block-size: 100%; inline-size: var(--p); border-radius: 9px; background: #ffd34d; box-shadow: 0 0 14px #ffd34d99; } /* look: gold on the dark band */
.badges-line span { position: absolute; inset-block-start: 0; inset-inline-start: var(--at); inline-size: 60px; margin-inline-start: -30px; display: grid; justify-items: center; gap: 3px; font-weight: 700; font-size: 14px; }
.badges-line u { inline-size: 28px; block-size: 28px; border-radius: 50%; display: grid; place-items: center; background: #1a1f38; box-shadow: inset 0 0 0 3px rgb(255 255 255 / .45); text-decoration: none; } /* look: on the dark band */
.badges-line .is-got u { background: #ffd34d; color: #3a2600; box-shadow: none; } /* look: gold on the dark band */
.badges-hero .badges-note { font-size: 15.5px; display: flex; gap: 8px; align-items: center; max-inline-size: none; }
.badges-note svg { flex: none; }
.badges-hero .badges-no { display: inline-flex; align-items: center; gap: 10px; margin-block-start: 22px; padding: 7px 17px 7px 7px; border-radius: 99px; background: rgb(255 255 255 / .14); color: #fff; font-size: 15.5px; font-weight: 600; } /* look: on the dark band */
.badges-no b { padding: 5px 13px; border-radius: 99px; background: linear-gradient(#ffe88a, #f0b021); color: #3a2300; white-space: nowrap; } /* look: gold, as the plate */

/* The course a badge comes from. */
.badges-from { display: inline-flex; align-items: center; gap: 13px; max-inline-size: 100%; box-sizing: border-box; margin-block-start: 22px; padding: 7px 20px 7px 7px; border-radius: 18px; background: #fff; color: #111a2e; text-decoration: none; text-align: start; line-height: 1.3; overflow-wrap: anywhere; } /* look: white on the dark band, in every theme */
[dir='rtl'] .badges-from { padding: 7px 7px 7px 20px; }
.badges-from :is(i, img) { flex: none; display: grid; place-items: center; inline-size: 62px; block-size: 46px; border-radius: 12px; object-fit: cover; color: #fff; font-style: normal; font-weight: 800; font-size: 21px; background: radial-gradient(120% 140% at 85% 0%, color-mix(in oklab, var(--c), #fff 25%) 0%, var(--c) 45%, #0b1530 100%); } /* look: the course’s color */
.badges-from b { display: block; font-size: 16.5px; }
.badges-from small { display: block; font-size: 13.5px; color: #4b5872; } /* look: on white */
.badges-from svg { flex: none; margin-inline-start: 4px; transition: translate .15s; }
a.badges-from:hover { background: #eef2fb; color: #111a2e; } /* look: on the dark band */
a.badges-from:hover svg { translate: 3px 0; }
[dir='rtl'] a.badges-from svg { scale: -1 1; }
[dir='rtl'] a.badges-from:hover svg { translate: -3px 0; }
.badges-course { font-weight: 600; overflow-wrap: anywhere; text-wrap: balance; }
.badges-course svg { display: inline; vertical-align: -3px; margin-inline-end: 6px; }

/* Close to one, and all of them. */
.badges-near { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-block-start: 14px; }
.badges-near a { display: flex; align-items: center; gap: 15px; padding: 16px; color: inherit; text-decoration: none; background: linear-gradient(120deg, color-mix(in srgb, var(--b) 13%, var(--fw-surface)), var(--fw-surface) 70%); }
.badges-near b, .badges-near span > span { display: block; }
.badges-left { margin-block-start: 5px; font-weight: 700; color: color-mix(in srgb, var(--b) var(--cm), var(--fw-text)); }
.badges-round { flex: none; display: grid; place-items: center; inline-size: 92px; block-size: 92px; border-radius: 50%; background: radial-gradient(closest-side, var(--fw-surface) 87%, transparent 88%), conic-gradient(color-mix(in srgb, var(--b) var(--cr), var(--fw-text)) calc(var(--p) * 1%), var(--fw-line) 0); }
.badges-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-block-start: 14px; }
.badges-card { display: flex; flex-direction: column; align-items: center; text-align: center; overflow: clip; color: inherit; text-decoration: none; transition: transform .18s, box-shadow .18s; }
.badges-card:hover { transform: translateY(-3px); box-shadow: 0 24px 36px -24px color-mix(in srgb, var(--b) 70%, #000); } /* look: a shadow */
:is(.badges-card, .badges-near a):hover b:first-of-type { color: color-mix(in srgb, var(--b) var(--cm), var(--fw-text)); }
.badges-top { position: relative; align-self: stretch; padding: 20px 10px 10px; background: radial-gradient(105% 100% at 50% 0, color-mix(in srgb, var(--b) 34%, var(--fw-surface)), transparent); }
.is-not .badges-top { background: radial-gradient(105% 100% at 50% 0, color-mix(in srgb, var(--b) 12%, var(--fw-surface)), transparent); }
@media (prefers-color-scheme: dark) { :root:not([data-theme='light']) .is-not .badges-medal { opacity: .62; } }
[data-theme='dark'] .is-not .badges-medal { opacity: .62; }
.badges-tick { position: absolute; inset-block-start: 12px; inset-inline-end: 12px; inline-size: 26px; block-size: 26px; border-radius: 50%; display: grid; place-items: center; background: var(--fw-ok); color: var(--fw-surface); }
.badges-card > b { font-size: 17.5px; line-height: 1.3; padding-inline: 12px; overflow-wrap: anywhere; transition: color .15s; }
.badges-card > p { font-size: 14.5px; line-height: 1.4; padding: 3px 14px 0; text-wrap: balance; color: var(--fw-muted); }
.badges-how { margin-block: auto 0; padding: 14px 10px 12px; display: grid; gap: 4px; justify-items: center; color: var(--fw-muted); font-size: 14px; line-height: 1.35; }
.badges-steps { display: flex; gap: 11px; font-weight: 700; font-size: 13.5px; }
.badges-steps > span { display: inline-flex; align-items: center; gap: 4px; }
.badges-steps .is-got { color: var(--fw-text); }
.badges-count { align-self: stretch; border-block-start: 1px solid var(--fw-line); padding: 9px; font-size: 13.5px; font-weight: 600; color: var(--fw-muted); }

/* People. */
.badges-rows { margin-block-start: 14px; list-style: none; padding: 0; }
.badges-rows > li { position: relative; display: flex; align-items: center; gap: 14px; padding: 12px 20px; min-block-size: 70px; }
.badges-rows > li + li { border-block-start: 1px solid var(--fw-line); }
.badges-rows > .is-me { background: color-mix(in srgb, var(--fw-accent-soft) 55%, var(--fw-surface)); }
.badges-rows > li:first-child { border-start-start-radius: var(--fw-radius); border-start-end-radius: var(--fw-radius); }
.badges-rows > li:last-child { border-end-start-radius: var(--fw-radius); border-end-end-radius: var(--fw-radius); }
.badges-who { flex: 1; overflow-wrap: anywhere; }
.badges-who > :is(b, a, span) { display: block; }
.badges-who > a { color: var(--fw-text); font-weight: 700; text-decoration: none; transition: color .15s; }
.badges-who > a:hover { color: var(--fw-accent); }
.badges-has { display: flex; align-items: center; gap: 9px; inline-size: 116px; font-weight: 600; font-size: 15px; }
.badges-has > span::first-letter { text-transform: uppercase; }
.badges-chip { display: inline-block; padding: 1px 9px; border-radius: 99px; background: var(--fw-accent-soft); color: var(--fw-text); font-size: 12.5px; font-weight: 700; }
.badges-quotes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-block-start: 14px; }
.badges-quote { position: relative; padding: 22px 24px; display: flex; flex-direction: column; gap: 18px; background: linear-gradient(140deg, color-mix(in srgb, var(--b) 12%, var(--fw-surface)), var(--fw-surface) 55%); }
.badges-quote blockquote { margin: 0; font-size: 19px; line-height: 1.42; font-weight: 500; flex: 1; text-wrap: pretty; overflow-wrap: anywhere; }
/* Everyone with their number. */
.badges-wall { list-style: none; margin: 14px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(min(168px, 46%), 1fr)); gap: 12px; }
.badges-wall > li { position: relative; display: grid; justify-items: center; gap: 12px; padding: 20px 10px 14px; border-radius: 16px; background: radial-gradient(90% 80% at 50% 25%, color-mix(in srgb, var(--b) 18%, var(--fw-surface)), color-mix(in srgb, var(--b) 6%, var(--fw-surface))); }
.badges-wall > .is-me { box-shadow: inset 0 0 0 2px #e0a21a; } /* look: gold, as the plate */
.badges-wall .badges-person { gap: 7px; max-inline-size: 100%; font-size: 14.5px; font-weight: 600; }
.badges-wall .badges-person > a { flex: 0 1 auto; color: var(--fw-text); text-decoration: none; overflow-wrap: anywhere; }
.badges-wall .badges-person > a:hover { color: var(--fw-accent); }
.badges-wall > li > .badges-person ~ * { position: absolute; inset-block-start: 4px; inset-inline-end: 4px; }
.badges-person { display: flex; gap: 12px; align-items: center; }
.badges-person > :nth-child(2) { flex: 1; }

/* Choosing, and giving. */
.badges-look { display: flex; gap: 12px; margin-block-start: 12px; font-size: 16.5px; }
.badges-by { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 2px 5px; }
.badges-do { display: flex; gap: 4px; align-items: center; }
.badges-do form { display: contents; }
.is-hidden :is(.badges-medal, .badges-who > b) { opacity: .5; }
.badges-two { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 20px; align-items: start; }
.badges-form { display: grid; gap: 20px; }
.badges-form .badges-label { display: block; font-weight: 600; margin-block-end: 7px; }
.badges-to { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.badges-to > span { display: inline-flex; align-items: center; gap: 8px; min-block-size: 40px; padding-inline: 4px; border-radius: 99px; background: var(--fw-accent-soft); font-weight: 600; font-size: 15px; }
.badges-to button { display: grid; place-items: center; inline-size: 34px; block-size: 34px; border: 0; border-radius: 50%; background: none; color: inherit; cursor: pointer; }
.badges-pick { position: relative; }
.badges-found { position: absolute; z-index: 30; inset-inline: 0; inset-block-start: calc(100% + 6px); box-sizing: border-box; max-block-size: min(412px, var(--badges-room, 412px)); overflow-y: auto; margin: 0; padding: 6px; list-style: none; border-color: color-mix(in srgb, var(--fw-text) 22%, var(--fw-line)); box-shadow: 0 24px 48px -20px rgb(8 14 36 / .45); } /* look: a shadow */
.badges-found.is-empty { display: none !important; }
.badges-found li { display: flex; align-items: center; gap: 12px; min-block-size: 48px; padding: 5px 10px; border-radius: 10px; cursor: pointer; overflow-wrap: anywhere; }
.badges-found li:is(:hover, [aria-selected='true']) { background: var(--fw-accent-soft); }
.badges-found :is(b, bdi) { display: block; font-size: 15.5px; line-height: 1.35; }
.badges-found b { font-weight: 600; }
.badges-found bdi { font-size: 14px; text-align: start; }
.badges .badges-why { margin-block-start: 8px; color: var(--fw-muted); font-size: 15px; overflow-wrap: anywhere; }
.badges-heard { position: absolute; inline-size: 1px; block-size: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
.badges-tray { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.badges-tray button { display: grid; justify-items: center; align-content: start; gap: 8px; padding: 14px 6px 12px; border: 2px solid var(--fw-line); border-radius: 16px; background: var(--fw-surface); color: inherit; font: inherit; font-weight: 600; font-size: 14.5px; line-height: 1.25; cursor: pointer; overflow-wrap: anywhere; }
.badges-tray button:hover { border-color: var(--fw-muted); }
.badges-tray [aria-pressed='true'] { border-color: var(--fw-accent); background: var(--fw-accent-soft); }
.badges-wrong { color: var(--fw-danger); font-weight: 600; font-size: 14.5px; margin-block-start: 6px !important; }

@container (max-width: 720px) {
  .badges-hero { flex-direction: column; align-items: stretch; padding: 24px 20px 22px; gap: 18px; min-block-size: 0; }
  .badges-hero h1 { font-size: 33px; } .badges-hero p { font-size: 16.5px; } .badges-white { inline-size: 100%; }
  :is(.badges-fan, .badges-three, .badges-big) { order: -1; align-self: center; } .badges-big { padding: 0; } .badges-big img { inline-size: 200px; block-size: 200px; }
  .badges-fan img + img { margin-inline-start: -26px; } .badges-fan img:only-child { inline-size: 170px; block-size: 170px; }
  .badges-fan img:is(:first-child, :nth-child(5)):not(:only-child) { inline-size: 74px; block-size: 74px; } .badges-fan img:is(:nth-child(2), :nth-child(4)) { inline-size: 92px; block-size: 92px; } .badges-fan img:nth-child(3) { inline-size: 122px; block-size: 122px; }
  .badges-three { gap: 4px; } .badges-three li:nth-child(1) img { inline-size: 82px; block-size: 82px; } .badges-three li:nth-child(2) img { inline-size: 98px; block-size: 98px; } .badges-three li:nth-child(3) img { inline-size: 112px; block-size: 112px; }
  .badges-me { margin-block-start: 18px; }
  .badges-from { display: flex; margin-block-start: 18px; } .badges-from > span { flex: 1; }
  .badges-near { grid-template-columns: minmax(0, 1fr); gap: 10px; } .badges-near a { padding: 12px 14px; }
  .badges-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; } .badges-top .badges-medal { inline-size: 98px; block-size: 98px; }
  .badges-steps { gap: 6px; font-size: 12.5px; } .badges-steps img { inline-size: 18px; block-size: 18px; } .badges-how { padding-inline: 6px; } .badges-card > p { padding-inline: 9px; }
  :is(.badges-quotes, .badges-two) { grid-template-columns: minmax(0, 1fr); } .badges-quote { padding: 18px; } .badges-quote blockquote { font-size: 17.5px; }
  .badges-rows > li { padding-inline: 14px; gap: 11px; } .badges-has { inline-size: auto; }
  .badges-rows > .is-pick { flex-wrap: wrap; } .is-pick .badges-who { flex: 1 1 200px; } .is-pick .badges-do { flex: 1 1 100%; justify-content: space-between; padding-inline-start: 65px; }
  .badges-tray { grid-template-columns: repeat(2, minmax(0, 1fr)); } .badges-shelf { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (prefers-reduced-motion: reduce) { .badges * { transition: none !important; } .badges-card:hover { transform: none; } }
</style>

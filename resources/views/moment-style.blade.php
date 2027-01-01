{{-- Only on a page that shows the card. --}}
<style>
.badges-moment { position: fixed; z-index: 60; inset-block-end: 22px; inset-inline-start: 22px; box-sizing: border-box; inline-size: min(452px, calc(100vw - 24px)); display: flex; align-items: center; gap: 18px; padding: 18px 20px; border-radius: 24px; text-align: start; font-size: 16px; line-height: 1.5; color: #fff; /* look: on the badge's own color */
  background: radial-gradient(220px 200px at 16% 50%, color-mix(in srgb, var(--b) 92%, #fff), transparent 76%), linear-gradient(115deg, color-mix(in srgb, var(--b) 45%, #080b16), #0d1226 75%); /* look: the badge's own color, dark in every theme */
  box-shadow: 0 34px 60px -22px rgb(4 8 24 / .85), inset 0 0 0 1px rgb(255 255 255 / .12); } /* look: a shadow */
[dir='rtl'] .badges-moment { background: radial-gradient(220px 200px at 84% 50%, color-mix(in srgb, var(--b) 92%, #fff), transparent 76%), linear-gradient(245deg, color-mix(in srgb, var(--b) 45%, #080b16), #0d1226 75%); } /* look: the badge's own color, dark in every theme */
.badges-moment.is-in { position: relative; inset: auto; inline-size: auto; z-index: auto; }
.badges-moment-m { position: relative; flex: none; display: flex; filter: drop-shadow(0 12px 12px rgb(0 0 0 / .45)); }
.badges-moment-m img { max-inline-size: none; }
.badges-moment-m .badges-medal + .badges-medal { margin-inline-start: -46px; }
.badges-moment-t { min-inline-size: 0; flex: 1; overflow-wrap: anywhere; }
.badges-moment small { display: block; color: #d9e0f7; font-size: 14px; font-weight: 600; } /* look: on the dark card */
.badges-moment b { display: block; font-size: 21px; line-height: 1.2; letter-spacing: -.01em; padding-inline-end: 24px; }
.badges-moment.is-in b { padding: 0; }
.badges-moment p { margin: 4px 0 0; color: #dbe2f6; font-size: 15px; line-height: 1.4; } /* look: on the dark card */
.badges-moment-do { display: flex; flex-wrap: wrap; gap: 8px; margin-block-start: 12px; }
.badges-moment-do form { display: contents; }
.badges-moment-do :is(a, button) { display: inline-flex; align-items: center; min-block-size: 44px; padding: 0 14px; border: 0; border-radius: 99px; background: #fff; color: #111a2e; font: inherit; font-size: 14.5px; font-weight: 600; text-decoration: none; cursor: pointer; } /* look: on the dark card */
.badges-moment-do form button { background: rgb(255 255 255 / .16); color: #fff; } /* look: on the dark card */
.badges-moment-x { position: absolute; inset-block-start: 6px; inset-inline-end: 6px; inline-size: 44px; block-size: 44px; display: grid; place-items: center; border: 0; border-radius: 50%; background: none; color: #d9e0f7; cursor: pointer; } /* look: on the dark card */
.badges-moment i { position: absolute; inset: 50% auto auto 50%; inline-size: 9px; block-size: 9px; margin: -4px; border-radius: 2px; background: var(--h); opacity: 0; }
.badges-moment.is-gone { opacity: 0; transition: opacity .25s; }
@media (prefers-reduced-motion: no-preference) {
  .badges-moment.is-new { animation: badges-in .5s cubic-bezier(.2, 1.2, .3, 1) both; }
  .is-new .badges-moment-m:not(.is-many) > .badges-medal { animation: badges-spin 1s .1s cubic-bezier(.2, .9, .25, 1) both; }
  .is-new i { animation: badges-spark 1s .55s ease-out both; }
}
@keyframes badges-in { from { translate: 0 130%; opacity: 0; } }
@keyframes badges-spin { from { transform: perspective(500px) rotateY(-540deg) scale(.4); } }
@keyframes badges-spark { 0% { opacity: 1; transform: rotate(var(--a)) translateY(-30px); } 100% { opacity: 0; transform: rotate(var(--a)) translateY(calc(-86px - var(--d))) rotate(200deg) scale(.5); } }
@media (max-width: 560px) { .badges-moment:not(.is-in) { inset-inline: 12px; inset-block-end: max(84px, calc(env(safe-area-inset-bottom) + 74px)); inline-size: auto; gap: 14px; padding: 16px 14px; } .badges-moment:not(.is-in) .badges-moment-m img { inline-size: 92px; block-size: 92px; } .badges-moment:not(.is-in) .is-many img { inline-size: 64px; block-size: 64px; } .badges-moment:not(.is-in) b { font-size: 19px; } }
</style>

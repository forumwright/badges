{{-- A badge in the band on top of a course's page. The band is dark in every theme, so the words on it are light. --}}
<style>
.bgp-earn, .bgp-way { box-sizing: border-box; color: #fff; text-decoration: none; overflow-wrap: anywhere; } /* look: on the dark band */
:is(.bgp-earn, .bgp-way) :is(p, b, small) { margin: 0; }
:is(.bgp-earn, .bgp-way) img { display: block; max-inline-size: none; will-change: transform; }
:is(.bgp-earn, .bgp-way):hover { color: #fff; } /* look: on the dark band */
.bgp-earn { flex: none; inline-size: 318px; max-inline-size: 100%; display: grid; justify-items: center; text-align: center; padding: 20px 24px 22px; border: 1px solid rgb(255 255 255 / .18); border-radius: 26px; background: rgb(255 255 255 / .09); transition: background .15s; } /* look: on the dark band */
.bgp-earn:hover { background: rgb(255 255 255 / .14); } /* look: on the dark band */
.bgp-earn img { filter: drop-shadow(0 18px 18px rgb(0 0 0 / .45)); } /* look: a shadow */
.bgp-earn p { text-wrap: balance; font-size: 14.5px; line-height: 1.5; color: #e9eefc; margin-block-start: 10px; } /* look: on the dark band */
.bgp-earn b { font-size: 23px; font-weight: 800; line-height: 1.2; margin-block-start: 2px; }
.bgp-earn small { font-size: 13.5px; line-height: 1.5; color: #d3dcf3; margin-block-start: 5px; } /* look: on the dark band */
.bgp-way { display: grid; justify-items: center; max-inline-size: 168px; margin: 18px auto 0; padding-block-start: 14px; border-block-start: 1px solid rgb(255 255 255 / .16); font-size: 14px; line-height: 1.35; text-align: center; } /* look: on the dark band */
.bgp-way b { font-size: 16px; margin-block-start: 6px; }
.bgp-way small { font-size: 13.5px; color: #dfe6f8; } /* look: on the dark band */
.bgp-way img { transition: transform .18s; }
.bgp-way:hover img { transform: translateY(-3px); }
.bgp-fill { position: relative; display: block; }
.bgp-fill img + img { position: absolute; inset: 0; clip-path: inset(calc(3% + (100 - var(--p)) * .75%) 0 0 0); }
@media (max-width: 760px) {
  .bgp-earn { inline-size: 100%; grid-template-columns: 118px minmax(0, 1fr); column-gap: 14px; justify-items: start; text-align: start; padding: 14px 16px 14px 10px; }
  .bgp-earn img { inline-size: 118px; block-size: 118px; grid-row: 1 / 4; }
  .bgp-earn p { margin: 0; align-self: end; }
  .bgp-earn b { font-size: 21px; margin: 0; }
  .bgp-earn small { margin: 0; align-self: start; }
}
@media (prefers-reduced-motion: reduce) { .bgp-way img { transition: none; } .bgp-way:hover img { transform: none; } }
</style>

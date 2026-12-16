<style>
.dx{display:flex;flex-direction:column;gap:16px;color:var(--ink);--bar2:color-mix(in srgb,var(--bar) 38%,#fff)}
.dx *{box-sizing:border-box}
.dx .tnum{font-variant-numeric:tabular-nums}
.dx :focus-visible{outline:2px solid var(--acc);outline-offset:2px}
.dx .good{color:var(--green)} .dx .warn{color:#C4731F} .dx .bad{color:var(--red)}
.dx-pad{padding:18px 22px}
.dx-h3{font-size:15px;font-weight:700;margin:0}
.dx-sub{color:var(--muted);font-size:12.5px;margin-top:3px}
.dx-eyebrow{font-size:10.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--acc)}

/* hero */
.dx-hero{display:flex;gap:26px;align-items:stretch;padding:24px 26px;background:var(--surface)}
.dx .card,.dx-hero,.dx-strip,.dx-glance{background:var(--surface)}
.dx-hero .l{flex:1;min-width:0}
.dx-hero h1{font-size:30px;font-weight:700;letter-spacing:-.6px;margin:6px 0 0;line-height:1.15}
.dx-hero p{margin:8px 0 18px;color:var(--muted);line-height:1.5}
.dx-hero p b{color:#8A5A00;font-weight:600}
.dx-acts{display:flex;gap:10px;flex-wrap:wrap}
.dx-b{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:999px;font-weight:600;font-size:13px;text-decoration:none;white-space:nowrap;border:0;cursor:pointer;font-family:inherit}
.dx-b.p{background:var(--btn);color:var(--btntx);box-shadow:0 6px 18px var(--btnsh)}
.dx-b.g{background:var(--surface);color:var(--acc);box-shadow:0 2px 10px rgba(31,41,80,.12)}
.dx-b:hover{transform:translateY(-1px)}
.dx-glance{width:400px;flex:none;background:var(--surface);border:1px solid var(--ln);border-radius:14px;padding:18px 20px}
.dx-glance .t{font-weight:600;margin-bottom:12px}.dx-glance .t span{color:var(--muted);font-weight:400}
.dx-glance .g{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.dx-glance .v{font-size:24px;font-weight:600}.dx-glance .k{color:var(--muted);font-size:12px}

/* filters */
.dx-fbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.dx-chip{padding:9px 16px;border-radius:99px;background:var(--surface);box-shadow:0 2px 10px rgba(31,41,80,.09);color:var(--muted);font-weight:500;text-decoration:none;font-size:13px;border:0;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:8px}
.dx-chip:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(31,41,80,.14)}
.dx-chip.on{background:var(--acct);color:var(--acc);font-weight:600}
.dx-dates{display:inline-flex;align-items:center;gap:6px;background:var(--surface);box-shadow:0 2px 10px rgba(31,41,80,.09);border-radius:99px;padding:4px 4px 4px 14px}
.dx-date{font-size:13px;font-weight:600;padding:5px 6px;border:0;background:transparent;color:var(--ink);outline:none;font-family:inherit}
.dx-to{color:var(--muted);font-size:12.5px}
.dx-fnote{margin-left:auto;color:var(--muted);font-size:13px;display:flex;gap:10px;align-items:center}
.dx-fnote a{color:var(--ink);font-weight:600;text-decoration:none}

/* kpis */
.dx-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
.dx-kpi{padding:16px 18px;min-width:0}
.dx-kpi .t{color:var(--muted);display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:12.5px}
.dx-kpi .ico{width:26px;height:26px;border-radius:9px;background:var(--acct);color:var(--acc);display:grid;place-items:center;flex:none}
.dx-kpi .ico svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.dx-kpi .vr{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap;margin:8px 0 4px}
.dx-kpi .v{font-size:28px;font-weight:700;letter-spacing:-.5px;line-height:1.1}
.dx-kpi .s{color:var(--muted);font-size:12px}
.dx-d{font-size:11.5px;font-weight:600;padding:2px 8px;border-radius:99px;white-space:nowrap}
.dx-d.up{background:var(--green-soft);color:var(--green)}
.dx-d.dn{background:var(--red-soft);color:var(--red)}

/* strip */
.dx-strip{padding:12px 16px;display:flex;align-items:center;gap:26px;flex-wrap:wrap}
.dx-strip .it{display:flex;align-items:center;gap:10px}
.dx-strip .ic{width:30px;height:30px;border-radius:50%;background:var(--acct);color:var(--acc);display:grid;place-items:center;flex:none}
.dx-strip b{font-size:15px;font-weight:700;display:block}
.dx-strip span.s{color:var(--muted);font-size:12px}
.dx-strip .all{margin-left:auto}

/* two cols */
.dx-two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);gap:14px}
.dx-donut{display:flex;gap:22px;align-items:center;margin-top:16px;flex-wrap:wrap}
.dx-ring{position:relative;width:190px;height:190px;border-radius:50%;flex:none}
.dx-ring .in{position:absolute;inset:30px;border-radius:50%;background:var(--surface);display:flex;flex-direction:column;align-items:center;justify-content:center}
.dx-ring .n{font-size:30px;font-weight:700;line-height:1.1}.dx-ring small{font-size:12px;color:var(--muted)}
.dx-leg{flex:1;min-width:170px;display:grid;gap:4px}
.dx-leg a{display:flex;align-items:center;gap:8px;text-decoration:none;color:inherit;padding:5px 8px;margin:0 -8px;border-radius:9px}
.dx-leg a:hover{background:var(--fill)}
.dx-leg i{width:8px;height:8px;border-radius:50%;flex:none}
.dx-leg span{flex:1;font-size:13px}.dx-leg b{font-weight:600;font-size:13px}
.dx-empty{color:var(--muted);font-size:13px;padding:24px 0;text-align:center}
.dx-chartwrap{position:relative;height:270px;margin-top:16px}
.dx-seg{display:inline-flex;background:var(--fill);border-radius:99px;padding:4px;box-shadow:inset 0 0 0 1px var(--ln)}
.dx-seg button{border:0;background:none;padding:8px 18px;border-radius:99px;font:600 13px/1 inherit;color:var(--muted);cursor:pointer;transition:background .2s,color .2s,box-shadow .2s}
.dx-seg button.on{background:var(--surface);color:var(--acc);box-shadow:0 2px 10px rgba(31,41,80,.12)}
.dx-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}

/* sla by priority */
.dx-prio{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:22px;margin-top:16px}
.dx-prio .r{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;font-size:13.5px}
.dx-bar{height:8px;border-radius:9px;background:var(--track);overflow:hidden}
.dx-bar i{display:block;height:100%;background:var(--bar);border-radius:9px}

/* banner */
.dx-deep{border-radius:20px;padding:22px 26px;color:#fff;display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;background:linear-gradient(110deg,var(--acc),color-mix(in srgb,var(--acc) 70%,#000))}
.dx-deep h4{font-size:12px;letter-spacing:.9px;text-transform:uppercase;font-weight:700;margin:0 0 10px}
.dx-deep .stats{display:flex;gap:28px;flex-wrap:wrap}
.dx-deep .stats span{display:block;font-size:11.5px;opacity:.85}
.dx-deep .stats b{font-size:22px;font-weight:700}.dx-deep .stats small{font-size:13px;opacity:.85;margin-left:3px}
.dx-mini{display:flex;gap:5px;align-items:flex-end;height:70px;flex:1;max-width:520px;min-width:200px}
.dx-mini i{flex:1;background:rgba(255,255,255,.28);border-radius:5px 5px 2px 2px;min-height:4px}
.dx-mini i.on{background:#fff}
.dx-foot{color:var(--muted);font-size:12px}

@media (max-width:1280px){.dx-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:1100px){.dx-hero{flex-wrap:wrap}.dx-glance{width:100%}.dx-two{grid-template-columns:1fr}}
@media (max-width:640px){.dx-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.dx-hero h1{font-size:24px}.dx-fnote{margin-left:0}.dx-glance .g{grid-template-columns:repeat(2,1fr)}}

/* role dashboards: tiles, queue row, workload */
.dx-grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(190px,1fr))}
.dx-tile{display:block;color:inherit;text-decoration:none}
.dx-tile.lnk:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(31,41,80,.12)}
.dx-nodata{font-size:15px;font-weight:600;color:var(--muted)}
.dx-now{font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--acc);background:var(--acct);padding:2px 7px;border-radius:99px}
.dx-avg{color:var(--muted);font-size:12px;margin-left:2px}
.dx-notice{background:var(--acct);color:var(--ink);border-radius:10px;padding:8px 14px;font-size:13px}
.dx-wl{display:grid;gap:10px;margin-top:14px}
.dx-wl .r{display:grid;grid-template-columns:minmax(0,1fr) 120px 54px;gap:10px;align-items:center;font-size:13px}
.dx-wl .r span.n{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dx-wl .b{height:8px;border-radius:9px;background:var(--track);overflow:hidden}
.dx-wl .b i{display:block;height:100%;border-radius:9px;background:var(--green)}
.dx-wl .b i.amber{background:#C4731F}.dx-wl .b i.red{background:var(--red)}
.dx-rows{display:grid;gap:8px;margin-top:12px}
.dx-rows a,.dx-rows div.row{display:flex;justify-content:space-between;gap:10px;align-items:center;font-size:13px;color:inherit;text-decoration:none;padding:7px 10px;margin:0 -10px;border-radius:9px}
.dx-rows a:hover{background:var(--fill)}
.dx-three{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
@media (max-width:1100px){.dx-three{grid-template-columns:1fr}}
@media (max-width:640px){.dx-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dx-wl .r{grid-template-columns:minmax(0,1fr) 80px 48px}.dx-fbar{gap:8px}.dx-chip{padding:8px 12px}}
</style>

{{-- Technician pages in the office shell: small helpers (theme tokens only, no colours or fonts here). --}}
<style>
  .dx .dg2>.dc2{min-width:0}
  .tj-now{border:1px solid var(--ln);border-radius:12px;padding:14px 16px;display:flex;flex-direction:column;gap:8px;background:var(--surface)}
  .tj-now+.tj-now{margin-top:2px}
  .tj-tags{display:flex;gap:6px;flex-wrap:wrap}
  .tj-t{font:600 11px var(--font-body);border-radius:6px;padding:2px 8px;background:var(--soft);color:var(--muted)}
  .tj-t.am{background:var(--pop-amb-b);color:var(--pop-amb)}
  .tj-t.cr{background:var(--pop-red-b);color:var(--pop-red)}
  .tj-t.ok{background:var(--pop-ok-b);color:var(--pop-ok)}
  .tj-t.bl{background:var(--pop-blue-b);color:var(--pop-blue)}
  .tj-now h4{font:700 15.5px var(--font-display);margin:0;letter-spacing:-.01em}
  .tj-now .m{font-size:12px;color:var(--muted)}
  .tj-act{display:flex;gap:8px;flex-wrap:wrap;margin-top:4px}
  .tj-tl{list-style:none;margin:0;padding:0}
  .tj-tl li{display:flex;align-items:flex-start;gap:12px;padding:11px 0;border-top:1px solid var(--ln)}
  .tj-tl li:first-child{border-top:0}
  .tj-tl .dt{width:9px;height:9px;border-radius:50%;background:var(--subtle);margin-top:6px;flex:none}
  .tj-tl .dt.now{background:var(--acc)}
  .tj-tl .dt.nx{background:var(--pop-red)}
  .tj-tl .tx{min-width:0;flex:1}
  .dx .tj-tl .tx a{font-weight:700;font-size:13.5px;color:var(--ink)}
  .tj-tl .tx small{display:block;color:var(--muted);font-size:12px;margin-top:1px}
  .tj-tl .st{font:700 12px var(--font-body);color:var(--ink);white-space:nowrap}
  .tj-ct{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
  .tj-ct a{display:inline-flex;gap:8px;align-items:center;height:34px;padding:0 14px;border-radius:var(--r-ctl);border:1px solid var(--ln);background:var(--surface);font:600 12.5px var(--font-body);color:var(--muted)}
  .tj-ct a.on{background:var(--gr);color:var(--btntx);border-color:transparent}
  .tj-ct a b{font:700 11px var(--font-body);opacity:.85}
  .tj-sr{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
  .tj-sr .xin{flex:1;min-width:180px}
  .tj-pf{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
  .tj-pf>div{border:1px solid var(--ln);border-radius:12px;padding:12px 14px;background:var(--surface)}
  .tj-pf small{display:block;color:var(--subtle);font-size:11px;text-transform:uppercase;letter-spacing:.06em}
  .tj-pf b{font-size:14px;word-break:break-word}
  @media (max-width:900px){
    .dx .dg2>.dc2{grid-column:span 12!important}
  }
  @media (max-width:700px){
    .tj-stack thead{display:none}
    .tj-stack,.tj-stack tbody,.tj-stack tr,.tj-stack td{display:block;width:100%}
    .tj-stack tr{padding:10px 0;border-top:1px solid var(--ln)}
    .tj-stack td{border:0!important;padding:4px 2px!important;text-align:left!important}
    .tj-stack td[data-l]::before{content:attr(data-l) ": ";color:var(--subtle);font-size:11px;text-transform:uppercase;letter-spacing:.06em}
  }
</style>

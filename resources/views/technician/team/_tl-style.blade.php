{{-- Team Lead pages in the office shell: small helpers (theme tokens only, no colours or fonts here). --}}
<style>
  .tl-f{display:inline-flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
  .tl-f .xin{width:auto;min-width:130px;height:34px}
  .tl-f .xb{height:34px}
  .tl-cols{display:grid;grid-template-columns:1fr 1fr;gap:24px;font-size:13px}
  .tl-cols ul{margin:8px 0 0;padding-left:18px;line-height:1.7;color:var(--muted)}
  .dx .dg2>.dc2{min-width:0}
  @media (max-width:900px){
    .dx .dg2>.dc2{grid-column:span 12!important}
    .tl-cols{grid-template-columns:1fr}
  }
  @media (max-width:700px){
    .tl-stack thead{display:none}
    .tl-stack,.tl-stack tbody,.tl-stack tr,.tl-stack td{display:block;width:100%}
    .tl-stack tr{padding:10px 0;border-top:1px solid var(--ln)}
    .tl-stack td{border:0!important;padding:4px 2px!important;text-align:left!important}
    .tl-stack td[data-l]::before{content:attr(data-l) ": ";color:var(--subtle);font-size:11px;text-transform:uppercase;letter-spacing:.06em}
    .tl-f{justify-content:flex-start;width:100%}
    .tl-f .xin{flex:1;min-width:0}
  }
</style>

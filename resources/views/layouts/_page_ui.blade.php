{{--
    Company admin page components of the new design (Company_Admin.html): page header, buttons, search bar,
    table card, status dots, form fields, pager. Include once inside @section('content') of an office page:
        @include('layouts._page_ui')
    Colours and fonts come from the theme tokens (layouts/_theme, layouts/admin), never hardcoded, so the
    company colour, Sage/Mint and Dark all apply.
--}}
<style>
  .xph{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:16px;min-width:0}
  .xph-t{min-width:0}
  .xph h1{font:800 24px/1.12 var(--font-display);letter-spacing:-.02em;margin:0;color:var(--ink)}
  .xsub{font:400 12.5px/1.45 var(--font-body);color:var(--muted);margin-top:4px;max-width:64ch}
  .xacts{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:flex-end}

  .xb{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);font:600 12.5px var(--font-body);cursor:pointer;white-space:nowrap;text-decoration:none;transition:transform .1s,filter .15s}
  .xb:hover{filter:brightness(.98)}.xb:active{transform:translateY(1px)}
  .xb.pri{background:var(--btn);color:var(--btntx);border-color:transparent;box-shadow:0 6px 16px var(--btnsh)}
  .xb svg{width:15px;height:15px;flex:none}

  .xbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
  .xbar form{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0;flex:1}
  .xsrch{position:relative;display:flex;align-items:center;gap:8px;height:36px;padding:0 12px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);color:var(--subtle);min-width:250px;flex:0 1 320px}
  .xsrch svg{width:15px;height:15px;flex:none}
  .xsrch input{border:0;outline:0;background:transparent!important;font:500 12.5px var(--font-body);color:var(--ink);width:100%;padding:0}
  .xsrch:focus-within{border-color:var(--acc)}
  .xspin{width:12px;height:12px;border:2px solid var(--ln);border-top-color:var(--acc);border-radius:50%;display:none;animation:xspin .8s linear infinite;flex:none}
  @keyframes xspin{to{transform:rotate(360deg)}}
  .xtabs{display:flex;gap:2px;flex-wrap:wrap;background:var(--field);border-radius:11px;padding:3px}
  .xtabs button{border:0;background:none;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);cursor:pointer;white-space:nowrap}
  .xtabs button.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xclear{display:inline-flex;align-items:center;height:36px;padding:0 12px;border-radius:10px;border:1px dashed var(--ln);font:600 12px var(--font-body);color:var(--muted);text-decoration:none}
  .xclear:hover{color:var(--red);border-color:var(--red)}

  .xc{background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow);min-width:0}
  .xc-t{padding:6px 6px 4px;overflow-x:auto}
  .xtbl{width:100%;border-collapse:collapse}
  .xtbl th{text-align:left;font:600 9.5px var(--font-body);letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  .xtbl td{padding:9px 10px;border-top:1px solid var(--ln);font:500 12.5px/1.3 var(--font-body);color:var(--ink);vertical-align:middle}
  .xtbl td.b{font-weight:700}
  .xtbl .r{text-align:right}
  .xtbl tbody tr:hover td{background:var(--fill2)}
  .xtbl tbody tr:hover td:first-child{border-radius:8px 0 0 8px}.xtbl tbody tr:hover td:last-child{border-radius:0 8px 8px 0}
  .xempty{padding:34px 16px;text-align:center;color:var(--muted);font:500 12.5px var(--font-body)}
  .xempty a{color:var(--acc);font-weight:700;text-decoration:none}
  .xfoot{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:9px 10px 6px;font:500 11.5px var(--font-body);color:var(--subtle)}

  /* status: a dot and a word */
  .xsd{display:inline-flex;align-items:center;gap:7px;font:600 12px var(--font-body);color:var(--ink);white-space:nowrap}
  .xsd i{width:7px;height:7px;border-radius:50%;background:var(--tc);flex:none}
  .t-ok{--tc:var(--green)}.t-amb{--tc:var(--amber)}.t-cor{--tc:var(--red)}.t-mu{--tc:var(--subtle)}

  .xrow{display:flex;gap:4px;justify-content:flex-end;align-items:center}
  .xic{position:relative;display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:9px;border:1px solid transparent;background:transparent;cursor:pointer;color:var(--muted);transition:all .12s;text-decoration:none}
  .xic:hover{background:var(--field);border-color:var(--ln);color:var(--ink)}
  .xic svg{width:15px;height:15px}
  .xic.rea:hover{color:var(--green)}.xic.sus:hover{color:var(--amber)}
  .xic::after{content:attr(data-tip);position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:var(--ink);color:var(--surface);font-size:10px;font-weight:600;padding:4px 8px;border-radius:6px;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .12s;z-index:10}
  .xic:hover::after{opacity:1}

  /* pager */
  .xpg{display:flex;align-items:center;justify-content:space-between;margin-top:14px;flex-wrap:wrap;gap:12px;font:500 12px var(--font-body);color:var(--muted)}
  .xpg strong{color:var(--ink);font-weight:700}
  .xpg-r{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
  .xpg select{font:600 12px var(--font-body);height:30px;padding:0 10px;border-radius:9px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);outline:none;cursor:pointer}
  .xpn{display:flex;align-items:center;gap:4px}
  .xpn a,.xpn span{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font:600 12px var(--font-body);color:var(--ink);background:var(--surface);border:1px solid var(--ln);border-radius:9px;text-decoration:none}
  .xpn a:hover{background:var(--field)}
  .xpn .on{background:var(--btn);color:var(--btntx);border-color:transparent}
  .xpn .off{color:var(--subtle);background:var(--fill2);pointer-events:none}
  .xpn .dots{border:0;background:transparent;color:var(--subtle);min-width:18px}

  /* forms */
  .xin,select.xin{width:100%;height:38px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:0 12px;font:500 13px var(--font-body);color:var(--ink);outline:0;box-sizing:border-box}
  select.xin{appearance:none;-webkit-appearance:none;padding-right:32px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%238B89A0' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center}
  .xin:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .xin:disabled{background:var(--field);color:var(--subtle)}
  .xin.bad{border-color:var(--red)}
  .xf{display:flex;flex-direction:column;gap:6px;min-width:0}
  .xf>label{font:600 12px var(--font-body);color:var(--ink)}
  .xf small{font:500 11px var(--font-body);color:var(--subtle)}
  .xf small.er{color:var(--red);font-weight:600}
  .xf small.live{color:var(--acc);font-weight:700}
  .xchk{display:flex;align-items:flex-start;gap:10px;cursor:pointer;user-select:none}
  .xchk input[type=checkbox]{appearance:none;-webkit-appearance:none;width:18px;height:18px;border:1.5px solid var(--ln);border-radius:5px;cursor:pointer;position:relative;flex-shrink:0;background:var(--surface);margin-top:1px}
  .xchk input:checked{background:var(--btn);border-color:var(--acc)}
  .xchk input:checked::after{content:'';position:absolute;left:5px;top:1px;width:4px;height:9px;border:solid var(--btntx);border-width:0 2px 2px 0;transform:rotate(45deg)}
  .xchk b{display:block;font:600 12.5px var(--font-body);color:var(--ink)}
  .xchk small{display:block;font:500 11.5px/1.4 var(--font-body);color:var(--muted);margin-top:2px}

  /* page caption and usage rows */
  .xcap{font:600 10.5px var(--font-body);letter-spacing:.12em;text-transform:uppercase;color:var(--subtle);margin-bottom:5px}
  .xc-l{padding:4px 14px}
  .xch{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:14px 16px 0}
  .xch h3{font:700 14px var(--font-display);margin:0;color:var(--ink)}
  .xch small{display:block;font:500 11.5px var(--font-body);color:var(--muted);margin-top:2px}
  .xwl{display:flex;flex-direction:column}
  .xwr{display:grid;grid-template-columns:240px 1fr 52px;gap:14px;align-items:center;padding:10px 2px;border-top:1px solid var(--ln)}
  .xwr:first-child{border-top:0}
  .xwr .nm b{display:block;font:600 13px var(--font-body);color:var(--ink)}
  .xwr .nm small{font:500 11.5px var(--font-body);color:var(--muted)}
  .xwr .pc{text-align:right;font:700 13px var(--font-display);color:var(--ink)}
  .xwr .pc.mu{color:var(--subtle);font-weight:500}
  .xbarm{display:block;height:8px;border-radius:4px;background:var(--field);overflow:hidden;width:100%}
  .xbarm>i{display:block;height:100%;border-radius:4px;background:var(--tc,var(--green))}
  .xbarm.none{background:transparent;border:1px dashed var(--ln)}
  .xnote{display:flex;gap:10px;align-items:flex-start;padding:11px 14px;border-radius:12px;border:1px solid var(--ln);font:500 12.5px/1.45 var(--font-body);color:var(--ink);margin-bottom:12px;background:var(--surface);border-left:3px solid var(--tc)}

  /* settings form: label and hint on the left, the control on the right */
  .xsf{display:flex;flex-direction:column}
  .xfr{display:grid;grid-template-columns:260px minmax(0,1fr);gap:16px;align-items:center;padding:11px 0;border-top:1px solid var(--ln)}
  .xfr:first-child{border-top:0;padding-top:2px}
  .xfr>label{font:600 13px var(--font-body);color:var(--ink)}
  .xfr>label small{display:block;font:500 11.5px var(--font-body);color:var(--muted);margin-top:2px}
  .xfr .xin{max-width:420px}
  .xfr .xerr{grid-column:2;color:var(--red);font:600 12px var(--font-body);margin-top:-4px}
  .xgrp{font:600 10.5px var(--font-body);letter-spacing:.12em;text-transform:uppercase;color:var(--subtle);padding:12px 0 2px;border-top:1px solid var(--ln)}
  .xgrp:first-child{border-top:0;padding-top:2px}
  .xok{display:flex;align-items:center;gap:8px;background:color-mix(in srgb,var(--green) 12%,var(--surface));color:var(--green);border-radius:10px;padding:8px 12px;font:600 12.5px var(--font-body);margin:0 0 12px}

  /* toggle switch on a real checkbox: <label class="xtg"><input type="checkbox" ...><i></i></label> */
  .xtg{position:relative;display:inline-block;width:40px;height:23px;flex:none;cursor:pointer}
  .xtg input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
  .xtg i{position:absolute;inset:0;border-radius:12px;background:var(--field);border:1px solid var(--ln);transition:background .15s}
  .xtg i::after{content:"";position:absolute;top:2px;left:2px;width:17px;height:17px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:left .15s}
  .xtg input:checked+i{background:var(--btn);border-color:transparent}
  .xtg input:checked+i::after{left:19px}
  .xtg input:focus-visible+i{box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 25%,transparent)}
  .xnoteg{font:500 12px/1.5 var(--font-body);color:var(--muted);margin:12px 2px 0;max-width:72ch}

  @media (max-width:720px){
    .xfr{grid-template-columns:1fr;gap:6px}
    .xfr .xerr{grid-column:1}
    .xwr{grid-template-columns:1fr 52px}
    .xwr .br{grid-column:1 / -1;grid-row:2}
    .xph{flex-direction:column;align-items:stretch}
    .xacts{justify-content:flex-start}
    .xsrch{min-width:0;flex:1 1 100%}
  }
</style>

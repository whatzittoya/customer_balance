<style>
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent;}
html{background:#e9e9ef;}
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;color:#1c1c28;font-size:15px;line-height:1.4;}
a{color:inherit;text-decoration:none;}
button{font:inherit;cursor:pointer;}
.shell{max-width:480px;margin:0 auto;min-height:100vh;min-height:100dvh;background:#f7f7f9;position:relative;padding-bottom:calc(28px + env(safe-area-inset-bottom));}
.ic{flex:none;display:block;}
/* header */
.top{position:sticky;top:0;z-index:20;background:#fff;height:calc(60px + env(safe-area-inset-top));padding:env(safe-area-inset-top) 12px 0;display:flex;align-items:center;gap:6px;box-shadow:0 1px 0 rgba(0,0,0,.05);}
.top .logo{display:flex;align-items:center;gap:8px;min-width:0;flex:1;padding-left:6px;font-weight:800;font-size:17px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.top .logo img{height:34px;max-width:140px;object-fit:contain;}
.top h1{flex:1;margin:0;font-size:18px;font-weight:700;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.iconbtn{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;border:0;background:none;color:#1c1c28;position:relative;}
.iconbtn:active{background:#f1f1f5;}
.badge{position:absolute;top:3px;right:3px;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#e11d48;color:#fff;font-size:11px;font-weight:700;display:grid;place-items:center;border:2px solid #fff;}
/* coloured band + member card */
.band{height:150px;background:linear-gradient(120deg,var(--secondary),var(--primary));border-radius:0 0 28px 28px;margin-bottom:-120px;}
.member{position:relative;margin:0 16px;background:#fff;border-radius:18px;padding:18px;box-shadow:0 10px 30px rgba(20,20,43,.10);}
.member .lbl{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#8b8b9a;}
.member .name{font-weight:700;font-size:17px;margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.member .bal{font-weight:800;font-size:18px;color:var(--primary);margin-top:3px;white-space:nowrap;}
.member .hello{font-size:13px;color:#6b6b7b;margin-top:12px;}
.cols{display:flex;justify-content:space-between;gap:12px;}
.cols>div:last-child{text-align:right;}
.tierrow{display:flex;align-items:center;justify-content:space-between;margin-top:16px;font-weight:700;letter-spacing:.02em;}
.tierrow .cur{display:flex;align-items:center;gap:8px;text-transform:uppercase;}
.tierrow .nxt{display:flex;align-items:center;gap:6px;color:#55556a;text-transform:uppercase;}
.medal{width:18px;height:18px;border-radius:50%;background:var(--c,#b45309);box-shadow:inset 0 -3px 0 rgba(0,0,0,.18),inset 0 2px 0 rgba(255,255,255,.35);}
.chip-arrow{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--primary) 12%,#fff);color:var(--primary);}
.bar{height:8px;border-radius:4px;background:#e7e7ee;margin-top:10px;overflow:hidden;}
.bar>i{display:block;height:100%;border-radius:4px;background:var(--primary);}
.spendnote{font-size:14px;margin-top:8px;color:#3b3b4c;}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;border:0;border-radius:999px;padding:13px 16px;font-weight:700;font-size:16px;background:var(--primary);color:var(--on-primary);}
.btn:active{filter:brightness(.92);}
.btn.ghost{background:#fff;color:var(--primary);border:1.5px solid var(--primary);}
.btn.soft{background:color-mix(in srgb,var(--primary) 10%,#fff);color:var(--primary);}
.btn[disabled]{opacity:.5;}
.member .btn{margin-top:16px;}
/* tabs */
.pills{display:flex;gap:6px;padding:22px 16px 6px;overflow-x:auto;scrollbar-width:none;}
.pills::-webkit-scrollbar{display:none;}
.pills a,.pills button{flex:1;white-space:nowrap;border:0;background:none;padding:11px 14px;border-radius:14px;font-weight:600;color:#9a9aab;font-size:15px;text-align:center;}
.pills .on{background:color-mix(in srgb,var(--primary) 12%,#fff);color:var(--primary);}
.pane{display:none;}
.pane.on{display:block;}
.tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:10px 16px 4px;}
.tile{background:#fff;border-radius:14px;padding:14px 6px 12px;display:flex;flex-direction:column;align-items:center;gap:8px;font-weight:600;font-size:14px;box-shadow:0 2px 10px rgba(20,20,43,.06);text-align:center;}
.tile .ti{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,color-mix(in srgb,var(--secondary) 18%,#fff),color-mix(in srgb,var(--primary) 18%,#fff));color:var(--primary);}
.sechead{display:flex;justify-content:space-between;align-items:baseline;padding:24px 16px 10px;}
.sechead h2{margin:0;font-size:19px;font-weight:700;}
.sechead a{color:var(--primary);font-weight:700;font-size:15px;}
/* carousels */
.rail{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding:0 16px 8px;scrollbar-width:none;}
.rail::-webkit-scrollbar{display:none;}
.rail>*{scroll-snap-align:center;flex:none;}
.banner{width:calc(100% - 8px);aspect-ratio:2/1;border-radius:16px;overflow:hidden;background:#ddd;display:block;}
.banner img{width:100%;height:100%;object-fit:cover;display:block;}
.dots{display:flex;justify-content:center;gap:6px;padding:4px 0 0;}
.dots i{width:6px;height:6px;border-radius:3px;background:#d3d3dc;transition:width .2s;}
.dots i.on{width:18px;background:var(--primary);}
.vcard{width:78%;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(20,20,43,.07);display:block;}
.vcard .img{aspect-ratio:16/9;background:linear-gradient(135deg,var(--secondary),var(--primary));display:grid;place-items:center;color:var(--on-primary);}
.vcard .img img{width:100%;height:100%;object-fit:cover;display:block;}
.vcard .body{padding:12px 14px 14px;}
.vcard .t{font-weight:700;font-size:16px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.vcard .d{color:#8b8b9a;font-size:13px;margin-top:3px;}
.vcard .foot{border-top:1.5px dashed #e2e2ea;margin-top:10px;padding-top:9px;display:flex;align-items:center;gap:6px;font-size:13px;color:#55556a;font-weight:600;}
.vlist{display:grid;gap:12px;padding:8px 16px;}
.vlist .vcard{width:100%;}
.empty{text-align:center;color:#8b8b9a;padding:36px 24px;font-size:14px;}
.empty .ic{margin:0 auto 10px;color:#c3c3cf;}
/* list rows */
.card{background:#fff;border-radius:16px;margin:12px 16px;box-shadow:0 2px 10px rgba(20,20,43,.05);overflow:hidden;}
.tx{display:flex;align-items:center;gap:12px;padding:13px 16px;border-top:1px solid #f0f0f4;}
.tx:first-child{border-top:0;}
.tx .ti{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:#f2f2f6;color:#6b6b7b;}
.tx .ti.in{background:#e8f7ee;color:#15803d;}
.tx .ti.out{background:color-mix(in srgb,var(--primary) 10%,#fff);color:var(--primary);}
.tx .m{flex:1;min-width:0;}
.tx .m b{display:block;font-weight:600;}
.tx .m small{color:#8b8b9a;font-size:12.5px;}
.tx .amt{font-weight:700;white-space:nowrap;}
.amt.pos{color:#15803d;}
/* notifications */
.ntabs{display:flex;align-items:center;gap:18px;padding:14px 18px 0;background:#fff;border-bottom:1px solid #ececf2;position:sticky;top:calc(60px + env(safe-area-inset-top));z-index:10;}
.ntabs a{padding:8px 0 12px;font-weight:600;color:#55556a;display:flex;align-items:center;gap:6px;border-bottom:3px solid transparent;}
.ntabs a.on{color:#1c1c28;border-color:var(--primary);}
.ntabs .n{min-width:20px;height:20px;padding:0 6px;border-radius:10px;background:#a3a3b2;color:#fff;font-size:11.5px;font-weight:700;display:grid;place-items:center;}
.ntabs a.on .n{background:#e11d48;}
.note{display:block;padding:14px 18px;border-bottom:1px solid #ececf2;background:#fff;}
.note.unread{background:color-mix(in srgb,var(--primary) 8%,#fff);}
.note .meta{display:flex;align-items:center;gap:6px;color:#77778a;font-size:13px;}
.note .meta .ic{color:var(--primary);}
.note .t{font-weight:700;margin-top:6px;font-size:15.5px;}
.note .b{color:#55556a;font-size:14px;margin-top:4px;white-space:pre-line;}
/* profile */
.prof{display:flex;gap:14px;align-items:center;padding:22px 18px 6px;}
.avatar{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;font-size:26px;font-weight:800;background:linear-gradient(135deg,var(--secondary),var(--primary));color:var(--on-primary);flex:none;}
.prof .n{font-size:19px;font-weight:700;}
.prof .s{color:#6b6b7b;font-size:14px;display:flex;align-items:center;gap:6px;margin-top:2px;}
.box{border:1px solid #e6e6ee;background:#fff;border-radius:14px;margin:14px 16px;padding:14px 16px;}
.box .row{display:flex;align-items:center;justify-content:space-between;gap:10px;}
.box .split{display:flex;align-items:center;gap:10px;font-weight:700;}
.box hr{border:0;border-top:1px solid #ededf3;margin:12px 0;}
.box .k{color:#77778a;font-size:13px;}
.box .v{font-weight:700;font-size:16px;margin-top:2px;letter-spacing:.02em;}
.stats3{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:0 16px;}
.stats3 a{border:1px solid #e6e6ee;background:#fff;border-radius:12px;padding:10px 14px;}
.stats3 .k{color:#77778a;font-size:13px;}
.stats3 .v{font-weight:700;font-size:17px;}
.navlist{margin:18px 0 0;border-top:1px solid #ececf2;padding:6px 0;}
.navlist .cap{color:#9a9aab;font-size:13px;padding:12px 18px 4px;}
.navlist a,.navlist button{display:flex;align-items:center;gap:12px;width:100%;padding:13px 18px;font-weight:600;font-size:16px;background:none;border:0;color:#1c1c28;text-align:left;}
.navlist a .ic:last-child:not(:first-child),.navlist button .ic:last-child:not(:first-child){margin-left:auto;color:#55556a;}
.navlist a.on{color:var(--primary);}
.navlist a.on .ic:last-child:not(:first-child){color:var(--primary);}
.navlist .danger{color:#be123c;}
/* tiers */
.tierlist{display:grid;gap:12px;padding:8px 16px;}
.tier{background:#fff;border-radius:16px;padding:16px;border:2px solid transparent;box-shadow:0 2px 10px rgba(20,20,43,.05);}
.tier.on{border-color:var(--primary);}
.tier .h{display:flex;align-items:center;gap:10px;font-weight:800;text-transform:uppercase;letter-spacing:.03em;}
.tier .h small{margin-left:auto;font-weight:600;text-transform:none;letter-spacing:0;color:#77778a;font-size:13px;}
.tier ul{margin:10px 0 0;padding:0;list-style:none;display:grid;gap:6px;}
.tier li{display:flex;gap:8px;align-items:flex-start;font-size:14px;color:#3b3b4c;}
.tier li .ic{color:var(--primary);margin-top:1px;}
.youare{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:8px;background:var(--primary);color:var(--on-primary);letter-spacing:0;text-transform:none;}
/* forms (login) */
.auth{padding:36px 24px;}
.auth .logo{display:grid;place-items:center;margin:8px 0 18px;}
.auth .logo img{max-height:84px;max-width:200px;object-fit:contain;}
.auth .logo .ph{width:76px;height:76px;border-radius:22px;display:grid;place-items:center;font-size:34px;font-weight:800;background:linear-gradient(135deg,var(--secondary),var(--primary));color:var(--on-primary);}
.auth h2{text-align:center;margin:0;font-size:22px;}
.auth p.sub{text-align:center;color:#6b6b7b;margin:6px 0 24px;}
.field{display:block;margin-bottom:14px;}
.field span{display:block;font-weight:600;font-size:14px;margin-bottom:6px;}
.field input{width:100%;font:inherit;font-size:17px;padding:14px 16px;border:1.5px solid #dcdce5;border-radius:14px;background:#fff;outline:none;}
.field input:focus{border-color:var(--primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--primary) 18%,transparent);}
.otp{text-align:center;letter-spacing:.5em;font-size:26px !important;font-weight:700;font-family:ui-monospace,Menlo,monospace;padding-left:calc(16px + .5em) !important;}
.msg{padding:12px 14px;border-radius:12px;font-size:14px;margin-bottom:14px;}
.msg.err{background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;}
.msg.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}
.linkbtn{background:none;border:0;color:var(--primary);font-weight:700;padding:8px;}
.center{text-align:center;}
.muted{color:#8b8b9a;}
.small{font-size:13px;}
/* sheets & drawer */
.scrim{position:fixed;inset:0;background:rgba(15,15,30,.45);z-index:50;opacity:0;pointer-events:none;transition:opacity .2s;}
.scrim.open{opacity:1;pointer-events:auto;}
.sheet{position:fixed;left:50%;bottom:0;width:100%;max-width:480px;transform:translate(-50%,105%);background:#fff;border-radius:22px 22px 0 0;z-index:51;padding:10px 20px calc(24px + env(safe-area-inset-bottom));transition:transform .25s ease;}
.sheet.open{transform:translate(-50%,0);}
.sheet .grab{width:40px;height:5px;border-radius:3px;background:#dcdce5;margin:0 auto 14px;}
.sheet h3{margin:0 0 4px;text-align:center;font-size:18px;}
.sheet .qr{display:block;width:min(260px,70vw);aspect-ratio:1;margin:14px auto;border-radius:14px;border:1px solid #ececf2;background:#fafafa;}
.drawer{position:fixed;top:0;bottom:0;right:max(0px,calc(50% - 240px));width:min(300px,82vw);background:#fff;z-index:51;transform:translateX(110%);transition:transform .25s ease;padding-top:env(safe-area-inset-top);overflow-y:auto;}
.drawer.open{transform:none;}
.drawer .dh{display:flex;align-items:center;justify-content:space-between;padding:14px 10px 6px 18px;font-weight:800;}
/* voucher detail */
.hero{aspect-ratio:16/9;background:linear-gradient(135deg,var(--secondary),var(--primary));display:grid;place-items:center;color:var(--on-primary);}
.hero img{width:100%;height:100%;object-fit:cover;display:block;}
.vd{background:#fff;border-radius:20px 20px 0 0;margin-top:-18px;position:relative;padding:20px 18px;}
.vd h2{margin:0;font-size:21px;}
.vd .until{color:#77778a;margin-top:4px;font-size:14px;}
.vd h4{margin:18px 0 6px;font-size:15px;}
.vd p{margin:0;color:#3b3b4c;white-space:pre-line;font-size:14.5px;}
.stamp{margin:16px 0 0;padding:14px;border-radius:14px;text-align:center;font-weight:700;background:#f2f2f6;color:#55556a;}
.status{display:inline-block;padding:3px 9px;border-radius:8px;font-size:12px;font-weight:700;background:#f2f2f6;color:#55556a;}
.status.available{background:#e8f7ee;color:#15803d;}
.status.upcoming{background:color-mix(in srgb,var(--primary) 12%,#fff);color:var(--primary);}
.install{display:none;margin:16px 16px 0;padding:12px 14px;border-radius:14px;background:#fff;align-items:center;gap:12px;box-shadow:0 2px 10px rgba(20,20,43,.06);}
.install.show{display:flex;}
.install .ti{width:38px;height:38px;border-radius:10px;display:grid;place-items:center;background:color-mix(in srgb,var(--primary) 12%,#fff);color:var(--primary);flex:none;}
.install .m{flex:1;font-size:13.5px;}
.install .m b{display:block;font-size:14.5px;}
.install button{border:0;background:var(--primary);color:var(--on-primary);border-radius:999px;padding:8px 14px;font-weight:700;}
.foot-note{text-align:center;color:#a3a3b2;font-size:12px;padding:26px 16px 6px;}
.preview-bar{position:sticky;top:0;z-index:30;background:#111827;color:#fff;font-size:11px;text-align:center;padding:4px;}
</style>

// Builds three Live to Eat Food business cards (front + back each).
// Space: 1125 x 675 px = 3.75 x 2.25 in at 300 dpi (3.5 x 2 in trim + 0.125 in bleed).
// Usage: npm install && node build.js [outdir] [--guides]  (--guides draws trim and safe lines, PNGs only)
// Out: <out>/card-{a,b,c}.pdf (2 pages, front then back) and card-{a,b,c}-{front,back}.png
const { chromium } = require('playwright');
const QR = require('qrcode');
const fs = require('fs');
const path = require('path');
const TMP = fs.mkdtempSync(path.join(require('os').tmpdir(), 'ltef-cards-'));

const THEME = path.resolve(__dirname, '../../wordpress/live-to-eat-food/assets');
const OUT = process.argv[2] && !process.argv[2].startsWith('--') ? process.argv[2] : path.resolve(__dirname, '../../wordpress/ltef-core/assets/business-cards');
const GUIDES = process.argv.includes('--guides');
fs.mkdirSync(OUT, { recursive: true });

const C = { butter: '#fff6cf', lemon: '#ffe586', yolk: '#ffc53d', pistachio: '#dcefc8', peach: '#ffd8c2', vinyl: '#ffffff', basil: '#1e3b2a', olive: '#46583e', leaf: '#2b6436', tomato: '#b3311a', chili: '#ee8467' };
const uri = (f, type) => `data:${type};base64,` + fs.readFileSync(f).toString('base64');
const svg = f => uri(`${THEME}/img/${f}.svg`, 'image/svg+xml');
const font = (fam, file, w) => `@font-face{font-family:${fam};src:url(${uri(`${THEME}/fonts/${file}`, 'font/woff2')}) format('woff2');font-weight:${w};}`;
const URL_SITE = 'https://livetoeatfoodie.com/';

async function qrSvg(fg, bg) {
  const s = await QR.toString(URL_SITE, { type: 'svg', errorCorrectionLevel: 'M', margin: 0, color: { dark: fg, light: bg || '#0000' } });
  return s.replace('<svg ', '<svg style="width:100%;height:100%;display:block" shape-rendering="crispEdges" ');
}

const contacts = (col, accent) => `
  <dl class="contact" style="color:${col}">
    <div><dt>Web</dt><dd>livetoeatfoodie.com</dd></div>
    <div><dt>Email</dt><dd>tina@livetoeatfoodie.com</dd></div>
    <div><dt>Instagram</dt><dd>@livetoeatfood</dd></div>
    <div><dt>TikTok</dt><dd>@livetoeatfoodie</dd></div>
    <div><dt>YouTube</dt><dd>@LiveToEatFoodie</dd></div>
    <div><dt>Facebook</dt><dd>Tina Vo</dd></div>
  </dl>`;

const base = `
${font('Outfit', 'outfit-bold.woff2', 700)}
${font('Bricolage', 'bricolage-grotesque.woff2', '200 800')}
${font('Figtree', 'figtree.woff2', '300 900')}
${font('Shantell', 'shantell-sans.woff2', '300 800')}
*{box-sizing:border-box;margin:0;padding:0}
html,body{width:1125px;height:675px;overflow:hidden}
.card{position:relative;width:1125px;height:675px;overflow:hidden;font-family:Figtree,sans-serif;-webkit-font-smoothing:antialiased}
.abs{position:absolute}
.name{font-family:Outfit;font-weight:700;letter-spacing:-.02em;line-height:.95}
.contact{font-family:Bricolage;font-size:30px;line-height:1.16;display:grid;gap:5px}
.contact div{display:flex;gap:16px;align-items:baseline}
.contact dt{font-size:25px;font-weight:600;opacity:.78;width:130px;flex:none}
.contact dd{font-weight:600}
.guides{position:absolute;inset:0;pointer-events:none}
.guides i{position:absolute;border:1.5px dashed}
`;
const guides = () => GUIDES ? `<div class="guides"><i style="left:37.5px;top:37.5px;right:37.5px;bottom:37.5px;border-color:#f0f"></i><i style="left:75px;top:75px;right:75px;bottom:75px;border-color:#0bf"></i></div>` : '';

// ---------- Design A: Lemon sheet (the site's front door) ----------
async function A() {
  const front = `<div class="card" style="background:${C.lemon}">
    <img class="abs" src="${svg('logo/ltef-wordmark')}" style="left:50%;top:146px;width:560px;transform:translateX(-50%)">
    <p class="abs" style="left:0;right:0;top:482px;text-align:center;font-family:Bricolage;font-weight:600;font-size:34px;color:${C.basil}">Tina Vo’s food guide to Worcester and Central Mass</p>
    ${guides()}</div>`;
  const back = `<div class="card" style="background:${C.butter}">
    <div class="abs" style="left:100px;top:136px;width:560px">
      <p class="name" style="font-size:96px;color:${C.basil}">Tina Vo</p>
      <p style="font-family:Bricolage;font-weight:600;font-size:34px;color:${C.tomato};margin:12px 0 30px">Live to Eat Food</p>
      ${contacts(C.basil)}
    </div>
    <div class="abs" style="right:100px;top:162px;width:310px;height:310px;padding:32px;background:#fff;border:5px solid ${C.basil};border-radius:44px">${await qrSvg(C.basil)}</div>
    <p class="abs" style="right:100px;width:310px;top:494px;text-align:center;font-family:Bricolage;font-weight:600;font-size:28px;color:${C.basil}">Scan for the guide</p>
    ${guides()}</div>`;
  return { front, back };
}

// ---------- Design B: Sticker sheet (basil field, food stickers off the edges) ----------
async function B() {
  const st = (n, x, y, w, r) => `<img class="abs" src="${svg('stickers/' + n)}" style="left:${x}px;top:${y}px;width:${w}px;transform:rotate(${r}deg)">`;
  const front = `<div class="card" style="background:${C.basil}">
    ${st('pizza', -10, -14, 190, -18)}
    ${st('coffee', 170, 50, 120, 10)}
    ${st('ramen', 930, -30, 210, 12)}
    ${st('dumpling', 818, 70, 120, -8)}
    ${st('taco', -24, 470, 200, 14)}
    ${st('sushi', 188, 540, 140, -10)}
    ${st('donut', 940, 470, 200, -14)}
    ${st('boba', 830, 528, 100, 12)}
    <img class="abs" src="${svg('logo/ltef-wordmark-white')}" style="left:50%;top:150px;width:520px;transform:translateX(-50%)">
    <p class="abs" style="left:0;right:0;top:450px;text-align:center;font-family:Bricolage;font-weight:600;font-size:34px;color:${C.lemon}">Tina Vo’s food guide to Worcester and Central Mass</p>
    ${guides()}</div>`;
  const back = `<div class="card" style="background:${C.lemon}">
    <div class="abs" style="left:100px;top:136px;width:560px">
      <p class="name" style="font-size:96px;color:${C.basil}">Tina Vo</p>
      <p style="font-family:Bricolage;font-weight:600;font-size:34px;color:${C.tomato};margin:12px 0 30px">Live to Eat Food</p>
      ${contacts(C.basil)}
    </div>
    <div class="abs" style="right:112px;top:164px;width:296px;height:296px;padding:30px;background:#fff;border-radius:40px;box-shadow:0 0 0 14px ${C.vinyl}, 0 0 0 17.5px rgba(30,59,42,.16);transform:rotate(-4deg)">${await qrSvg(C.basil)}</div>
    <p class="abs" style="right:96px;top:504px;width:330px;text-align:center;font-family:Shantell;font-weight:600;font-size:40px;color:${C.tomato};transform:rotate(-3deg)">scan me!</p>
    ${st('heart', 962, 126, 64, 16)}
    ${guides()}</div>`;
  return { front, back };
}

// ---------- Design C: Tina up front (her photo, peach) ----------
async function Cc() {
  const photo = uri(`${THEME}/img/tina/tina-sushi-1200.webp`, 'image/webp');
  const front = `<div class="card" style="background:${C.peach}">
    <div class="abs" style="left:-40px;top:-40px;bottom:-40px;width:500px;border-radius:0 60px 60px 0;overflow:hidden;box-shadow:0 0 0 16px ${C.vinyl}">
      <img src="${photo}" style="width:100%;height:100%;object-fit:cover;object-position:50% 30%">
    </div>
    <div class="abs" style="left:540px;top:118px;width:500px">
      <p class="name" style="font-size:132px;color:${C.basil}">Tina<br>Vo</p>
      <img src="${svg('logo/ltef-wordmark-line')}" style="display:block;width:420px;margin:44px 0 26px">
      <p style="font-family:Bricolage;font-weight:600;font-size:32px;line-height:1.25;color:${C.basil};max-width:450px">Food guide to Worcester and Central Mass</p>
    </div>
    ${guides()}</div>`;
  const back = `<div class="card" style="background:${C.basil}">
    <div class="abs" style="left:100px;top:172px;width:300px;height:300px;padding:30px;background:${C.butter};border-radius:44px">${await qrSvg(C.basil)}</div>
    <p class="abs" style="left:100px;width:300px;top:500px;text-align:center;font-family:Bricolage;font-weight:600;font-size:28px;color:${C.butter}">Scan for the guide</p>
    <div class="abs" style="left:470px;top:136px;width:560px">
      <img src="${svg('logo/ltef-wordmark-white')}" style="display:block;width:230px;margin-bottom:28px">
      ${contacts(C.butter)}
    </div>
    ${guides()}</div>`;
  return { front, back };
}

(async () => {
  const designs = { a: await A(), b: await B(), c: await Cc() };
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1125, height: 675 }, deviceScaleFactor: 1 });
  for (const [k, d] of Object.entries(designs)) {
    for (const side of ['front', 'back']) {
      fs.writeFileSync(path.join(TMP, `_${k}-${side}.html`), `<!doctype html><meta charset=utf-8><style>${base}</style>${d[side]}`);
      await p.goto('file://' + path.join(TMP, `_${k}-${side}.html`));
      await p.evaluate(() => document.fonts.ready);
      await p.waitForTimeout(200);
      await p.screenshot({ path: path.join(OUT, `card-${k}-${side}.png`) });
    }
    if (!GUIDES) {
      // PDF: 3.75 x 2.25 in pages, front then back; content scaled from 300 dpi space to 96 css px/in
      const html = `<!doctype html><meta charset=utf-8><style>${base}
        @page{size:3.75in 2.25in;margin:0}
        html,body{width:3.75in;height:auto;overflow:visible}
        .pg{width:3.75in;height:2.25in;overflow:hidden;page-break-after:always;position:relative}
        .pg>.card{transform:scale(0.32);transform-origin:0 0}</style>
        <div class="pg">${d.front}</div><div class="pg">${d.back}</div>`;
      fs.writeFileSync(path.join(TMP, `_${k}-pdf.html`), html);
      await p.goto('file://' + path.join(TMP, `_${k}-pdf.html`));
      await p.evaluate(() => document.fonts.ready);
      await p.waitForTimeout(200);
      await p.pdf({ path: path.join(OUT, `card-${k}.pdf`), width: '3.75in', height: '2.25in', printBackground: true, pageRanges: '1-2' });
    }
  }
  await b.close();
  console.log('done', OUT);
})();

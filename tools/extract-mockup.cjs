// node tools/extract-mockup.cjs <mockup.html> <outDir>
const fs = require('fs'), path = require('path'), crypto = require('crypto');
const [src, out] = process.argv.slice(2);
const s = fs.readFileSync(src, 'utf8');
const a = s.indexOf('var DOCS='), b = s.indexOf('var KEY=', a);
const { DOCS, FONTCSS } = new Function(s.slice(a, b) + ';return {DOCS,FONTCSS};')();
const names = { dl: 'desktop-light', dd: 'desktop-dark', ml: 'mobile-light', md: 'mobile-dark' };
for (const d of ['', 'css', 'images', 'fonts']) fs.mkdirSync(path.join(out, d), { recursive: true });
const saveImg = (mime, b64) => {
  const ext = mime.split('/')[1], buf = Buffer.from(b64, 'base64');
  const name = crypto.createHash('md5').update(buf).digest('hex').slice(0, 10) + '.' + ext;
  fs.writeFileSync(path.join(out, 'images', name), buf);
  return '/images/fsm/' + name;
};
for (const k of Object.keys(DOCS)) {
  const doc = DOCS[k];
  fs.writeFileSync(path.join(out, names[k] + '.html'),
    doc.split('<!--FONTS-->').join('<style>' + FONTCSS + '</style>').split('__Y__').join('0').split('__ZSTATE__').join('null'));
  const i = doc.indexOf('<style>') + 7, j = doc.indexOf('</style>', i);
  const css = doc.slice(i, j).replace(/data:(image\/[a-z]+);base64,([A-Za-z0-9+/=]+)/g, (_, m, d) => saveImg(m, d));
  fs.writeFileSync(path.join(out, 'css', names[k] + '.css'), css);
}
const faces = [...FONTCSS.matchAll(/font-family:(\w+);src:url\(data:font\/woff2;base64,[^)]+\)[^}]*?font-weight:(\d+)/g)].map(m => m[1] + ' ' + m[2]);
fs.writeFileSync(path.join(out, 'fonts', 'faces.txt'), faces.join('\n'));
console.log('done:', Object.values(names).join(', '), '| fonts:', faces.join(', '));

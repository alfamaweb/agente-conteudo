// Gera o schema.json do formulário online (plugin WordPress) a partir de pages.js + config.json.
// Uso: node export-schema.js <pasta-do-cliente> "<Nome do site>" <slug> [saida.json]
const fs = require("fs"), path = require("path"), vm = require("vm");
const [dir, site, slug, out] = process.argv.slice(2);
if (!dir || !site || !slug) { console.error('Uso: node export-schema.js <pasta> "<Nome do site>" <slug> [saida.json]'); process.exit(1); }
const assets = path.join(__dirname, "..", "assets");
const code = fs.readFileSync(path.join(assets, "dsl.js"), "utf8") + "\n" + fs.readFileSync(path.join(dir, "pages.js"), "utf8") + "\n;PAGES;";
const pages = JSON.parse(JSON.stringify(vm.runInNewContext(code, {}, { timeout: 5000 })));
const cfgPath = path.join(dir, "config.json");
const config = fs.existsSync(cfgPath) ? JSON.parse(fs.readFileSync(cfgPath, "utf8").replace(/^﻿/, "")) : {};
const errs = [], ids = new Set();
pages.forEach(p => {
  if (!/^[a-z0-9_-]+$/.test(p.id || "")) errs.push(`id de página inválido: "${p.id}" (use a-z, 0-9, - e _)`);
  if (ids.has(p.id)) errs.push(`id repetido: ${p.id}`); ids.add(p.id);
  if (p.img && !/^[A-Za-z0-9._-]+$/.test(p.img)) errs.push(`img inválido em ${p.id}: ${p.img}`);
  if (!Array.isArray(p.secoes)) errs.push(`página ${p.id} sem seções`);
  (p.secoes || []).forEach((s, si) => (s.campos || []).forEach((f, fi) => {
    if (!["T", "B", "I", "C", "L", "A"].includes(f.k)) errs.push(`${p.id} seção ${si + 1} campo ${fi + 1}: tipo "${f.k}" desconhecido`);
  }));
});
if (errs.length) { console.error("Problemas no pages.js:\n- " + errs.join("\n- ")); process.exit(2); }
const schema = { slug, site, config, pages };
const dest = out || path.join(dir, "schema.json");
fs.writeFileSync(dest, JSON.stringify(schema), "utf8");
const mapeados = pages.reduce((n, p) => n + p.secoes.reduce((m, s) => m + s.campos.filter(f => f.wp).length, 0), 0);
console.log(`schema.json: ${pages.length} páginas, ${mapeados} campos com destino no WordPress -> ${dest}`);

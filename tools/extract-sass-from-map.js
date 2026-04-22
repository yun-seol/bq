#!/usr/bin/env node
/*
  Extract SASS/SCSS sources from a source map and write them to a target directory.
  Usage:
    node tools/extract-sass-from-map.js front/assets/css/maps/main.css.map front/assets/scss
*/
const fs = require('fs');
const path = require('path');

function ensureDirSync(dir) {
  if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
  }
}

function main() {
  const mapPath = process.argv[2] || 'front/assets/css/maps/main.css.map';
  const outDir = process.argv[3] || 'front/assets/scss';

  if (!fs.existsSync(mapPath)) {
    console.error('[extract-sass] Map file not found:', mapPath);
    process.exit(1);
  }

  const raw = fs.readFileSync(mapPath, 'utf8');
  let json;
  try { json = JSON.parse(raw); } catch (e) {
    console.error('[extract-sass] Failed to parse JSON map:', e.message);
    process.exit(1);
  }

  const sources = json.sources || [];
  const contents = json.sourcesContent || [];
  if (!sources.length || !contents.length) {
    console.error('[extract-sass] sources or sourcesContent missing in map. Cannot extract.');
    process.exit(1);
  }

  ensureDirSync(outDir);

  let written = 0;
  sources.forEach((src, idx) => {
    const content = contents[idx];
    if (typeof content !== 'string') return;

    // Normalize extension: keep original .sass/.scss/.css as-is
    let rel = src.replace(/^\.*\/*/, ''); // strip leading ./

    // Some sources might be absolute or include directories outside; clamp into outDir
    // Map common folders to outDir root
    if (rel.startsWith('base/') || rel.startsWith('blocks/')) {
      rel = rel; // keep
    } else {
      // put everything else at root
      rel = rel.split('/').pop();
    }

    const targetPath = path.join(outDir, rel);
    ensureDirSync(path.dirname(targetPath));

    // Write file (do not overwrite if identical)
    try {
      let write = true;
      if (fs.existsSync(targetPath)) {
        const existing = fs.readFileSync(targetPath, 'utf8');
        write = existing !== content;
      }
      if (write) {
        fs.writeFileSync(targetPath, content, 'utf8');
        written++;
        console.log('[extract-sass] Wrote', targetPath);
      } else {
        console.log('[extract-sass] Skipped (unchanged)', targetPath);
      }
    } catch (e) {
      console.warn('[extract-sass] Failed to write', targetPath, e.message);
    }
  });

  console.log(`[extract-sass] Done. Files processed: ${sources.length}, written: ${written}`);
}

main();

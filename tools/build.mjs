/** Deterministic production package; only module/ is distributed. */
import fs from 'node:fs';
import path from 'node:path';
import {spawnSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {gzipSync} from 'node:zlib';
import {minify} from 'terser';
import CleanCSS from 'clean-css';

const root=path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const source=path.join(root,'src'), dest=path.join(root,'module');
const check=process.argv.includes('--check');
const assets={};
async function walk(dir, base='') {
  for (const entry of fs.readdirSync(dir,{withFileTypes:true}).sort((a,b)=>a.name.localeCompare(b.name))) {
    const rel=path.join(base,entry.name), from=path.join(dir,entry.name);
    if(entry.isDirectory()) {await walk(from,rel);continue}
    const input=fs.readFileSync(from,'utf8');
    let output=input;
    if(rel.endsWith('.js')) {
      const result=await minify(input,{compress:{passes:3},mangle:true,format:{comments:/^!/}});
      output=result.code+'\n';
    } else if(rel.endsWith('.css')) {
      const result=new CleanCSS({level:1,returnPromise:false}).minify(input);
      if(result.errors.length) throw Error(result.errors.join('\n'));
      output=result.styles+'\n';
    } else if(rel.endsWith('.json')) {
      output=JSON.stringify(JSON.parse(input))+'\n';
    } else if(rel.endsWith('.php') && rel!=='config.example.php') {
      const result=spawnSync('php',['-w',from],{encoding:'utf8'});
      if(result.status!==0) throw Error(result.error||result.stderr||'PHP minification failed');
      output=result.stdout;
    }
    const to=path.join(dest,rel);
    if(check) {
      if(!fs.existsSync(to)||fs.readFileSync(to,'utf8')!==output) throw Error('Generated file differs: '+rel);
    } else {
      fs.mkdirSync(path.dirname(to),{recursive:true});
      fs.writeFileSync(to,output);
    }
    assets[rel]={source:Buffer.byteLength(input),minified:Buffer.byteLength(output),gzip:gzipSync(output,{level:9}).length};
  }
}
await walk(source);
console.log(JSON.stringify(assets,null,2));

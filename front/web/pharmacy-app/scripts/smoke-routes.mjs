import { spawn } from 'node:child_process';
import { createRequire } from 'node:module';
import net from 'node:net';
import { setTimeout as delay } from 'node:timers/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..'); const require=createRequire(import.meta.url); const bin=require.resolve('next/dist/bin/next'); const probe=net.createServer(); await new Promise((r,j)=>{probe.once('error',j);probe.listen(0,'127.0.0.1',r)}); const port=probe.address().port; await new Promise(r=>probe.close(r)); const base=`http://127.0.0.1:${port}`; const api='http://127.0.0.1:8000/api/v1'; const server=spawn(process.execPath,[bin,'start','-p',String(port)],{cwd:root,env:{...process.env,NEXT_PUBLIC_API_URL:process.env.NEXT_PUBLIC_API_URL??api,BACKEND_API_URL:process.env.BACKEND_API_URL??api},stdio:'inherit'});
try { let ready=false; for(let i=0;i<100;i++){try{const r=await fetch(base+'/robots.txt',{signal:AbortSignal.timeout(1200)});if(r.status===200){ready=true;break}}catch{} await delay(300)} if(!ready)throw Error('App pharmacy did not become ready'); for(const [route,status] of [['/pharmacies/manifest.webmanifest',200],['/business',404],['/operateurs',404]]){const r=await fetch(base+route,{redirect:'manual',signal:AbortSignal.timeout(10000)});if(r.status!==status)throw Error(`${route}: expected ${status}, got ${r.status}`);console.log(`OK ${route} → HTTP ${r.status}`)} } finally {server.kill('SIGTERM')}

function csv(text){
 const rows=[]; let row=[], field='', quote=false;
 for(let i=0;i<text.length;i++){
  const c=text[i];
  if(c==='"'){if(quote&&text[i+1]==='"'){field+='"';i++;}else quote=!quote;}
  else if(c===','&&!quote){row.push(field);field='';}
  else if(c==='\n'&&!quote){row.push(field.trimEnd());rows.push(row);row=[];field='';}
  else field+=c;
 }
 if(quote) throw Error('A CSV cell has an unclosed quote.');
 if(field||row.length){row.push(field.trimEnd());rows.push(row);}
 return rows;
}
async function xlsx(file){
 const bytes=new Uint8Array(await file.arrayBuffer()), view=new DataView(bytes.buffer), str=new TextDecoder();
 let end=bytes.length-22;
 while(end>=Math.max(0,bytes.length-65557)&&view.getUint32(end,true)!==0x06054b50)end--;
 if(end<Math.max(0,bytes.length-65557))throw Error('This Excel workbook cannot be read.');
 const count=view.getUint16(end+10,true), files=new Map();
 for(let i=0,p=view.getUint32(end+16,true);i<count;i++){
  if(view.getUint32(p,true)!==0x02014b50)throw Error('The Excel archive is incomplete.');
  const n=view.getUint16(p+28,true), name=str.decode(bytes.slice(p+46,p+46+n));
  files.set(name,{c:view.getUint32(p+20,true),size:view.getUint32(p+24,true),p:view.getUint32(p+42,true),m:view.getUint16(p+10,true)});
  p+=46+n+view.getUint16(p+30,true)+view.getUint16(p+32,true);
 }
 async function xml(path){
  const f=files.get(path);
  if(!f)return null;
  if(f.size>1500000)throw Error('The worksheet is too large for the prototype.');
  const p=f.p+30+view.getUint16(f.p+26,true)+view.getUint16(f.p+28,true);
  const payload=bytes.slice(p,p+f.c);
  const result=f.m===0?payload:await new Response(new Blob([payload]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).arrayBuffer();
  return new DOMParser().parseFromString(str.decode(result),'application/xml');
 }
 const strings=[...(await xml('xl/sharedStrings.xml'))?.getElementsByTagNameNS('*','si')||[]].map(n=>[...n.getElementsByTagNameNS('*','t')].map(t=>t.textContent).join(''));
 const name=[...files.keys()].find(k=>/^xl\/worksheets\/sheet\d+\.xml$/.test(k));
 if(!name)throw Error('The Excel workbook needs a worksheet.');
 const sheet=await xml(name);
 return [...sheet.getElementsByTagNameNS('*','row')].map(row=>{
  const vals=[];
  for(const cell of row.getElementsByTagNameNS('*','c')){
   const ref=(cell.getAttribute('r')||'A').match(/^[A-Z]+/)?.[0]||'A';
   const col=[...ref].reduce((v,c)=>v*26+c.charCodeAt(0)-64,0)-1;
   const v=cell.getElementsByTagNameNS('*','v')[0]?.textContent||'';
   vals[col]=cell.getAttribute('t')==='s'?strings[Number(v)]:cell.getAttribute('t')==='inlineStr'?[...cell.getElementsByTagNameNS('*','t')].map(t=>t.textContent).join(''):v;
  }
  return vals;
 });
}
export async function readBatch(file){
 if(file.size>2*1024*1024)throw Error('Choose a sample file smaller than 2 MB.');
 const suffix=file.name.split('.').pop().toLowerCase();
 if(suffix==='pdf'){
  if(!(await file.slice(0,5).text()).startsWith('%PDF-'))throw Error('This file is not a PDF.');
  return {manual:true,rows:[]};
 }
 if(!['csv','xlsx'].includes(suffix))throw Error('Choose a CSV, XLSX or PDF file.');
 const raw=suffix==='csv'?csv((await file.text()).replace(/^\uFEFF/,'')):await xlsx(file);
 const [headers=[],...body]=raw;
 const idx=headers.map(s=>String(s||'').trim().toLowerCase());
 const a=idx.indexOf('reference'),b=idx.indexOf('value');
 if(a<0||b<0)throw Error('Add Reference and Value column headers or use the sample template.');
 const rows=body.filter(r=>r.some(x=>String(x||'').trim())).map(r=>({ref:String(r[a]||'').trim().slice(0,100),value:String(r[b]||'').trim().slice(0,300)}));
 if(!rows.length||rows.length>250)throw Error('Include between 1 and 250 rows in the sample batch.');
 return {manual:false,rows};
}

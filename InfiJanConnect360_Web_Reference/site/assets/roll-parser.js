const trim=(v)=>String(v||'').replace(/^[\s:;|]+|[\s|]+$/g,'').trim();
const match=(s,rule)=>trim(s.match(rule)?.[1]);
const constituencyRule=/assembly\s+constituency(?:\s+(?:no\.?|number|name|and))*[^:\n]{0,14}:?\s*([\d]{1,3}(?:\s*[-–]\s*[A-Z][A-Za-z .'-]{2,36})?)/i;
const partRule=/\bpart\s*(?:no\.?|number)?\s*[:.\-]?\s*(\d{1,4})/i;
const sectionRule=/\bsection\s*(?:no\.?|number)?\s*[:.\-]?\s*(\d{1,4})/i;
const normalize=(s)=>String(s||'').replace(/\r/g,'').replace(/\u00a0/g,' ').replace(/[：]/g,':');

export function electoralMetadata(raw,previous={}){
 const s=normalize(raw);
 const constituency=match(s,constituencyRule)||match(s,/\b(?:no\.?\s*(?:and|&)\s*name)\s+of\s+(?:the\s+)?assembly\s+constituency\s*:?\s*(\d{1,3}\s*[-–]\s*[A-Za-z .'-]{2,35})/i);
 const part=match(s,partRule);
 const section=match(s,sectionRule);
 const revision=match(s,/(?:qualifying\s+date|date\s+of\s+publication)\s*:?\s*(\d{1,2}[./-]\d{1,2}[./-]\d{4})/i);
 return {...previous,...(constituency&&!previous.constituency?{constituency}:{}),...(part&&!previous.part?{part}:{}),...(section?{section}:{}),...(revision&&!previous.revision?{revision}:{})};
}

function card(text,context){
 const s=normalize(text);
 const label=/(?:Elector(?:'s)?\s+Name|Name(?:\s+of\s+Elector)?|Father(?:['’]?s)?\s+Name|Mother(?:['’]?s)?\s+Name|Husband(?:['’]?s)?\s+Name|Wife(?:['’]?s)?\s+Name|Other(?:['’]?s)?\s+Name|House\s*(?:No\.?|Number)|Age|Gender)\s*[:;]?/gi;
 const entries=[...s.matchAll(label)];
 const fields=Object.create(null);
 for(let i=0;i<entries.length;i++){
  const x=entries[i];
  const k=x[0].toLowerCase().replace(/[:;]/g,'').trim();
  const v=trim(s.slice(x.index+x[0].length,entries[i+1]?.index??s.length).split('\n')[0]);
  if(k.startsWith('father')||k.startsWith('mother')||k.startsWith('husband')||k.startsWith('wife')||k.startsWith('other')){
   fields.relationship=k.split(/[\s']/)[0];fields.relative=v;
  }else if(k.startsWith('house'))fields.house=v;
  else if(k.startsWith('age'))fields.age=match(v,/^(\d{1,3})/);
  else if(k.startsWith('gender'))fields.gender=match(v,/^(Female|Male|Third Gender|Other|F|M)\b/i);
  else fields.name=fields.name||v;
 }
 const epic=match(s,/\b([A-Z](?:[ .-]?[A-Z]){2}[ .-]?(?:\d[ .-]?){6,8})(?![A-Z0-9])/);
 const cleanedEpic=epic.replace(/[^A-Z0-9]/g,'');
 const serial=match(s,/(?:^|\n)\s*(\d{1,5})\s*(?=\s|$)/);
 if(!(fields.name&&(fields.house||fields.age||fields.relative||epic))&&!(fields.house&&fields.age&&fields.gender))return null;
 return {...context,...fields,epic:cleanedEpic,serial,confidence:Math.round(context.confidence||0)};
}

export function groupedCards(lines,width,height,context){
 const buckets=new Map();
 const pitch=.0944*height;
 const first=lines.filter(l=>/^\s*(?:Elector(?:['’]?s)?\s+)?Name\s*[:;]/i.test(l.text)).reduce((y,l)=>Math.min(y,l.bbox.y0),Infinity);
 const offset=Number.isFinite(first)?Math.max(.019*height,first-.016*height):.041*height;
 for(const l of lines){
  const cx=(l.bbox.x0+l.bbox.x1)/2;
  const cy=(l.bbox.y0+l.bbox.y1)/2;
  const col=Math.floor((cx-width*.02)/(width*.319));
  const row=Math.floor((cy-offset)/pitch);
  if(row<0||row>=10||col<0||col>2)continue;
  const key=row*3+col;
  const list=buckets.get(key)||[];
  list.push(l);buckets.set(key,list);
 }
 return [...buckets].sort((a,b)=>a[0]-b[0]).map(([n,l])=>{
  const sorted=l.sort((a,b)=>Math.abs(a.bbox.y0-b.bbox.y0)<height*.005?a.bbox.x0-b.bbox.x0:a.bbox.y0-b.bbox.y0);
  const confidence=Math.round(sorted.reduce((sum,x)=>sum+(x.confidence||0),0)/sorted.length);
  return card(sorted.map(x=>x.text.trim()).join('\n'),{...context,cell:n+1,confidence});
 }).filter(Boolean);
}
export function digitalCards(text,context){
 const source=normalize(text);
 const split=source.split(/(?=(?:^|\n)(?:Elector(?:'s)?\s+)?Name\s*[:;])/i);
 return split.map((x,i)=>card(x,{...context,cell:i+1,confidence:100})).filter(Boolean);
}
export const reads=(s)=>/house\s*(?:no|num)|(?:father|husband|mother)(?:['’]?s)?\s*name|\bgender\s*:/i.test(s);


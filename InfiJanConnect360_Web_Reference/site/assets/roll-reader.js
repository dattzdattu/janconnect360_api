// The original PDF, rasterized pages, and personal fields remain in the current tab.
import {getDocument,GlobalWorkerOptions} from './ocr/pdf.min.mjs';
import Tesseract from './ocr/tesseract.esm.min.js';
import {electoralMetadata,groupedCards,digitalCards,reads} from './roll-parser.js';
const {createWorker}=Tesseract;

const asset=(file)=>new URL('./ocr/'+file,import.meta.url).href;
GlobalWorkerOptions.workerSrc=asset('pdf.worker.min.mjs');

export async function readElectoralRoll(file,{from=1,to=0,onProgress=()=>{}}={}){
 if(!file?.size||file.size>30*1024*1024)throw Error('Choose an electoral-roll PDF smaller than 30 MB.');
 if(!(await file.slice(0,8).text()).startsWith('%PDF-'))throw Error('This file is not a valid PDF.');
 const task=getDocument({data:new Uint8Array(await file.arrayBuffer()),useWasm:false,isEvalSupported:false,verbosity:0,disableFontFace:true});
 let engine;
 try{
  const pdf=await task.promise;
  if(from>pdf.numPages||from<1||to&&to<from)throw Error('Enter a page range within the document.');
  const final=Math.min(to||pdf.numPages,pdf.numPages);
  if(final-from+1>45)throw Error('Select a window of up to 45 pages per scan.');
  const pages=[],cards=[];
  let meta={};
  for(let pageNum=from; pageNum<=final;pageNum++){
   onProgress(pageNum-from+1,final-from+1,pageNum,'Reading page');
   const page=await pdf.getPage(pageNum);
   const content=await page.getTextContent();
   let text=content.items.map(x=>x.str+(x.hasEOL?'\n':' ')).join('');
   let result=[],scheme='Text';
   if(text.trim().length<110){
    if(!engine){
     onProgress(pageNum-from+1,final-from+1,pageNum,'Loading the local OCR engine');
     engine=await createWorker('eng',1,{workerPath:asset('worker.min.js'),corePath:asset('tesseract-core-lstm.js'),langPath:asset(''),workerBlobURL:false,cacheMethod:'none'});
     await engine.setParameters({tessedit_pageseg_mode:'11',preserve_interword_spaces:'1'});
    }
    const canvas=document.createElement('canvas');
    const natural=page.getViewport({scale:1});
    const view=page.getViewport({scale:Math.min(2.8,1650/natural.width)});
    canvas.width=Math.ceil(view.width);canvas.height=Math.ceil(view.height);
    await page.render({canvas,viewport:view}).promise;
    onProgress(pageNum-from+1,final-from+1,pageNum,'Recognising scanned page');
    const scan=await engine.recognize(canvas,{}, {text:true,blocks:true});
    text=scan.data.text;
    meta=electoralMetadata(text,meta);
    if(reads(text)){
     const lines=(scan.data.blocks||[]).flatMap(b=>(b.paragraphs||[]).flatMap(p=>p.lines||[]));
     result=groupedCards(lines,canvas.width,canvas.height,{page:pageNum,section:meta.section||''});
     if(!result.length)result=digitalCards(text,{page:pageNum,section:meta.section||''}).map(x=>({...x,confidence:Math.min(x.confidence,60)}));
    }
    canvas.width=canvas.height=1;
    scheme='OCR';
   }else{
    meta=electoralMetadata(text,meta);
    if(reads(text))result=digitalCards(text,{page:pageNum,section:meta.section||''});
   }
   const found=result.length, flagged=result.filter(x=>!x.name||!x.epic||!x.age||x.confidence<75).length;
   pages.push({page:pageNum,method:scheme,found,flagged,kind:found?'Voter cards':reads(text)?'Review page':'Cover / index / summary'});
   cards.push(...result);
   page.cleanup();
  }
  const known=new Set();
  for(const row of cards){row.duplicate=!!row.epic&&known.has(row.epic);if(row.epic)known.add(row.epic);}
  return {fileName:file.name,pages,cards,meta,total:pdf.numPages,from,to:final};
 }finally{
  if(engine)await engine.terminate();
  await task.destroy();
 }
}

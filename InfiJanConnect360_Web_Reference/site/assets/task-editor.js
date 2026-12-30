const escape=(s)=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function inline(text){
 const re=/\[([^\]\n]+)\]\((https?:\/\/[^\s()<>]+)\)|`([^`\n]+)`|\*\*([^*\n]+)\*\*|\*([^*\n]+)\*/g;
 let out='',from=0;
 for(const m of text.matchAll(re)){
  out+=escape(text.slice(from,m.index));
  if(m[1])out+='<a href="'+escape(m[2])+'" target="_blank" rel="noopener noreferrer">'+escape(m[1])+'</a>';
  else if(m[3])out+='<code>'+escape(m[3])+'</code>';
  else if(m[4])out+='<strong>'+escape(m[4])+'</strong>';
  else out+='<em>'+escape(m[5])+'</em>';
  from=m.index+m[0].length;
 }
 return out+escape(text.slice(from));
}
export function taskMarkup(value){
 const lines=String(value||'').split(/\r?\n/);
 let out='',kind='';
 const end=()=>{if(kind){out+='</'+kind+'>';kind='';}};
 for(const raw of lines){
  const line=raw.trim();
  const li=line.match(/^([-*]|\d+\.)\s+(.*)$/);
  if(li){
   const next=li[1].length===1?'ul':'ol';
   if(next!==kind){end();kind=next;out+='<'+kind+'>';}
   const check=li[2].match(/^\[([xX ])\]\s+(.*)$/);
   out+='<li>'+(check?(check[1]===' '?'☐ ':'☑ ')+inline(check[2]):inline(li[2]))+'</li>';
  }else{
   end();
   const head=line.match(/^#{1,4}\s+(.*)$/);
   if(head)out+='<h3>'+inline(head[1])+'</h3>';
   else if(line)out+='<p>'+inline(line)+'</p>';
  }
 }
 end();
 return out||'<p>—</p>';
}
export const editorActions={
 heading:['## ','','Section heading'],
 bold:['**','**','Important text'],
 italic:['*','*','Text'],
 bullet:['- ','','List item'],
 number:['1. ','','Step'],
 check:['- [ ] ','','Action item'],
 link:['[','](https://example.org)','Reference'],
 code:['`','`','Reference']
};

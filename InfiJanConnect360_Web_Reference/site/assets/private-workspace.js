export const currentWorkspace=new URLSearchParams(location.search).get('workspace')||'';
export const signInPath='/signin-with-chatgpt?return_to='+encodeURIComponent('/workspaces/');
export const roleMap={owner:'supervisor',representative:'representative',officer:'case',steward:'steward',party:'party'};
export async function workspaceApi(path='',method='GET',data){
 const r=await fetch('/api/workspaces'+path,{method,headers:data?{'Content-Type':'application/json'}:undefined,body:data?JSON.stringify(data):undefined,cache:'no-store'});
 const body=await r.json().catch(()=>({}));
 if(!r.ok)throw Object.assign(Error(body.error||'The workspace request could not be completed.'),{status:r.status});
 return body;
}

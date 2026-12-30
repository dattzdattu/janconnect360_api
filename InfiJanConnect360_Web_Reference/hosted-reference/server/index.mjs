import {platformApi} from './platform.mjs';
import {workspaceApi} from './workspace.mjs';
export default {
 async fetch(request,env){
  const path=new URL(request.url).pathname;
  if(path.startsWith('/api/')){
   try{return await (path.startsWith('/api/platform/')?platformApi(request,env):workspaceApi(request,env.DB));}
   catch{return Response.json({error:'The workspace request could not be completed.'},{status:500,headers:{'Cache-Control':'no-store'}});}
  }
  if(env.ASSETS)return env.ASSETS.fetch(request);
  return new Response('Site assets are unavailable.',{status:503});
 }
};

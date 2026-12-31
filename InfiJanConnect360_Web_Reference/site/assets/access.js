export const roles={
 representative:{title:'Representative',mode:'command',issuer:'MLA Office'},
 councillor:{title:'Councillor',mode:'command',issuer:'Councillor Office'},
 supervisor:{title:'Office Supervisor',mode:'office',issuer:'MLA Office'},
 case:{title:'Case Officer',mode:'office',issuer:'MLA Office',menus:['home','cases','assistance','geography','people','directory','staff','blood','jobs','work-profile','appointments','projects','work-updates','tasks','documents','impact','reports']},
 steward:{title:'Data Steward',mode:'office',issuer:'MLA Office',menus:['home','imports','geography','population','people','households','directory','staff','work-profile','reports']},
 field:{title:'Field Coordinator',mode:'field',issuer:'Field Office'},
 citizen:{title:'Citizen',mode:'citizen',issuer:''},
 party:{title:'Party Administrator',mode:'office',issuer:'',menus:['organisation']},
 platform:{title:'Platform Administrator',mode:'admin',issuer:''}
};
export const demos={username:'demo',password:'JanConnect360'};
const key='jan360-demo-access';
export function signedInRole(){
 try{const id=sessionStorage.getItem(key)||localStorage.getItem(key);return roles[id]?id:'';}catch{return '';}
}
export function beginRole(id,remember){
 if(!roles[id])throw Error('Choose a valid demo role.');
 sessionStorage.setItem(key,id);
 if(remember)localStorage.setItem(key,id);else localStorage.removeItem(key);
}
export function endRole(){
 sessionStorage.removeItem(key);
 localStorage.removeItem(key);
}

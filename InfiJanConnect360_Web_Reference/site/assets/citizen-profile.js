export const genders=['Woman','Man','Non-binary','Self-described','Prefer not to say'];
export const bloodGroups=['Not recorded','A+','A−','B+','B−','AB+','AB−','O+','O−'];
export const idStatus=['Not checked','Document checked','Needs review'];
export const familyRelations={
 'Partner / spouse':'Partner / spouse','Parent':'Child','Child':'Parent','Sibling':'Sibling','Grandparent':'Grandchild','Grandchild':'Grandparent','Guardian':'Dependent','Dependent':'Guardian','Other relative':'Other relative'
};
export const maskEpic=(v)=>v?v.slice(0,3)+'••••'+v.slice(-3):'—';
export const maskAadhaar=(v)=>v?'•••• •••• '+v:'—';
export function completedAge(dob,on){
 if(!dob||!on||dob>on)return null;
 const years=Number(on.slice(0,4))-Number(dob.slice(0,4))-(on.slice(5)<dob.slice(5)?1:0);
 return Number.isFinite(years)?years:null;
}
export const ageBand=(n)=>n==null?'Not provided':n<18?'0–17':n<30?'18–29':n<45?'30–44':n<60?'45–59':'60+';
export const profileFields=['gender','genderNote','dob','anniversary','bloodGroup','address','pin','mobile','email','emergencyName','emergencyPhone','accessibility','epic','aadhaarLast4','identityStatus'];
export async function fitPhoto(file,maxEdge=240){
 if(!file?.size)return '';
 if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>5*1024*1024)throw Error('Choose a JPG, PNG or WebP portrait up to 5 MB.');
 let bitmap;
 try{bitmap=await createImageBitmap(file);}
 catch{throw Error('The selected portrait could not be opened.');}
 try{
  const scale=Math.min(1,maxEdge/Math.max(bitmap.width,bitmap.height));
  const canvas=document.createElement('canvas');
  canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
  const ctx=canvas.getContext('2d');
  ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);
  ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
  const result=canvas.toDataURL('image/jpeg',.77);
  if(result.length>76000)throw Error('The resized portrait is still too large. Choose a simpler portrait.');
  return result;
 }finally{bitmap.close();}
}

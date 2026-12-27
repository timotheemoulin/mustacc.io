/* Service worker de Cocorico : tout le jeu hors ligne. Changer VERSION quand une image ou un son change. */
const VERSION='cocorico-v1';
const CARTES=['accordeon','atchoum','avion','bateau','bebe','chat','chien','cloche',
  'cochon','coq','flute','grenouille','guitare','helicoptere','moto','mouton',
  'oiseau','orage','piano','pompiers','porte','reveil','ronflement','saxophone',
  'tambour','toilettes','train','trompette','vache','velo','violon','voiture'];
const SHELL=['./','manifest.webmanifest','grandstander-800.woff2','icons/icon-192.png','icons/icon-512.png','icons/icon.svg','icons/apple-touch-icon.png',
  'images/oreille.svg','images/yeux.svg','images/son.svg',...CARTES.flatMap(c=>[`images/${c}.svg`,`sons/${c}.mp3`])];

self.addEventListener('install',e=>{
  e.waitUntil(caches.open(VERSION).then(c=>c.addAll(SHELL)).then(()=>self.skipWaiting()));
});
self.addEventListener('activate',e=>{
  e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k.startsWith('cocorico-')&&k!==VERSION).map(k=>caches.delete(k)))).then(()=>self.clients.claim()));
});
self.addEventListener('fetch',e=>{
  const req=e.request,url=new URL(req.url);
  if(req.method!=='GET'||url.origin!==location.origin||!url.pathname.startsWith('/cocorico/')) return;
  e.respondWith((async()=>{
    const cache=await caches.open(VERSION);
    // sons, images et police : cache d'abord. La page : réseau d'abord, pour les mises à jour.
    if(/\.(mp3|svg|png|woff2)$/.test(url.pathname)){
      const hit=await cache.match(req);
      if(hit) return hit;
    }
    const cle=req.mode==='navigate'?'./':req;
    try{
      const res=await fetch(req);
      if(res.status===200) cache.put(cle,res.clone());
      return res;
    }catch(err){
      return (await cache.match(cle,{ignoreSearch:true}))||Response.error();
    }
  })());
});

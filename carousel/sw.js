/* Service worker du Carousel : hors ligne + réception des photos partagées (Android). */
const VERSION='carousel-v1';
const SHELL=['./','manifest.webmanifest','icons/icon-192.png','icons/icon-512.png','icons/icon.svg','icons/apple-touch-icon.png'];

self.addEventListener('install',e=>{
  e.waitUntil(caches.open(VERSION).then(c=>c.addAll(SHELL)).then(()=>self.skipWaiting()));
});
self.addEventListener('activate',e=>{
  e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k.startsWith('carousel-')&&k!==VERSION&&k!=='carousel-shared').map(k=>caches.delete(k)))).then(()=>self.clients.claim()));
});

self.addEventListener('fetch',e=>{
  const req=e.request, url=new URL(req.url);

  // Partage depuis la galerie : on garde les fichiers en cache le temps que la page les reprenne.
  if(req.method==='POST' && url.pathname==='/carousel/partage'){
    e.respondWith((async()=>{
      const data=await req.formData();
      const files=data.getAll('photos').filter(f=>f && f.type && f.type.startsWith('image/'));
      const cache=await caches.open('carousel-shared');
      for(const k of await cache.keys()) await cache.delete(k);
      await Promise.all(files.map((f,i)=>cache.put(`/carousel/__partage/${i}`,new Response(f,{headers:{'content-type':f.type,'x-name':encodeURIComponent(f.name||`photo-${i+1}.jpg`)}}))));
      return Response.redirect('/carousel/?partage=1',303);
    })());
    return;
  }
  if(req.method!=='GET') return;

  // Page et fichiers de l'app : réseau d'abord (pour les mises à jour), cache si hors ligne.
  if(url.origin===location.origin && url.pathname.startsWith('/carousel/')){
    e.respondWith((async()=>{
      const cache=await caches.open(VERSION);
      try{
        const res=await fetch(req);
        if(res.ok) cache.put(req.mode==='navigate'?'./':req,res.clone());
        return res;
      }catch(err){
        return (await cache.match(req.mode==='navigate'?'./':req,{ignoreSearch:true})) || Response.error();
      }
    })());
    return;
  }

  // Polices Google : cache d'abord.
  if(/fonts\.(googleapis|gstatic)\.com$/.test(url.hostname)){
    e.respondWith(caches.open(VERSION).then(async c=>(await c.match(req))||fetch(req).then(r=>{c.put(req,r.clone());return r;})));
  }
});

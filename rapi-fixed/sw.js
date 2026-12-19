self.addEventListener("install",function(event){event.waitUntil(self.skipWaiting())});
self.addEventListener("activate",function(event){event.waitUntil(self.clients.claim())});
self.addEventListener("notificationclick",function(event){
 event.notification.close();
 var target=new URL(event.notification.data&&event.notification.data.url||"./rapi-v28.html",self.location.href);
 event.waitUntil(self.clients.matchAll({type:"window",includeUncontrolled:true}).then(function(clients){
  for(var i=0;i<clients.length;i++){if(new URL(clients[i].url).pathname===target.pathname&&"focus" in clients[i])return clients[i].focus()}
  if(self.clients.openWindow)return self.clients.openWindow(target.href)
 }))
});

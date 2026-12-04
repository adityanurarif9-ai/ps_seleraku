const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
function setup({welcome=false,pending=false,storageUnavailable=false}={}){
 const classes=new Set(['app-booting']),windowEvents={},events={},timers=new Map(),storage=new Map();let id=0;
 if(pending)storage.set('ps-navigation-progress',String(Date.now()));
 const classesApi={add:(...names)=>names.forEach(x=>classes.add(x)),remove:(...names)=>names.forEach(x=>classes.delete(x))};
 const root={classList:classesApi},button={dataset:{},setAttribute(){},removeAttribute(){}},fill={style:{}},number={textContent:'0%'};
 const bar={hidden:true,attributes:{},setAttribute(k,v){this.attributes[k]=v},querySelector:s=>s==='[data-loading-fill]'?fill:number};
 const doc={readyState:'loading',documentElement:root,querySelector:()=>bar,querySelectorAll:()=>button.dataset.loading==='true'?[button]:[],addEventListener:(name,cb)=>events[name]=cb};
 const win={addEventListener:(name,cb)=>windowEvents[name]=cb,psWelcomeUntil:welcome?Date.now()+3000:0,setTimeout:(fn,delay)=>{timers.set(++id,{fn,delay});return id}};
 const sessionStorage={getItem:k=>{if(storageUnavailable)throw Error('denied');return storage.get(k)||null},setItem:(k,v)=>{if(storageUnavailable)throw Error('denied');storage.set(k,v)},removeItem:k=>{if(storageUnavailable)throw Error('denied');storage.delete(k)}};
 vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../../public/loading.js'),'utf8'),{document:doc,window:win,navigator:{},location:{href:'https://ps.test/login',origin:'https://ps.test',pathname:'/login',search:''},sessionStorage,clearTimeout:key=>timers.delete(key),queueMicrotask:fn=>fn(),URL});
 const run=delay=>{const entry=[...timers].find(([,t])=>t.delay===delay);if(entry){timers.delete(entry[0]);entry[1].fn();}};
 const click=(href,attrs=[])=>events.click({button:0,defaultPrevented:false,target:{closest:()=>({href,target:'',hasAttribute:k=>attrs.includes(k)})}});
 return {classes,events,windowEvents,button,bar,fill,number,timers,storage,run,click};
}
test('startup and Back restore do not leave stale loading visible',()=>{
 const s=setup();assert.equal(s.classes.has('app-booting'),false);s.windowEvents.pageshow();assert.equal(s.bar.hidden,true);
 s.click('https://ps.test/rental-saya');s.windowEvents.pageshow({persisted:true});assert.equal(s.bar.hidden,true);assert.equal(s.timers.size,0);assert.equal(s.storage.size,0);
});
test('valid native form shows progress while cancelled and Livewire forms do not',()=>{
 const s=setup(),form={target:'',action:'https://ps.test/login',hasAttribute:()=>false,querySelector:()=>s.button};
 s.events.submit({defaultPrevented:true,target:form,submitter:s.button});assert.equal(s.bar.hidden,true);
 s.events.submit({defaultPrevented:false,target:{...form,hasAttribute:k=>k==='wire:submit'}});assert.equal(s.bar.hidden,true);
 s.events.submit({defaultPrevented:false,target:form,submitter:s.button});assert.equal(s.bar.hidden,false);assert.equal(s.button.dataset.loading,'true');assert.equal(s.number.textContent,'0%');
 s.windowEvents.pageshow();assert.equal(s.number.textContent,'100%');assert.equal(s.button.dataset.loading,undefined);s.run(240);assert.equal(s.bar.hidden,true);
});
test('only same-site page navigation starts loading, excluding downloads and hashes',()=>{
 const s=setup();s.click('https://accounts.google.com');s.click('https://ps.test/login#info');s.click('https://ps.test/struk.pdf',['download']);s.click('https://ps.test/path',['data-no-loading']);assert.equal(s.bar.hidden,true);
 s.click('https://ps.test/rental-saya');assert.equal(s.bar.hidden,false);assert.ok(s.storage.has('ps-navigation-progress'));s.run(15000);assert.equal(s.bar.hidden,true);assert.notEqual(s.number.textContent,'100%');
});
test('estimated progress waits below 100 until the real completion event',()=>{
 const s=setup();s.events['ps:loading']({detail:{active:true,button:s.button}});assert.equal(s.number.textContent,'0%');s.run(100);for(let i=0;i<100;i++)s.run(180);
 assert.equal(s.number.textContent,'90%');assert.equal(s.bar.attributes['aria-valuenow'],'90');assert.equal(s.fill.style.transform,'scaleX(0.9)');
 s.events['ps:loading']({detail:{active:false}});assert.equal(s.number.textContent,'100%');assert.equal(s.fill.style.transform,'scaleX(1)');s.run(240);assert.equal(s.bar.hidden,true);assert.equal(s.timers.size,0);
});
test('destination continues the progress and completes on load without delaying navigation',()=>{
 const s=setup({pending:true});assert.equal(s.bar.hidden,false);assert.equal(s.number.textContent,'65%');s.windowEvents.load();assert.equal(s.number.textContent,'100%');s.run(240);assert.equal(s.bar.hidden,true);assert.equal(s.storage.size,0);
});
test('offline and recovery release buttons and progress without claiming completion',()=>{
 const s=setup();s.events['ps:loading']({detail:{active:true,button:s.button}});s.run(100);s.windowEvents.offline();assert.equal(s.bar.hidden,true);assert.equal(s.button.dataset.loading,undefined);assert.notEqual(s.number.textContent,'100%');assert.equal(s.timers.size,0);
});
test('progress also works when session storage is unavailable',()=>{
 const s=setup({storageUnavailable:true});s.click('https://ps.test/rental-saya');assert.equal(s.bar.hidden,false);s.windowEvents.pageshow({persisted:true});assert.equal(s.bar.hidden,true);
});
test('welcome keeps its three-second duration and does not trap restored pages',()=>{
 const s=setup({welcome:true});assert.equal(s.classes.has('app-booting'),true);s.windowEvents.load();s.windowEvents.pageshow();assert.equal(s.classes.has('app-booting'),true);
 const entry=[...s.timers].find(([,t])=>t.delay>2900&&t.delay<=3000);assert.ok(entry);entry[1].fn();assert.equal(s.classes.has('app-booting'),false);
 const b=setup({welcome:true});b.windowEvents.pageshow({persisted:true});assert.equal(b.classes.has('app-booting'),false);
});

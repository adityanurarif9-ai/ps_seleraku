const test=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
const flush=()=>new Promise(resolve=>setImmediate(resolve));
function setup(){
 const intervals=new Map(),timers=new Map(),events={},windowEvents={},nodes={},visits=[];let id=0,calls=0,result={status:'pending'},fail=false;
 const node=()=>({hidden:false,disabled:false,textContent:'',events:{},addEventListener(k,fn){this.events[k]=fn},setAttribute(){},focus(){this.focused=true},closest(){return node()},classList:{add(){},remove(){}}});
 for(const key of ['methods','instructions','next','back','confirm','consent','status','sync','success','success-link','refresh','copy'])nodes[key]=node();
 nodes.success.hidden=true;
 const form=node();form.dataset={paymentStatus:'https://ps.example/pembayaran/1/status'};form.querySelector=selector=>{if(selector==='[value="failed"]')return node();const name=selector.match(/data-pay-([\w-]+)/)?.[1];return nodes[name]||node()};
 const document={hidden:false,querySelector:selector=>selector==='[data-demo-checkout]'?form:nodes[selector.match(/data-pay-([\w-]+)/)?.[1]]||node(),addEventListener:(k,fn)=>events[k]=fn};
 const location={origin:'https://ps.example',href:'https://ps.example/pembayaran/1',assign:url=>visits.push(url),reload:()=>visits.push('reload')};
 vm.runInNewContext(fs.readFileSync('public/demo-checkout.js','utf8'),{document,window:{addEventListener:(k,fn)=>windowEvents[k]=fn},location,URL,AbortController,fetch:async()=>{calls++;if(fail)throw Error('offline');return {ok:true,json:async()=>result}},setInterval:fn=>{intervals.set(++id,fn);return id},clearInterval:key=>intervals.delete(key),setTimeout:(fn,delay)=>{timers.set(++id,{fn,delay});return id},clearTimeout:key=>timers.delete(key)});
 return {form,nodes,document,events,windowEvents,intervals,timers,visits,get calls(){return calls},setResult:value=>result=value,setFail:value=>fail=value,tick:async()=>{[...intervals.values()].forEach(fn=>fn());await flush()},runDelay:delay=>[...timers.values()].filter(t=>t.delay===delay).forEach(t=>t.fn())};
}
test('phone payment produces visible success before the laptop opens the booking',async()=>{
 const s=setup();await flush();assert.equal(s.calls,1);assert.equal(s.nodes.success.hidden,true);assert.equal(s.visits.length,0);
 s.setResult({status:'simulated_paid',next:'https://ps.example/reservasi/4'});await s.tick();
 assert.equal(s.form.hidden,true);assert.equal(s.nodes.success.hidden,false);assert.equal(s.nodes.success.focused,true);assert.equal(s.visits.length,0);assert.equal(s.intervals.size,0);
 s.runDelay(2200);assert.deepEqual(s.visits,['https://ps.example/reservasi/4']);
});
test('temporary network errors recover through manual checking without false success',async()=>{
 const s=setup();await flush();s.setFail(true);await s.tick();assert.match(s.nodes.sync.textContent,/belum dapat diperbarui/);assert.equal(s.nodes.success.hidden,true);
 s.setFail(false);s.setResult({status:'simulated_paid',next:'/reservasi/4'});s.nodes.refresh.events.click();await flush();assert.equal(s.nodes.success.hidden,false);
});
test('hidden tabs do not poll and returning to the tab immediately checks the server',async()=>{
 const s=setup();await flush();s.document.hidden=true;await s.tick();assert.equal(s.calls,1);
 s.document.hidden=false;s.events.visibilitychange();await flush();assert.equal(s.calls,2);
 s.windowEvents.pagehide();assert.equal(s.intervals.size,0);assert.equal(s.timers.size,0);
});
test('a failed payment or foreign destination is never displayed as successful',async()=>{
 const s=setup();await flush();s.setResult({status:'failed',next:'/reservasi/4'});await s.tick();assert.equal(s.nodes.success.hidden,true);
 s.setResult({status:'simulated_paid',next:'https://untrusted.example'});await s.tick();assert.equal(s.nodes.success.hidden,true);assert.equal(s.visits.length,0);
});

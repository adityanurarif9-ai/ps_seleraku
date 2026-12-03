const test=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
function fixture(owner=true,autoplay=false){
 const listeners={},documentListeners={},timers=new Map(),storage=new Map();let shown=0,tones=0,gestureAllowed=autoplay;
 function node(){return {addEventListener(t,f){this[t]=f},textContent:''}}
 const status=node(),trySound=node(),stop=node();
 const dialog={open:false,showModal(){this.open=true;shown++},close(){this.open=false},querySelectorAll(){return [stop]},addEventListener(){}};
 const root={dataset:{alertOwner:String(owner),reservationId:'90'},querySelector(s){return {'[data-alarm-status]':status,'[data-alarm-test]':trySound}[s]},addEventListener(t,f){listeners[t]=f}};
 class Audio {state='suspended';currentTime=0;resume(){if(gestureAllowed)this.state='running';return Promise.resolve()}close(){this.state='closed'}createOscillator(){return {frequency:{},connect(){},disconnect(){},start(){tones++},stop(){}}}createGain(){return {gain:{setValueAtTime(){},linearRampToValueAtTime(){},exponentialRampToValueAtTime(){}},connect(){},disconnect(){}}}}
 const window={AudioContext:Audio,addEventListener(){}};
 const ctx={window,document:{querySelector:s=>s==='#rs-live-rental'?root:dialog,documentElement:{lang:'id'},addEventListener(t,f){documentListeners[t]=f}},sessionStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v)},navigator:{},setInterval(f,ms){timers.set(ms,f);return ms},clearInterval:id=>timers.delete(id),setTimeout(){return 1},clearTimeout(){},Promise,Set,Number,Math};
 vm.runInNewContext(fs.readFileSync('public/rental-alert.js','utf8'),ctx);
 return {stop,dialog,status,trySound,get shown(){return shown},get tones(){return tones},timers,async gesture(){gestureAllowed=true;await documentListeners.pointerdown?.()},async emit(status,remaining,endsAt='end1'){await listeners['rental:timer']?.({detail:{status,remaining,endsAt}})}};
}
test('autoplay restrictions never hide expiry and no activation button is needed',async()=>{const f=fixture();await f.emit('playing',90);await f.emit('playing',0);assert.equal(f.shown,1);assert.equal(f.tones,0);await f.gesture();assert.equal(f.tones,6);assert.equal(f.timers.size,1)});
test('normal interaction arms sound silently and expiry repeats until acknowledged',async()=>{const f=fixture();await f.gesture();assert.equal(f.tones,0);await f.emit('playing',0);assert.equal(f.tones,6);for(let n=0;n<20;n++)f.timers.get(5000)();assert.equal(f.tones,126);f.stop.click();assert.equal(f.timers.size,0);assert.equal(f.dialog.open,false);await f.emit('playing',0);assert.equal(f.shown,1)});
test('expiry is immediately audible when browser already permits playback',async()=>{const f=fixture(true,true);await f.emit('playing',90);await f.emit('playing',0);assert.equal(f.tones,6);assert.equal(f.shown,1)});
test('nonowners do not initialize audio or expiry handlers',async()=>{const f=fixture(false);await f.gesture();await f.emit('playing',0);assert.equal(f.shown,0);assert.equal(f.tones,0)});
test('extension and session completion stop repeated sound without changing the server timer',async()=>{const f=fixture();await f.gesture();await f.emit('playing',0);await f.emit('playing',300,'extended');assert.equal(f.timers.size,0);await f.emit('playing',0,'extended');assert.equal(f.timers.size,1);await f.emit('completed',0);assert.equal(f.timers.size,0)});
